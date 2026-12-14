<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('inventory:notify-overdue-loans')->hourly()->withoutOverlapping();
Schedule::command('inventory:backup')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('inventory:verify-backup')->dailyAt('02:00')->withoutOverlapping();
