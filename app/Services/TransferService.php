<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TransferService
{
    public function __construct(private AccountService $accountService) {}

    /**
     * Transfer Sesama Bank (Intrabank) - Real-time tanpa biaya admin.
     */
    public function executeIntrabank(
        int $senderAccountId,
        string $targetAccountNumber,
        float $amount,
        string $pin,
        string $idempotencyKey
    ): Transaction {
        // 1. Cek Idempotency Key (Anti double-submit)
        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        // 2. Validasi Status & PIN sebelum transaksi DB agar hitungan salah PIN tetap tersimpan jika gagal
        $this->authorizeSenderPin($senderAccountId, $pin);

        // 3. Validasi nominal minimal
        $this->validateAmountAndRules($amount);

        return DB::transaction(function () use ($senderAccountId, $targetAccountNumber, $amount, $idempotencyKey) {
            $receiverPreview = Account::where('account_number', $targetAccountNumber)->first();
            if (! $receiverPreview) {
                throw new Exception('Rekening tujuan tidak ditemukan.');
            }

            if ($receiverPreview->id === $senderAccountId) {
                throw new Exception('Tidak dapat melakukan transfer ke rekening sendiri.');
            }

            // Kunci baris rekening pengirim & penerima secara berurutan untuk mencegah deadlock
            $ids = [$senderAccountId, $receiverPreview->id];
            sort($ids);
            $lockedAccounts = Account::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $sender = $lockedAccounts[$senderAccountId];
            $receiver = $lockedAccounts[$receiverPreview->id];

            if ($sender->status !== 'ACTIVE') {
                throw new Exception("Transaksi ditolak. Status rekening Anda: {$sender->status}.");
            }

            if ($receiver->status === 'FROZEN') {
                throw new Exception('Rekening tujuan sedang dibekukan (FROZEN).');
            }

            $this->validateBalanceAndDailyLimit($sender, $amount, 0.00);

            $refNumber = 'TRX'.now()->format('YmdHis').strtoupper(Str::random(4));

            // Catat mutasi DEBIT pada pengirim
            $senderBefore = (float) $sender->balance;
            $senderAfter = round($senderBefore - $amount, 2);
            $sender->update(['balance' => $senderAfter]);

            $debitTrx = Transaction::create([
                'reference_number' => $refNumber,
                'idempotency_key' => $idempotencyKey,
                'account_id' => $sender->id,
                'channel' => 'INTRABANK',
                'counterparty_account' => $receiver->account_number,
                'counterparty_name' => $receiver->user->name,
                'type' => 'DEBIT',
                'amount' => $amount,
                'balance_before' => $senderBefore,
                'balance_after' => $senderAfter,
                'status' => 'SUCCESS',
                'description' => "Transfer ke {$receiver->user->name} ({$receiver->account_number})",
            ]);

            // Catat mutasi CREDIT pada penerima
            $receiverBefore = (float) $receiver->balance;
            $receiverAfter = round($receiverBefore + $amount, 2);
            $receiver->update(['balance' => $receiverAfter]);

            Transaction::create([
                'reference_number' => $refNumber.'-CR',
                'idempotency_key' => $idempotencyKey.'-CR',
                'account_id' => $receiver->id,
                'channel' => 'INTRABANK',
                'counterparty_account' => $sender->account_number,
                'counterparty_name' => $sender->user->name,
                'type' => 'CREDIT',
                'amount' => $amount,
                'balance_before' => $receiverBefore,
                'balance_after' => $receiverAfter,
                'status' => 'SUCCESS',
                'description' => "Transfer dari {$sender->user->name} ({$sender->account_number})",
            ]);

            return $debitTrx;
        });
    }

    /**
     * Transfer Antarbank (Interbank) dengan Biaya Admin & Simulator Switching.
     */
    public function executeInterbank(
        int $senderAccountId,
        string $bankCode,
        string $targetAccountNumber,
        float $amount,
        string $pin,
        string $idempotencyKey,
        string $simulationStatus = 'SUCCESS'
    ): Transaction {
        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $this->authorizeSenderPin($senderAccountId, $pin);
        $this->validateAmountAndRules($amount);

        $inquiry = $this->accountService->inquireInterbank($bankCode, $targetAccountNumber);
        $adminFee = $inquiry['admin_fee'];

        if (! in_array($simulationStatus, ['SUCCESS', 'PENDING', 'FAILED'], true)) {
            $simulationStatus = 'SUCCESS';
        }

        return DB::transaction(function () use (
            $senderAccountId,
            $inquiry,
            $amount,
            $adminFee,
            $idempotencyKey,
            $simulationStatus
        ) {
            $sender = Account::where('id', $senderAccountId)->lockForUpdate()->firstOrFail();

            if ($sender->status !== 'ACTIVE') {
                throw new Exception("Transaksi ditolak. Status rekening Anda: {$sender->status}.");
            }

            $this->validateBalanceAndDailyLimit($sender, $amount, $adminFee);

            $refNumber = 'TRX'.now()->format('YmdHis').strtoupper(Str::random(4));

            // 1. Catat pemotongan pokok transfer (DEBIT)
            $beforeDebit = (float) $sender->balance;
            $afterDebit = round($beforeDebit - $amount, 2);
            $sender->update(['balance' => $afterDebit]);

            $debitTrx = Transaction::create([
                'reference_number' => $refNumber,
                'idempotency_key' => $idempotencyKey,
                'account_id' => $sender->id,
                'channel' => 'INTERBANK',
                'target_bank_code' => $inquiry['bank_code'],
                'counterparty_account' => $inquiry['account_number'],
                'counterparty_name' => $inquiry['account_name'],
                'type' => 'DEBIT',
                'amount' => $amount,
                'balance_before' => $beforeDebit,
                'balance_after' => $afterDebit,
                'status' => $simulationStatus,
                'description' => "Transfer Antarbank ke {$inquiry['bank_name']} - {$inquiry['account_number']}",
            ]);

            // 2. Catat pemotongan biaya admin terpisah (FEE)
            $beforeFee = $afterDebit;
            $afterFee = round($beforeFee - $adminFee, 2);
            $sender->update(['balance' => $afterFee]);

            Transaction::create([
                'reference_number' => $refNumber.'-FEE',
                'idempotency_key' => $idempotencyKey.'-FEE',
                'account_id' => $sender->id,
                'channel' => 'INTERBANK',
                'target_bank_code' => $inquiry['bank_code'],
                'counterparty_account' => $inquiry['account_number'],
                'counterparty_name' => $inquiry['account_name'],
                'type' => 'FEE',
                'amount' => $adminFee,
                'balance_before' => $beforeFee,
                'balance_after' => $afterFee,
                'status' => $simulationStatus,
                'description' => "Biaya Admin Transfer Antarbank ({$inquiry['bank_name']})",
            ]);

            // 3. Jika simulasi FAILED, otomatis buat mutasi REVERSAL penuh (pokok + fee)
            if ($simulationStatus === 'FAILED') {
                $totalRefund = round($amount + $adminFee, 2);
                $beforeRev = $afterFee;
                $afterRev = round($beforeRev + $totalRefund, 2);
                $sender->update(['balance' => $afterRev]);

                Transaction::create([
                    'reference_number' => $refNumber.'-REV',
                    'idempotency_key' => $idempotencyKey.'-REV',
                    'account_id' => $sender->id,
                    'channel' => 'SYSTEM',
                    'target_bank_code' => $inquiry['bank_code'],
                    'counterparty_account' => $inquiry['account_number'],
                    'counterparty_name' => $inquiry['account_name'],
                    'type' => 'REVERSAL',
                    'amount' => $totalRefund,
                    'balance_before' => $beforeRev,
                    'balance_after' => $afterRev,
                    'status' => 'SUCCESS',
                    'description' => "Auto-Reversal Gagal Transfer {$refNumber}",
                ]);
            }

            return $debitTrx;
        });
    }

    /**
     * Penyelesaian transaksi antarbank PENDING dari Panel Backoffice (APPROVE / REJECT).
     */
    public function resolvePendingInterbank(string $referenceNumber, string $decision): Transaction
    {
        return DB::transaction(function () use ($referenceNumber, $decision) {
            $debitTrx = Transaction::where('reference_number', $referenceNumber)
                ->where('type', 'DEBIT')
                ->where('status', 'PENDING')
                ->lockForUpdate()
                ->firstOrFail();

            $feeTrx = Transaction::where('reference_number', $referenceNumber.'-FEE')
                ->where('type', 'FEE')
                ->where('status', 'PENDING')
                ->lockForUpdate()
                ->first();

            if ($decision === 'APPROVE') {
                $debitTrx->update(['status' => 'SUCCESS']);
                if ($feeTrx) {
                    $feeTrx->update(['status' => 'SUCCESS']);
                }

                return $debitTrx;
            }

            if ($decision === 'REJECT') {
                $debitTrx->update(['status' => 'FAILED']);
                $feeAmount = 0.00;

                if ($feeTrx) {
                    $feeTrx->update(['status' => 'FAILED']);
                    $feeAmount = (float) $feeTrx->amount;
                }

                $sender = Account::where('id', $debitTrx->account_id)->lockForUpdate()->firstOrFail();
                $totalRefund = round((float) $debitTrx->amount + $feeAmount, 2);
                $beforeRev = (float) $sender->balance;
                $afterRev = round($beforeRev + $totalRefund, 2);

                $sender->update(['balance' => $afterRev]);

                Transaction::create([
                    'reference_number' => $referenceNumber.'-REV',
                    'idempotency_key' => (string) Str::uuid(),
                    'account_id' => $sender->id,
                    'channel' => 'SYSTEM',
                    'target_bank_code' => $debitTrx->target_bank_code,
                    'counterparty_account' => $debitTrx->counterparty_account,
                    'counterparty_name' => $debitTrx->counterparty_name,
                    'type' => 'REVERSAL',
                    'amount' => $totalRefund,
                    'balance_before' => $beforeRev,
                    'balance_after' => $afterRev,
                    'status' => 'SUCCESS',
                    'description' => "Reversal Settlement Ditolak ({$referenceNumber})",
                ]);

                return $debitTrx;
            }

            throw new Exception('Keputusan settlement tidak valid.');
        });
    }

    private function authorizeSenderPin(int $senderAccountId, string $pin): void
    {
        $sender = Account::findOrFail($senderAccountId);

        if ($sender->status !== 'ACTIVE') {
            throw new Exception("Transaksi ditolak. Status rekening Anda: {$sender->status}.");
        }

        if (! Hash::check($pin, $sender->pin_hash)) {
            $sender->increment('pin_attempts');

            if ($sender->pin_attempts >= 3) {
                $sender->update(['status' => 'FROZEN']);
                throw new Exception('PIN salah 3 kali berturut-turut. Rekening Anda otomatis dibekukan (FROZEN).');
            }

            $remaining = 3 - $sender->pin_attempts;
            throw new Exception("PIN tidak sesuai. Sisa percobaan: {$remaining} kali.");
        }

        if ($sender->pin_attempts > 0) {
            $sender->update(['pin_attempts' => 0]);
        }
    }

    private function validateAmountAndRules(float $amount): void
    {
        if ($amount < 10000) {
            throw new Exception('Minimal nominal transfer adalah Rp 10.000.');
        }
    }

    private function validateBalanceAndDailyLimit(Account $sender, float $amount, float $adminFee): void
    {
        $totalRequired = round($amount + $adminFee, 2);

        if ((float) $sender->balance < $totalRequired) {
            $msg = $adminFee > 0
                ? 'Saldo tidak mencukupi untuk nominal transfer dan biaya admin.'
                : 'Saldo tidak mencukupi.';
            throw new Exception($msg);
        }

        $todaySpent = (float) Transaction::where('account_id', $sender->id)
            ->where('type', 'DEBIT')
            ->whereIn('status', ['SUCCESS', 'PENDING'])
            ->whereDate('created_at', today())
            ->sum('amount');

        if (round($todaySpent + $amount, 2) > (float) $sender->daily_limit) {
            throw new Exception('Melebihi batas limit transaksi harian (Rp '.number_format((float) $sender->daily_limit, 0, ',', '.').').');
        }
    }
}
