<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Referensi Bank Eksternal
        $banks = [
            ['bank_code' => '014', 'bank_name' => 'BCA', 'admin_fee' => 2500.00],
            ['bank_code' => '008', 'bank_name' => 'Mandiri', 'admin_fee' => 2500.00],
            ['bank_code' => '009', 'bank_name' => 'BNI', 'admin_fee' => 2500.00],
            ['bank_code' => '002', 'bank_name' => 'BRI', 'admin_fee' => 2500.00],
        ];

        foreach ($banks as $bank) {
            Bank::create($bank);
        }

        // 2. Akun Admin Backoffice (Password: password)
        User::create([
            'name' => 'Ops Bank Admin',
            'email' => 'admin@bank.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 3. Nasabah Uji (Semua password login: password)
        $customers = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@bank.test',
                'account_number' => '8801000001',
                'balance' => 15000000.00,
                'pin' => '123456',
                'status' => 'ACTIVE',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@bank.test',
                'account_number' => '8801000002',
                'balance' => 1000000.00,
                'pin' => '654321',
                'status' => 'ACTIVE',
            ],
            [
                'name' => 'Andi Wijaya',
                'email' => 'andi@bank.test',
                'account_number' => '8801000003',
                'balance' => 2000000.00,
                'pin' => '112233',
                'status' => 'DORMANT',
            ],
            [
                'name' => 'Rina Kartika',
                'email' => 'rina@bank.test',
                'account_number' => '8801000004',
                'balance' => 500000.00,
                'pin' => '445566',
                'status' => 'FROZEN',
            ],
        ];

        foreach ($customers as $index => $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make('password'),
                'role' => 'customer',
            ]);

            $account = Account::create([
                'user_id' => $user->id,
                'account_number' => $data['account_number'],
                'balance' => $data['balance'],
                'daily_limit' => 10000000.00,
                'pin_hash' => Hash::make($data['pin']),
                'pin_attempts' => 0,
                'status' => $data['status'],
            ]);

            Transaction::create([
                'reference_number' => 'INIT'.now()->format('Ymd').'000'.($index + 1),
                'idempotency_key' => (string) Str::uuid(),
                'account_id' => $account->id,
                'channel' => 'SYSTEM',
                'counterparty_account' => 'SYSTEM',
                'counterparty_name' => 'Setoran Awal Pembukaan Rekening',
                'type' => 'CREDIT',
                'amount' => $data['balance'],
                'balance_before' => 0.00,
                'balance_after' => $data['balance'],
                'status' => 'SUCCESS',
                'description' => 'Setoran awal pembukaan rekening',
            ]);
        }
    }
}
