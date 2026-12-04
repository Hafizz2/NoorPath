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
Schedule::command('rihla:send-announcements')->everyFiveMinutes()->withoutOverlapping();

// Nightly backup of the database, uploads and .env (config/backup.php), kept 30 days.
// Ethiopian night time, when almost nobody is learning.
Schedule::command('backup:clean')->dailyAt('01:00')->timezone('Africa/Addis_Ababa');
Schedule::command('backup:run')->dailyAt('01:30')->timezone('Africa/Addis_Ababa')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone('Africa/Addis_Ababa');
