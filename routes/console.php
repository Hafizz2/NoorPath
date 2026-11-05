<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The daily "come and learn / keep your streak" reminder, at each learner's chosen hour.
// Needs the server's cron to run `php artisan schedule:run` every minute.
Schedule::command('rihla:send-reminders')->hourly()->withoutOverlapping();
