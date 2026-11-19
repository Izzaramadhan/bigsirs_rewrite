<?php

use App\Http\Controllers\Api\V1\Auth\ActiveGroupController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('auth/login', LoginController::class)->middleware('throttle:login')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', MeController::class)->name('auth.me');
        Route::put('auth/active-group', ActiveGroupController::class)->name('auth.active-group');
        Route::post('auth/logout', LogoutController::class)->name('auth.logout');
    });
});
