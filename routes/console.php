<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// FSRS Scheduled Tasks
Schedule::command('fsrs:update-statistics')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('fsrs:build-queue')
    ->hourly()
    ->withoutOverlapping();
