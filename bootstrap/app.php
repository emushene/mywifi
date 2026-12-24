<?php

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {

        // Trust forwarded headers from the Kubernetes pod network (Traefik).
        $middleware->trustProxies(
            at: [
                '172.24.0.1/32',
                '10.42.0.0/16',
            ],
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO |
                Request::HEADER_X_FORWARDED_PREFIX
        );

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'organization' => EnsureOrganizationAccess::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('portal*')
                ? route('portal.login')
                : route('admin.login')
        );
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->is_admin
                ? route('admin.dashboard')
                : route('portal.dashboard')
        );

        $middleware->validateCsrfTokens(except: [
            'mpesa/callback',
            'mikrotik/hotspot/login',
            'mikrotik/onboard/*',
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
