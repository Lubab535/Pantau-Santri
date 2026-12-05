<?php

use App\Http\Controllers\Web\Guru\DashboardController;
use App\Http\Controllers\Web\Guru\GuruPageController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard/guru', [DashboardController::class, 'index'])->name('dashboard.guru');

Route::prefix('guru')->name('guru.')->controller(GuruPageController::class)->group(function (): void {
    Route::get('/santri', 'students')->name('students.index');
    Route::get('/nilai', 'grades')->name('grades.index');
    Route::get('/nilai/form', 'gradeForm')->name('grades.form');
});
