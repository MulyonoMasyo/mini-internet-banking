<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Services\AccountService;
use App\Services\TransferService;
use Exception;
use Illuminate\Http\Request;

class BackofficeController extends Controller
{
    public function accounts()
    {
        $accounts = Account::with('user')->orderBy('id')->get();

        return view('admin.accounts', compact('accounts'));
    }

    public function topUp(Request $request, Account $account, AccountService $accountService)
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:1000', 'max:100000000'],
        ]);

        try {
            $accountService->topUp($account, (float) $request->amount);

            return back()->with('success', 'Top-up Rp '.number_format((float) $request->amount, 0, ',', '.')." ke rekening {$account->account_number} berhasil.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Account $account, AccountService $accountService)
    {
        $request->validate([
            'status' => ['required', 'in:ACTIVE,DORMANT,FROZEN'],
            'reset_pin' => ['nullable', 'boolean'],
        ]);

        $accountService->updateStatus(
            $account,
            $request->status,
            $request->boolean('reset_pin')
        );

        return back()->with('success', "Status rekening {$account->account_number} diperbarui menjadi {$request->status}.");
    }

    public function settlements()
    {
        $pendingTransactions = Transaction::with('account.user')
            ->where('channel', 'INTERBANK')
            ->where('type', 'DEBIT')
            ->where('status', 'PENDING')
            ->latest('id')
            ->get();

        return view('admin.settlements', compact('pendingTransactions'));
    }

    public function resolveSettlement(Request $request, string $referenceNumber, TransferService $transferService)
    {
        $request->validate([
            'decision' => ['required', 'in:APPROVE,REJECT'],
        ]);

        try {
            $transferService->resolvePendingInterbank($referenceNumber, $request->decision);

            $label = $request->decision === 'APPROVE' ? 'disetujui (SUCCESS)' : 'ditolak dan dana dikembalikan (REVERSAL)';

            return back()->with('success', "Transaksi {$referenceNumber} berhasil {$label}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
