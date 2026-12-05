<?php

use App\Http\Controllers\Web\Auth\AuthPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthPageController::class, 'home'])->name('web.home');
Route::get('/login', [AuthPageController::class, 'login'])->name('web.auth.login');
Route::get('/register', [AuthPageController::class, 'register'])->name('web.auth.register');
