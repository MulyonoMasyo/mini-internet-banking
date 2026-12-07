<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Transaction;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountService
{
    /**
     * Membuat rekening otomatis 10 digit (awalan 8801) saat nasabah mendaftar.
     */
    public function createAccountForUser(User $user, string $pin): Account
    {
        do {
            $accountNumber = '8801'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Account::where('account_number', $accountNumber)->exists());

        return Account::create([
            'user_id' => $user->id,
            'account_number' => $accountNumber,
            'balance' => 0.00,
            'daily_limit' => 10000000.00,
            'pin_hash' => Hash::make($pin),
            'pin_attempts' => 0,
            'status' => 'ACTIVE',
        ]);
    }

    /**
     * Account Inquiry untuk sesama bank (Intrabank).
     */
    public function inquireIntrabank(string $accountNumber): array
    {
        $account = Account::with('user')->where('account_number', $accountNumber)->first();

        if (! $account) {
            throw new Exception('Rekening tujuan tidak ditemukan.');
        }

        if ($account->status === 'FROZEN') {
            throw new Exception('Rekening tujuan sedang dibekukan (FROZEN) dan tidak dapat menerima dana.');
        }

        return [
            'account_number' => $account->account_number,
            'account_name' => $account->user->name,
            'status' => $account->status,
        ];
    }

    /**
     * Account Inquiry simulasi untuk antarbank (Interbank).
     */
    public function inquireInterbank(string $bankCode, string $accountNumber): array
    {
        if (! preg_match('/^[0-9]{8,16}$/', $accountNumber)) {
            throw new Exception('Format nomor rekening tujuan tidak valid (wajib 8-16 digit angka).');
        }

        $bank = Bank::where('bank_code', $bankCode)->first();
        if (! $bank) {
            throw new Exception('Bank tujuan tidak terdaftar.');
        }

        // Nomor khusus simulasi rekening tidak ditemukan (TC-007)
        if ($accountNumber === '9999999999') {
            throw new Exception('Rekening tidak ditemukan di bank tujuan.');
        }

        return [
            'bank_code' => $bank->bank_code,
            'bank_name' => $bank->bank_name,
            'admin_fee' => (float) $bank->admin_fee,
            'account_number' => $accountNumber,
            'account_name' => "EXT - NASABAH {$bank->bank_name} ({$accountNumber})",
        ];
    }

    /**
     * Top-Up saldo dummy dari Panel Backoffice QA.
     */
    public function topUp(Account $account, float $amount, string $description = 'Top-Up Saldo via Backoffice'): Transaction
    {
        if ($amount <= 0) {
            throw new Exception('Nominal top-up harus lebih dari Rp 0.');
        }

        return DB::transaction(function () use ($account, $amount, $description) {
            $lockedAccount = Account::where('id', $account->id)->lockForUpdate()->firstOrFail();

            $balanceBefore = (float) $lockedAccount->balance;
            $balanceAfter = round($balanceBefore + $amount, 2);

            $lockedAccount->update(['balance' => $balanceAfter]);

            return Transaction::create([
                'reference_number' => 'TOP'.now()->format('YmdHis').strtoupper(Str::random(4)),
                'idempotency_key' => (string) Str::uuid(),
                'account_id' => $lockedAccount->id,
                'channel' => 'SYSTEM',
                'counterparty_account' => 'BACKOFFICE',
                'counterparty_name' => 'Ops Bank Simulator',
                'type' => 'CREDIT',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'SUCCESS',
                'description' => $description,
            ]);
        });
    }

    /**
     * Ubah status rekening dan reset percobaan salah PIN dari Panel Backoffice.
     */
    public function updateStatus(Account $account, string $status, bool $resetPinAttempts = false): Account
    {
        $payload = ['status' => $status];

        if ($resetPinAttempts) {
            $payload['pin_attempts'] = 0;
        }

        $account->update($payload);

        return $account->fresh();
    }
}
