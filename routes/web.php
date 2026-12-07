<?php

use App\Http\Controllers\Admin\BackofficeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Portal Nasabah
    Route::get('/api/accounts/inquiry', [TransferController::class, 'inquiry'])->name('accounts.inquiry');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/statements', [StatementController::class, 'index'])->name('statements.index');

    // Panel Backoffice & QA Simulator (Khusus Admin)
    Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/accounts', [BackofficeController::class, 'accounts'])->name('accounts.index');
        Route::post('/accounts/{account}/topup', [BackofficeController::class, 'topUp'])->name('accounts.topup');
        Route::patch('/accounts/{account}/status', [BackofficeController::class, 'updateStatus'])->name('accounts.status');
        Route::get('/settlements', [BackofficeController::class, 'settlements'])->name('settlements.index');
        Route::post('/settlements/{referenceNumber}', [BackofficeController::class, 'resolveSettlement'])->name('settlements.resolve');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
