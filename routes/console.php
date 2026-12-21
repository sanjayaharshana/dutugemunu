<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs the server's cron to run `php artisan schedule:run` every minute.
Schedule::command('tickets:check-payments')->everyFiveMinutes()->withoutOverlapping(15);
