<?php

use App\Http\Controllers\AkumulasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\LoginLogController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\DeployController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Billing
    Route::resource('billing', BillingController::class);
    Route::post('billing/{billing}/pay/{student}', [BillingController::class, 'updatePayment'])->name('billing.pay');
    Route::post('billing/{billing}/close', [BillingController::class, 'close'])->name('billing.close');
    Route::get('billing/{billing}/pdf', [BillingController::class, 'exportPdf'])->name('billing.pdf');

    // Akumulasi
    Route::post('akumulasi', [AkumulasiController::class, 'store'])->name('akumulasi.store');
    Route::delete('akumulasi/{akumulasi}', [AkumulasiController::class, 'destroy'])->name('akumulasi.destroy');
    
    // Transactions
    Route::resource('transactions', TransactionController::class);
    
    // Students
    Route::resource('students', StudentController::class);
    
    // Debts
    Route::get('debts', [DebtController::class, 'index'])->name('debts.index');
    Route::post('debts/{debt}/settle', [DebtController::class, 'settle'])->name('debts.settle');
    Route::post('debts/student/{student}/settle-all', [DebtController::class, 'settleAll'])->name('debts.settle-all');
    
    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    // Superadmin Only: Login History Logs & Admin Management
    Route::middleware('superadmin')->group(function () {
        Route::get('login-logs', [LoginLogController::class, 'index'])->name('login-logs.index');
        Route::get('login-logs/download', [LoginLogController::class, 'download'])->name('login-logs.download');

        Route::get('admins', [AdminController::class, 'index'])->name('admins.index');
        Route::post('admins', [AdminController::class, 'store'])->name('admins.store');
        Route::patch('admins/{user}', [AdminController::class, 'update'])->name('admins.update');
        Route::delete('admins/{user}', [AdminController::class, 'destroy'])->name('admins.destroy');
    });

    // Settings & PWA
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');

});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::post('/_deploy/run', DeployController::class)->name('deploy.run');

require __DIR__.'/auth.php';

