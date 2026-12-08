<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InstallerController;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'show'])
    ->middleware('throttle:10,1')
    ->name('installer.show');

Route::post('/install', [InstallerController::class, 'install'])
    ->middleware('throttle:5,1')
    ->name('installer.install');

Route::get('/', function () {
    if (!is_file(storage_path('app/installed.lock'))) {
        return redirect()->route('installer.show');
    }

    return redirect()->route('dashboard');
});

Route::get('/dashboard', DashboardController::class)
    ->name('dashboard');

Route::get('/health/whmcs', [HealthController::class, 'whmcs'])
    ->middleware('throttle:10,1')
    ->name('health.whmcs');
