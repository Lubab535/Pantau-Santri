<?php

use App\Http\Controllers\Web\Shared\ErrorPageController;
use App\Http\Controllers\Web\Shared\SharedPageController;
use Illuminate\Support\Facades\Route;

Route::get('/notifikasi', [SharedPageController::class, 'notifications'])->name('shared.notifications');
Route::get('/riwayat/santri/{id}', [SharedPageController::class, 'studentHistory'])->name('shared.students.history');
Route::get('/santri/{id}', [SharedPageController::class, 'student'])->name('shared.students.show');
Route::get('/403', [ErrorPageController::class, 'forbidden'])->name('errors.403');
Route::get('/401', [ErrorPageController::class, 'unauthorized'])->name('errors.401');
Route::get('/404', [ErrorPageController::class, 'notFound'])->name('errors.404');
Route::get('/500', [ErrorPageController::class, 'internalServerError'])->name('errors.500');
