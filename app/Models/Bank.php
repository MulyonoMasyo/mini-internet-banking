<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    protected $fillable = [
        'bank_code',
        'bank_name',
        'admin_fee',
    ];

    protected $casts = [
        'admin_fee' => 'decimal:2',
    ];
}
