<?php

use App\Http\Controllers\Admin\AuthenticatedController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::get('/login', [AuthenticatedController::class, 'create'])->name('admin.login');
    Route::post('/login', [AuthenticatedController::class, 'store'])->name('admin.login.store');

    Route::middleware(['auth:admin', 'admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/images/{image}', [DashboardController::class, 'show'])->name('admin.images.show');
        Route::post('/logout', [AuthenticatedController::class, 'destroy'])->name('admin.logout');
    });
});
