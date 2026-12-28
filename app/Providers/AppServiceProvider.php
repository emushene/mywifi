<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('stk-push', function (Request $request): array {
            $phone = preg_replace('/\D+/', '', (string) $request->input('phone_number', ''));

            return [
                Limit::perMinute(5)->by('stk-phone:'.($phone ?: 'unknown').'|'.$request->ip()),
                Limit::perMinute(60)->by('stk-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('reconnect', function (Request $request): array {
            $identifier = strtolower(trim((string) $request->input('identifier', '')));

            return [
                Limit::perMinute(10)->by('recon-id:'.($identifier ?: 'unknown').'|'.$request->ip()),
                Limit::perMinute(100)->by('recon-ip:'.$request->ip()),
            ];
        });
    }
}
