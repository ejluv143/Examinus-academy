<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reference Watch: students' kept sources are re-checked once a week. Production runs the scheduler from a cron entry.
Schedule::command('reference-watch:run')->weeklyOn(1, '06:00')->withoutOverlapping();
