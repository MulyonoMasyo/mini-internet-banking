<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Services\AccountService;
use App\Services\TransferService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TransferController extends Controller
{
    public function create(Request $request)
    {
        $account = $request->user()->account()->firstOrFail();
        $banks = Bank::orderBy('bank_name')->get();
        $idempotencyKey = (string) Str::uuid();
        $defaultChannel = $request->query('channel', 'INTRABANK');

        return view('transfers.create', compact('account', 'banks', 'idempotencyKey', 'defaultChannel'));
    }

    public function inquiry(Request $request, AccountService $accountService)
    {
        $channel = $request->query('channel', 'INTRABANK');
        $targetAccount = trim((string) $request->query('account_number', ''));

        try {
            if ($channel === 'INTERBANK') {
                $bankCode = (string) $request->query('bank_code', '');
                $result = $accountService->inquireInterbank($bankCode, $targetAccount);
            } else {
                $result = $accountService->inquireIntrabank($targetAccount);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(Request $request, TransferService $transferService)
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:INTRABANK,INTERBANK'],
            'target_account' => ['required', 'string'],
            'bank_code' => ['required_if:channel,INTERBANK', 'nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:10000'],
            'pin' => ['required', 'digits:6'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'simulation_status' => ['nullable', 'in:SUCCESS,PENDING,FAILED'],
        ], [
            'target_account.required' => 'Nomor rekening tujuan wajib diisi.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.min' => 'Minimal nominal transfer adalah Rp 10.000.',
            'pin.required' => 'PIN transaksi wajib diisi.',
            'pin.digits' => 'PIN transaksi wajib terdiri dari 6 digit angka.',
        ]);

        $account = $request->user()->account()->firstOrFail();

        try {
            if ($validated['channel'] === 'INTERBANK') {
                $trx = $transferService->executeInterbank(
                    $account->id,
                    $validated['bank_code'],
                    trim($validated['target_account']),
                    (float) $validated['amount'],
                    $validated['pin'],
                    $validated['idempotency_key'],
                    $validated['simulation_status'] ?? 'SUCCESS'
                );
            } else {
                $trx = $transferService->executeIntrabank(
                    $account->id,
                    trim($validated['target_account']),
                    (float) $validated['amount'],
                    $validated['pin'],
                    $validated['idempotency_key']
                );
            }

            $message = match ($trx->status) {
                'FAILED' => "Transfer antarbank gagal ({$trx->reference_number}). Dana beserta biaya admin telah dikembalikan otomatis (AUTO-REVERSAL).",
                'PENDING' => "Transfer antarbank tercatat PENDING ({$trx->reference_number}) dan menunggu penyelesaian Backoffice.",
                default => "Transfer berhasil dieksekusi dengan nomor referensi {$trx->reference_number}.",
            };

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'transaction' => $trx,
                ]);
            }

            return redirect()->route('statements.index')->with('success', $message);
        } catch (Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            if ($account->fresh()->status === 'FROZEN' && str_contains($e->getMessage(), 'FROZEN')) {
                return redirect()->route('dashboard')->with('error', $e->getMessage());
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
