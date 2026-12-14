<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The backup command itself decides per tenant whether a backup is due (daily/weekly/hourly at the
// configured time). Checking every 15 minutes is enough for that and avoids booting Laravel 60x per hour.
Schedule::command('db:backup --scheduled')->everyFifteenMinutes()->withoutOverlapping(120);

// Keep the activity log from growing forever (entries older than 90 days are removed in chunks).
Schedule::command('model:prune', ['--model' => [\App\Modules\AuditLog\Models\ActivityLog::class]])
    ->dailyAt('03:15')
    ->withoutOverlapping();
