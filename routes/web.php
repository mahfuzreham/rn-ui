<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', DashboardController::class)
    ->name('dashboard');

Route::get('/health/whmcs', [HealthController::class, 'whmcs'])
    ->middleware('throttle:10,1')
    ->name('health.whmcs');
