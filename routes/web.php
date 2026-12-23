<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\RouterController;
use App\Http\Controllers\Admin\SessionController as AdminSessionController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\Mikrotik\HotspotLoginController;
use App\Http\Controllers\Mikrotik\MikrotikPullController;
use App\Http\Controllers\MpesaCallbackController;
use App\Http\Controllers\PaymentController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('admin.login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AdminLoginController::class, 'create'])
        ->name('admin.login');

    Route::post('/login', [AdminLoginController::class, 'store'])
        ->name('admin.login.store');
});

// Public customer payment endpoints
Route::post('/payments/stk-push', [
    PaymentController::class,
    'stkPush',
])->middleware('throttle:5,1')->name('payments.stk-push');

// Public Safaricom callback
Route::post('/mpesa/callback', [
    MpesaCallbackController::class,
    'handle',
])->withoutMiddleware([
    PreventRequestForgery::class,
])->name('mpesa.callback');

// public customer portal
Route::get('/wifi', [
    CustomerPortalController::class,
    'index',
])->name('customer.portal');

Route::get('/payments/status/{publicId}', [
    PaymentController::class,
    'status',
])->middleware('throttle:30,1')->name('payments.status');

Route::post('/payments/reconnect', [
    PaymentController::class,
    'reconnect',
])->middleware('throttle:10,1')->name('payments.reconnect');

Route::post(
    '/mikrotik/hotspot/login',
    [HotspotLoginController::class, 'handle']
)->middleware('throttle:30,1')
    ->name('mikrotik.hotspot.login');

Route::get(
    '/mikrotik/bootstrap/{token}',
    [MikrotikPullController::class, 'bootstrap']
)->middleware('throttle:30,1')
    ->name('mikrotik.bootstrap');

Route::post(
    '/mikrotik/onboard/{token}',
    [MikrotikPullController::class, 'onboard']
)->middleware('throttle:30,1')
    ->name('mikrotik.onboard');

Route::get(
    '/mikrotik/sync/{token}',
    [MikrotikPullController::class, 'sync']
)->middleware('throttle:120,1')
    ->name('mikrotik.sync');

// Admin logout
Route::post('/logout', [AdminLoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('admin.logout');

// Protected admin routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::resource('locations', LocationController::class)
            ->except(['show']);

        Route::post('/routers/quick-onboard', [
            RouterController::class,
            'quickOnboard',
        ])->name('routers.quick-onboard');

        Route::resource('routers', RouterController::class);

        Route::post('/routers/{router}/test-connection', [
            RouterController::class,
            'testConnection',
        ])->name('routers.test-connection');

        Route::post('/routers/{router}/provision', [
            RouterController::class,
            'provision',
        ])->name('routers.provision');

        Route::post('/routers/{router}/regenerate-secret', [
            RouterController::class,
            'regenerateSecret',
        ])->name('routers.regenerate-secret');

        Route::get('/routers/{router}/portal-html', [
            RouterController::class,
            'downloadPortalHtml',
        ])->name('routers.portal-html');

        Route::resource('packages', PackageController::class)
            ->except(['show']);

        Route::get('/payments', [AdminPaymentController::class, 'index'])
            ->name('payments.index');

        Route::get('/sessions', [AdminSessionController::class, 'index'])
            ->name('sessions.index');

        Route::post('/sessions/{session}/disconnect', [AdminSessionController::class, 'disconnect'])
            ->name('sessions.disconnect');
    });
