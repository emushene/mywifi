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
use App\Http\Controllers\Portal\PortalActivityController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalLocationController;
use App\Http\Controllers\Portal\PortalPackageController;
use App\Http\Controllers\Portal\PortalRouterController;
use App\Http\Controllers\Portal\PortalTeamController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/mikrotik-hotspot-billing', [PublicSiteController::class, 'hotspotBilling'])
    ->name('public.hotspot-billing');
Route::get('/services/{slug}', [PublicSiteController::class, 'showService'])
    ->name('public.services.show');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])
    ->name('public.sitemap');
Route::get('/robots.txt', [PublicSiteController::class, 'robots'])
    ->name('public.robots');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AdminLoginController::class, 'create'])
        ->name('admin.login');

    Route::post('/login', [AdminLoginController::class, 'store'])
        ->name('admin.login.store');
});

Route::prefix('portal')
    ->name('portal.')
    ->group(function () {
        Route::middleware('guest')->group(function () {
            Route::get('/login', [PortalAuthController::class, 'showLogin'])
                ->name('login');

            Route::post('/login', [PortalAuthController::class, 'login'])
                ->middleware('throttle:10,1')
                ->name('login.store');

            Route::get('/register', [PortalAuthController::class, 'showRegistration'])
                ->name('register');

            Route::post('/register', [PortalAuthController::class, 'register'])
                ->middleware('throttle:5,1')
                ->name('register.store');
        });

        Route::middleware('auth')->group(function () {
            Route::post('/logout', [PortalAuthController::class, 'logout'])
                ->name('logout');

            Route::get('/invitations/{token}', [PortalTeamController::class, 'showInvitation'])
                ->middleware('verified')
                ->name('invitation.show');

            Route::post('/invitations/{token}', [PortalTeamController::class, 'acceptInvitation'])
                ->middleware('verified')
                ->name('invitation.accept');
        });

        Route::middleware(['auth', 'verified', 'organization'])
            ->group(function () {
                Route::get('/', [PortalDashboardController::class, 'index'])
                    ->name('dashboard');

                Route::get('/locations', [PortalLocationController::class, 'index'])
                    ->name('locations.index');
                Route::get('/locations/create', [PortalLocationController::class, 'create'])
                    ->name('locations.create');
                Route::post('/locations', [PortalLocationController::class, 'store'])
                    ->name('locations.store');
                Route::get('/locations/{locationId}/edit', [PortalLocationController::class, 'edit'])
                    ->name('locations.edit');
                Route::put('/locations/{locationId}', [PortalLocationController::class, 'update'])
                    ->name('locations.update');

                Route::get('/routers', [PortalRouterController::class, 'index'])
                    ->name('routers.index');
                Route::get('/routers/create', [PortalRouterController::class, 'create'])
                    ->name('routers.create');
                Route::post('/routers', [PortalRouterController::class, 'store'])
                    ->middleware('throttle:5,1')
                    ->name('routers.store');
                Route::get('/routers/{routerId}', [PortalRouterController::class, 'show'])
                    ->name('routers.show');

                Route::get('/packages', [PortalPackageController::class, 'index'])
                    ->name('packages.index');
                Route::get('/packages/create', [PortalPackageController::class, 'create'])
                    ->name('packages.create');
                Route::post('/packages', [PortalPackageController::class, 'store'])
                    ->name('packages.store');
                Route::get('/packages/{packageId}/edit', [PortalPackageController::class, 'edit'])
                    ->name('packages.edit');
                Route::put('/packages/{packageId}', [PortalPackageController::class, 'update'])
                    ->name('packages.update');

                Route::get('/sessions', [PortalActivityController::class, 'sessions'])
                    ->name('sessions.index');
                Route::get('/payments', [PortalActivityController::class, 'payments'])
                    ->name('payments.index');

                Route::get('/team', [PortalTeamController::class, 'index'])
                    ->name('team.index');
                Route::post('/team/invitations', [PortalTeamController::class, 'invite'])
                    ->middleware('throttle:5,1')
                    ->name('team.invitations.store');
                Route::put('/team/members/{userId}', [PortalTeamController::class, 'updateMember'])
                    ->name('team.members.update');
                Route::delete('/team/members/{userId}', [PortalTeamController::class, 'removeMember'])
                    ->name('team.members.destroy');
                Route::delete('/team/invitations/{invitationId}', [PortalTeamController::class, 'revokeInvitation'])
                    ->name('team.invitations.destroy');
            });
    });

Route::middleware('auth')->group(function () {
    Route::get('/portal/email/verify', [PortalAuthController::class, 'verificationNotice'])
        ->name('verification.notice');

    Route::get('/portal/email/verify/{id}/{hash}', [PortalAuthController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/portal/email/verification-notification', [PortalAuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

// Public customer payment endpoints
Route::post('/payments/stk-push', [
    PaymentController::class,
    'stkPush',
])->middleware('throttle:stk-push')->name('payments.stk-push');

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
])->middleware('throttle:reconnect')->name('payments.reconnect');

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

Route::get(
    '/mikrotik/portal-html/{token}',
    [MikrotikPullController::class, 'portalHtml']
)->middleware('throttle:30,1')
    ->name('mikrotik.portal-html');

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

        Route::post('/sessions/{session}/reset-mac', [AdminSessionController::class, 'resetDeviceMac'])
            ->name('sessions.reset-mac');
    });
