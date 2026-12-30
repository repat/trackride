<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DevicePairingController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\RouteImportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StopController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Customer\TrackingPageController;
use App\Http\Controllers\Install\InstallerController;
use App\Http\Controllers\Platform\CompanyController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('not.installed')->prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallerController::class, 'index'])->name('index');
    Route::post('/', [InstallerController::class, 'store'])->middleware('throttle:5,1')->name('store');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('locale', [LocaleController::class, 'update'])->middleware('throttle:10,1')->name('locale.update');

Route::middleware(['auth', 'installed', 'tenant.user'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('drivers', DriverController::class);
    Route::post('drivers/{driver}/pairing-token', [DevicePairingController::class, 'store'])->name('drivers.pairing.store');
    Route::post('devices/{device}/revoke', [DevicePairingController::class, 'revoke'])->name('devices.revoke');

    Route::resource('routes', RouteController::class);
    Route::post('routes/{route}/start', [RouteController::class, 'start'])->name('routes.start');
    Route::post('routes/{route}/end', [RouteController::class, 'end'])->name('routes.end');

    Route::get('routes/{route}/import-token', [RouteImportController::class, 'show'])->name('routes.import_token.show');
    Route::post('routes/{route}/import-token/download', [RouteImportController::class, 'download'])->name('routes.import_token.download');
    Route::post('routes/{route}/import-token/email', [RouteImportController::class, 'email'])->name('routes.import_token.email');
    Route::delete('routes/{route}/import-token', [RouteImportController::class, 'revoke'])->name('routes.import_token.revoke');

    Route::post('routes/{route}/stops', [StopController::class, 'store'])->name('routes.stops.store');
    Route::post('routes/{route}/stops/reorder', [StopController::class, 'reorder'])->name('routes.stops.reorder');
    Route::patch('stops/{stop}', [StopController::class, 'update'])->name('stops.update');
    Route::delete('stops/{stop}', [StopController::class, 'destroy'])->name('stops.destroy');
    Route::post('stops/{stop}/geocode', [StopController::class, 'geocode'])->middleware('throttle:30,1')->name('stops.geocode');
    Route::post('stops/{stop}/tracking-link', [StopController::class, 'createTrackingLink'])->name('stops.tracking.store');
    Route::post('stops/{stop}/tracking-link/rotate', [StopController::class, 'rotateTrackingLink'])->name('stops.tracking.rotate');
    Route::delete('stops/{stop}/tracking-link', [StopController::class, 'revokeTrackingLink'])->name('stops.tracking.revoke');

    Route::resource('users', UserController::class)->except(['show']);

    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/mail/test', [SettingController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.mail.test');

    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
});

Route::middleware(['auth', 'installed', 'platform.admin', 'cloud.edition'])
    ->prefix('platform')
    ->name('platform.')
    ->group(function () {
        Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
        Route::post('companies/{company}/suspend', [CompanyController::class, 'suspend'])->name('companies.suspend');
        Route::post('companies/{company}/reactivate', [CompanyController::class, 'reactivate'])->name('companies.reactivate');
    });

Route::get('t/{token}', [TrackingPageController::class, 'show'])->name('customer.tracking');
