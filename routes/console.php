<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Refresh marketplace prices & stock for connected seller accounts (needs the scheduler: `php artisan schedule:work`, or cron in production).
\Illuminate\Support\Facades\Schedule::command('marketplaces:sync')->dailyAt('06:30')->withoutOverlapping()->onOneServer();

// Give back stock held by checkouts that were never paid (checkout also does this on demand).
\Illuminate\Support\Facades\Schedule::command('shop:release-expired')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
