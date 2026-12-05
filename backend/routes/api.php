<?php

use App\Http\Controllers\Api\V1\Auth\ActiveGroupController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\MasterData\DistrictController;
use App\Http\Controllers\Api\V1\MasterData\PolyclinicController;
use App\Http\Controllers\Api\V1\MasterData\ProvinceOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RegencyController;
use App\Http\Controllers\Api\V1\MasterData\RegencyOptionsController;
use App\Http\Controllers\Api\V1\MasterData\WarehouseOptionsController;
use App\Models\MasterData\District;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Regency;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('auth/login', LoginController::class)->middleware('throttle:login')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', MeController::class)->name('auth.me');
        Route::put('auth/active-group', ActiveGroupController::class)->name('auth.active-group');
        Route::post('auth/logout', LogoutController::class)->name('auth.logout');

        Route::middleware('menu:'.Polyclinic::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['polyclinic' => '[0-9]+'])->group(function () {
                Route::get('polyclinics/service-types', [PolyclinicController::class, 'serviceTypes'])->name('polyclinics.service-types');
                Route::patch('polyclinics/{polyclinic}/status', [PolyclinicController::class, 'status'])->name('polyclinics.status');
                Route::apiResource('polyclinics', PolyclinicController::class);
            });

            Route::get('lookups/warehouses', WarehouseOptionsController::class)->name('lookups.warehouses');
        });

        Route::middleware('menu:'.Regency::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->group(function () {
                Route::apiResource('regencies', RegencyController::class);
            });
            Route::get('lookups/provinces', ProvinceOptionsController::class)->name('lookups.provinces');
        });

        Route::middleware('menu:'.District::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->group(function () {
                Route::apiResource('districts', DistrictController::class);
            });
            Route::get('lookups/regencies', RegencyOptionsController::class)->name('lookups.regencies');
        });
    });
});
