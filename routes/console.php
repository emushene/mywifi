<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
use Illuminate\Support\Facades\Schedule;

Schedule::command('wifi:expire-sessions')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('routers:check-health')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('payments:verify-pending')
    ->everyTwoMinutes()
    ->withoutOverlapping();

Schedule::command('app:prune-stale')
    ->daily()
    ->withoutOverlapping();
