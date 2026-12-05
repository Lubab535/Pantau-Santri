<?php

use App\Http\Controllers\Web\Satpam\DashboardController;
use App\Http\Controllers\Web\Satpam\SatpamPageController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard/satpam', [DashboardController::class, 'index'])->name('dashboard.satpam');

Route::prefix('satpam')->name('satpam.')->controller(SatpamPageController::class)->group(function (): void {
    Route::get('/scan', 'scan')->name('scan.index');
    Route::get('/cek-santri', 'checkStudent')->name('students.check');
    Route::get('/absensi', 'attendances')->name('attendances.index');
    Route::get('/izin', 'transactions')->name('transactions.index');
    Route::get('/izin/{id}', 'transaction')->name('transactions.show');
});
