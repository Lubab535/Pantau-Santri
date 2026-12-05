<?php

use App\Http\Controllers\Web\Admin\AdminPageController;
use App\Http\Controllers\Web\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard/admin', [DashboardController::class, 'index'])->name('dashboard.admin');

Route::prefix('admin')->name('admin.')->controller(AdminPageController::class)->group(function (): void {
    Route::get('/pengguna', 'users')->name('users.index');
    Route::get('/kategori', 'categories')->name('categories.index');
    Route::get('/santri', 'students')->name('students.index');
    Route::get('/santri/create', 'createStudent')->name('students.create');
    Route::get('/santri/{id}/edit', 'editStudent')->name('students.edit');
    Route::get('/santri/{id}/kartu-qr', 'studentQr')->name('students.qr');
    Route::get('/nilai', 'grades')->name('grades.index');
    Route::get('/tagihan', 'payments')->name('payments.index');
    Route::get('/tagihan/form', 'paymentForm')->name('payments.form');
    Route::get('/izin', 'transactions')->name('transactions.index');
    Route::get('/izin/{id}', 'transaction')->name('transactions.show');
});
