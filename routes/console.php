<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chronic medication reminders (needs the Laravel scheduler: * * * * * php artisan schedule:run)
Illuminate\Support\Facades\Schedule::command('whatsapp:send-refill-reminders')->dailyAt('10:00')->withoutOverlapping();

// Daily backup (database + uploads) kept in storage/app/backups, see config/backup.php
if (config('backup.enabled')) {
    Illuminate\Support\Facades\Schedule::command('backup:run')->dailyAt(config('backup.time'))->withoutOverlapping();
}
