<?php

use App\Http\Controllers\Webhook\PixelforgeController;
use Illuminate\Support\Facades\Route;

Route::post('/webhook/pixelforge', PixelforgeController::class)->name('webhook.pixelforge');
