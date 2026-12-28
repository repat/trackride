<?php

use App\Http\Controllers\Api\V1\DeviceLocationController;
use App\Http\Controllers\Api\V1\DevicePairingController;
use App\Http\Controllers\Api\V1\DriverRouteController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\PublicTrackingController;
use App\Http\Controllers\Api\V1\StopActionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class)->name('api.v1.health');

    Route::post('device/pair', [DevicePairingController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('api.v1.device.pair');

    Route::middleware(['device.auth', 'throttle:300,1'])->group(function () {
        Route::post('device/location', [DeviceLocationController::class, 'store'])->name('api.v1.device.location');
        Route::post('device/route-import', [DriverRouteController::class, 'import'])->name('api.v1.device.route-import');
        Route::get('driver/route/current', [DriverRouteController::class, 'current'])->name('api.v1.driver.route.current');
        Route::post('driver/route/{route}/start', [DriverRouteController::class, 'start'])->name('api.v1.driver.route.start');
        Route::post('driver/route/{route}/end', [DriverRouteController::class, 'end'])->name('api.v1.driver.route.end');
        Route::post('stops/{stop}/{action}', StopActionController::class)
            ->whereIn('action', ['depart', 'arrive', 'complete', 'skip'])
            ->name('api.v1.stops.action');
    });

    Route::get('public/tracking/{token}', [PublicTrackingController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('api.v1.public.tracking');
});
