<?php

use App\Http\Controllers\ImagesController;
use App\Http\Controllers\UserCreditsController;
use Illuminate\Support\Facades\Route;


Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [ImagesController::class, 'index'])->name('dashboard');
    Route::post('/credits/top-up', [UserCreditsController::class, 'store'])->name('credits.top-up');

    Route::prefix('images')->group(function () {
        Route::controller(ImagesController::class)->group(function () {
            Route::get('/usage', 'usage')->name('images.usage');
            Route::get('/{image}', 'show')->name('images.show');
            Route::post('/', 'store')->name('images.store');
        });
    });
});

