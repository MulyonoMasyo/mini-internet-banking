<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class StatementController extends Controller
{
    public function index(Request $request)
    {
        $account = $request->user()->account()->firstOrFail();

        $query = Transaction::where('account_id', $account->id)->latest('id');

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('type') && $request->type !== 'ALL') {
            $query->where('type', $request->type);
        }

        $transactions = $query->paginate(15)->withQueryString();

        return view('statements.index', compact('account', 'transactions'));
    }
}
