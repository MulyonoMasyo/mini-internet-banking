<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'reference_number',
        'idempotency_key',
        'account_id',
        'channel',
        'target_bank_code',
        'counterparty_account',
        'counterparty_name',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'status',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
