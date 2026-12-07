<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.accounts.index');
        }

        $account = $user->account()->firstOrFail();

        $todaySpent = (float) Transaction::where('account_id', $account->id)
            ->where('type', 'DEBIT')
            ->whereIn('status', ['SUCCESS', 'PENDING'])
            ->whereDate('created_at', today())
            ->sum('amount');

        $remainingLimit = max(0, (float) $account->daily_limit - $todaySpent);

        $recentTransactions = Transaction::where('account_id', $account->id)
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard', compact('account', 'todaySpent', 'remainingLimit', 'recentTransactions'));
    }
}
