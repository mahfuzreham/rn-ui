<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\PortalActionController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalAdminController;
use App\Http\Controllers\PortalPageController;
use App\Http\Controllers\SSOController;
use App\Http\Middleware\EnsurePortalAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'show'])->middleware('throttle:10,1')->name('installer.show');
Route::get('/install/complete', [InstallerController::class, 'complete'])->middleware('throttle:10,1')->name('installer.complete');
Route::post('/install/check-whmcs', [InstallerController::class, 'checkWhmcsPermissions'])->middleware('throttle:5,1')->name('installer.check-whmcs');
Route::post('/install', [InstallerController::class, 'install'])->middleware('throttle:5,1')->name('installer.install');
Route::get('/sso/consume', [SSOController::class, 'consume'])->middleware('throttle:10,1')->name('sso.consume');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/login/2fa', [PortalAuthController::class, 'showTwoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [PortalAuthController::class, 'verifyTwoFactor'])->middleware('throttle:5,1')->name('login.2fa.verify');
    Route::get('/register', [PortalAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [PortalAuthController::class, 'register'])->middleware('throttle:3,1')->name('register.submit');
    Route::get('/forgot-password', [PortalAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [PortalAuthController::class, 'forgotPassword'])->middleware('throttle:3,1')->name('password.email');
});

Route::get('/', function () {
    if (!is_file(storage_path('app/installed.lock'))) return redirect()->route('installer.show');

    return view('home');
})->name('home');

Route::middleware('whmcs.client')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('portal.feature:dashboard')->name('dashboard');
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');
    Route::get('/services', [PortalPageController::class, 'services'])->middleware('portal.feature:services')->name('services');
    Route::get('/services/{service}', [PortalPageController::class, 'serviceDetails'])->whereNumber('service')->middleware('portal.feature:services')->name('services.show');
    Route::get('/domains', [PortalPageController::class, 'domains'])->middleware('portal.feature:domains')->name('domains');
    Route::get('/domains/{domain}', [PortalPageController::class, 'domainDetails'])->whereNumber('domain')->middleware('portal.feature:domains')->name('domains.show');
    Route::get('/invoices', [PortalPageController::class, 'invoices'])->middleware('portal.feature:invoices')->name('invoices');
    Route::get('/support', [PortalPageController::class, 'support'])->middleware('portal.feature:support')->name('support.index');
    Route::get('/orders', [PortalActionController::class, 'orders'])->middleware('portal.feature:orders')->name('orders');
    Route::post('/orders', [PortalActionController::class, 'placeOrder'])->middleware('throttle:5,1')->middleware('portal.feature:orders')->name('orders.submit');
    Route::get('/invoices/{invoice}/pay', [PortalActionController::class, 'payInvoice'])->whereNumber('invoice')->middleware('portal.feature:invoices')->name('invoices.pay');
    Route::get('/support/new', [PortalActionController::class, 'tickets'])->middleware('portal.feature:support')->name('tickets.create');
    Route::get('/support/{ticket}', [PortalActionController::class, 'showTicket'])->whereNumber('ticket')->middleware('portal.feature:support')->name('tickets.show');
    Route::post('/support', [PortalActionController::class, 'openTicket'])->middleware('throttle:5,1')->middleware('portal.feature:support')->name('tickets.submit');
    Route::post('/support/{ticket}/reply', [PortalActionController::class, 'replyTicket'])->whereNumber('ticket')->middleware('throttle:5,1')->middleware('portal.feature:support')->name('tickets.reply');
    Route::get('/student-discount', [PortalActionController::class, 'studentDiscount'])->middleware('portal.feature:student_discount')->name('student-discount');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [PortalAdminController::class, 'login'])->name('login');
    Route::post('/login', [PortalAdminController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');
    Route::middleware(EnsurePortalAdmin::class)->group(function (): void {
        Route::get('/settings', [PortalAdminController::class, 'settings'])->name('settings');
        Route::post('/settings/integration', [PortalAdminController::class, 'saveIntegration'])->middleware('throttle:5,1')->name('settings.integration');
        Route::post('/settings/test-integration', [PortalAdminController::class, 'testIntegration'])->middleware('throttle:3,1')->name('settings.test-integration');
        Route::post('/settings/features', [PortalAdminController::class, 'saveFeatures'])->middleware('throttle:5,1')->name('settings.features');
        Route::post('/promotions', [PortalAdminController::class, 'savePromotion'])->middleware('throttle:5,1')->name('promotions.store');
        Route::delete('/promotions/{promotion}', [PortalAdminController::class, 'deletePromotion'])->name('promotions.delete');
        Route::post('/logout', [PortalAdminController::class, 'logout'])->name('logout');
    });
});

Route::get('/health/whmcs', [HealthController::class, 'whmcs'])->middleware('throttle:10,1')->name('health.whmcs');
