<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->string('idempotency_key', 64)->unique();
            $table->foreignId('account_id')->constrained()->onDelete('cascade');
            $table->enum('channel', ['INTRABANK', 'INTERBANK', 'SYSTEM']);
            $table->string('target_bank_code', 10)->nullable();
            $table->string('counterparty_account', 20);
            $table->string('counterparty_name', 100);
            $table->enum('type', ['DEBIT', 'CREDIT', 'FEE', 'REVERSAL']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->enum('status', ['PENDING', 'SUCCESS', 'FAILED']);
            $table->string('description', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
