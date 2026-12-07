<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->string('account_number', 10)->unique();
            $table->decimal('balance', 15, 2)->default(0.00);
            $table->decimal('daily_limit', 15, 2)->default(10000000.00);
            $table->string('pin_hash');
            $table->unsignedTinyInteger('pin_attempts')->default(0);
            $table->enum('status', ['ACTIVE', 'DORMANT', 'FROZEN'])->default('ACTIVE');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
