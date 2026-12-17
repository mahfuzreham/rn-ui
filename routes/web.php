<?php

use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\CustomerModulesController;
use App\Http\Controllers\CustomerModulesAdminController;
use App\Http\Middleware\EnsurePlatformAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('customer.login'))->name('home');
Route::get('/payments/bkash/callback', [PaymentController::class, 'bkashCallback'])->middleware('throttle:20,1')->name('payments.bkash.callback');
Route::get('/payments/shurjopay/callback', [PaymentController::class, 'shurjoPayCallback'])->middleware('throttle:20,1')->name('payments.shurjopay.callback');

Route::prefix('client')->name('customer.')->group(function (): void {
    Route::get('/login', [CustomerAuthController::class, 'login'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');
    Route::get('/register', [CustomerAuthController::class, 'register'])->name('register');
    Route::get('/forgot-password', [CustomerAuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/forgot-password', [CustomerAuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password', [CustomerAuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('/reset-password', [CustomerAuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password.update');
    Route::post('/register', [CustomerAuthController::class, 'store'])->middleware('throttle:3,1')->name('store');
    Route::get('/', [CustomerAuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/catalog', [BillingController::class, 'catalog'])->name('catalog');
    Route::get('/domains', [CustomerModulesController::class, 'domains'])->name('domains');
    Route::get('/tickets', [CustomerModulesController::class, 'tickets'])->name('tickets');
    Route::post('/tickets', [CustomerModulesController::class, 'createTicket'])->middleware('throttle:5,1')->name('tickets.store');
    Route::get('/tickets/{ticket}', [CustomerModulesController::class, 'showTicket'])->whereNumber('ticket')->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [CustomerModulesController::class, 'replyTicket'])->whereNumber('ticket')->middleware('throttle:10,1')->name('tickets.reply');
    Route::get('/wallet', [CustomerModulesController::class, 'wallet'])->name('wallet');
    Route::post('/wallet/deposits', [CustomerModulesController::class, 'deposit'])->middleware('throttle:5,1')->name('wallet.deposit');
    Route::post('/wallet/invoices/{invoice}/pay', [CustomerModulesController::class, 'payInvoice'])->whereNumber('invoice')->middleware('throttle:5,1')->name('wallet.invoice.pay');
    Route::get('/affiliate', [CustomerModulesController::class, 'affiliate'])->name('affiliate');
    Route::post('/affiliate/join', [CustomerModulesController::class, 'joinAffiliate'])->middleware('throttle:3,1')->name('affiliate.join');
    Route::post('/affiliate/withdrawals', [CustomerModulesController::class, 'withdrawAffiliate'])->middleware('throttle:3,1')->name('affiliate.withdraw');

    Route::post('/domain-check', [BillingController::class, 'checkDomainAvailability'])->middleware('throttle:10,1')->name('domain-check');
    Route::post('/order/{product}', [BillingController::class, 'order'])->middleware('throttle:10,1')->name('order');
    Route::post('/invoices/{invoice}/bkash', [PaymentController::class, 'checkout'])->middleware('throttle:5,1')->name('payments.bkash');
    Route::post('/invoices/{invoice}/shurjopay', [PaymentController::class, 'checkoutShurjoPay'])->middleware('throttle:5,1')->name('payments.shurjopay');
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
});


Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [PlatformAdminController::class, 'login'])->name('login');
    Route::post('/login', [PlatformAdminController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');

    Route::middleware(EnsurePlatformAdmin::class)->group(function (): void {
        Route::get('/', [PlatformAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/modules', [PlatformAdminController::class, 'modules'])->name('modules');
        Route::get('/customer-modules', [CustomerModulesAdminController::class, 'index'])->name('customer-modules');
        Route::post('/customer-modules/deposits/{id}', [CustomerModulesAdminController::class, 'deposit'])->whereNumber('id')->name('customer-modules.deposits');
        Route::post('/customer-modules/affiliates/{id}', [CustomerModulesAdminController::class, 'affiliate'])->whereNumber('id')->name('customer-modules.affiliates');
        Route::post('/customer-modules/withdrawals/{id}', [CustomerModulesAdminController::class, 'withdrawal'])->whereNumber('id')->name('customer-modules.withdrawals');
        Route::post('/customer-modules/tickets/{id}', [CustomerModulesAdminController::class, 'ticket'])->whereNumber('id')->name('customer-modules.tickets');

        Route::get('/products', [BillingController::class, 'products'])->name('products');
        Route::post('/products', [BillingController::class, 'storeProduct'])->middleware('throttle:10,1')->name('products.store');
        Route::get('/orders', [BillingController::class, 'orders'])->name('orders');
        Route::get('/services', [ServiceController::class, 'index'])->name('services');
        Route::post('/services/{service}/activate-manual', [ServiceController::class, 'activateManual'])->middleware('throttle:10,1')->name('services.activate-manual');
        Route::post('/services/{service}/provision-spaceship', [ServiceController::class, 'provisionSpaceshipDomain'])->middleware('throttle:5,1')->name('services.provision-spaceship');
        Route::post('/services/{service}/refresh-spaceship', [ServiceController::class, 'refreshSpaceshipDomain'])->middleware('throttle:10,1')->name('services.refresh-spaceship');
        Route::post('/services/{service}/provision-cpanel', [ServiceController::class, 'provisionCpanel'])->middleware('throttle:5,1')->name('services.provision-cpanel');
        Route::post('/services/{service}/provision-plesk', [ServiceController::class, 'provisionPlesk'])->middleware('throttle:5,1')->name('services.provision-plesk');
        Route::post('/orders/{order}/manual-payment', [BillingController::class, 'recordManualPayment'])->middleware('throttle:5,1')->name('orders.manual-payment');
        Route::post('/modules', [PlatformAdminController::class, 'storeModule'])->middleware('throttle:10,1')->name('modules.store');
        Route::post('/modules/{module}/toggle', [PlatformAdminController::class, 'toggleModule'])->middleware('throttle:10,1')->name('modules.toggle');
        Route::get('/settings', [PlatformAdminController::class, 'settings'])->name('settings');
        Route::get('/integrations', [PlatformAdminController::class, 'integrations'])->name('integrations');
        Route::post('/integrations/{type}', [PlatformAdminController::class, 'saveIntegration'])->middleware('throttle:10,1')->name('integrations.save');
        Route::post('/integrations/{type}/{key}/test', [PlatformAdminController::class, 'testIntegration'])->middleware('throttle:3,1')->name('integrations.test');
        Route::post('/settings/smtp', [PlatformAdminController::class, 'saveMail'])->middleware('throttle:5,1')->name('settings.smtp');
        Route::post('/settings/smtp-test', [PlatformAdminController::class, 'sendMailTest'])->middleware('throttle:3,1')->name('settings.smtp-test');
        Route::post('/logout', [PlatformAdminController::class, 'logout'])->name('logout');
    });
});
