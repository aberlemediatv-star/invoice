<?php

/**
 * Artisan-Befehle und Scheduler (`php artisan schedule:run`).
 *
 * @see docs/BACKEND.md
 */
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$currencySync = Schedule::command('currency:sync-rates');
$currencySyncFrequency = strtolower((string) config('currency.sync_frequency', 'daily'));
if ($currencySyncFrequency === 'hourly') {
    $currencySync->hourly();
} else {
    $currencySync->dailyAt('06:30');
}

Schedule::command('portals:dispatch-due')->hourly();

Schedule::command('retention:flag')->weekly();

Schedule::command('backup:application')->weeklyOn(0, '03:00');
