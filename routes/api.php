<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('auth.me');
    });
});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function (): void {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/items/{item}/photo', [ItemController::class, 'uploadPhoto'])->name('items.photo');
    Route::get('/items/{item}/qr', [ItemController::class, 'qr'])->name('items.qr');
    Route::get('/items/{item}/history', [ItemController::class, 'history'])->name('items.history');

    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('items', ItemController::class);
});
