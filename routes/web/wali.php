<?php

use App\Http\Controllers\Web\Wali\DashboardController;
use App\Http\Controllers\Web\Wali\WaliPageController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard/wali', [DashboardController::class, 'index'])->name('dashboard.wali');

Route::prefix('wali')->name('wali.')->controller(WaliPageController::class)->group(function (): void {
    Route::get('/anak', 'child')->name('child.show');
    Route::get('/izin', 'transactions')->name('transactions.index');
    Route::get('/izin/create', 'createTransaction')->name('transactions.create');
    Route::get('/izin/{id}', 'transaction')->name('transactions.show');
    Route::get('/tagihan', 'payments')->name('payments.index');
    Route::get('/nilai', 'grades')->name('grades.index');
});
