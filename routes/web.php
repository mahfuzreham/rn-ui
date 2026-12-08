<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\SSOController;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'show'])
    ->middleware('throttle:10,1')
    ->name('installer.show');

Route::post('/install', [InstallerController::class, 'install'])
    ->middleware('throttle:5,1')
    ->name('installer.install');

Route::get('/sso/consume', [SSOController::class, 'consume'])
    ->middleware('throttle:10,1')
    ->name('sso.consume');

Route::get('/', function () {
    if (!is_file(storage_path('app/installed.lock'))) {
        return redirect()->route('installer.show');
    }

    return redirect()->route('dashboard');
});

Route::middleware('whmcs.client')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [SSOController::class, 'logout'])->name('logout');
});

Route::get('/health/whmcs', [HealthController::class, 'whmcs'])
    ->middleware('throttle:10,1')
    ->name('health.whmcs');
