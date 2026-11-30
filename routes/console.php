<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sync:daily-dja')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('training:notify-expiring')->dailyAt('07:30');
Schedule::command('hr:notify-expiring')->dailyAt('07:35');
Schedule::command('workforce:notify-pending-and-alerts')->dailyAt('07:40');
Schedule::command('tools:notify-alerts')->dailyAt('07:45');
Schedule::command('sync:ac-movement')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('acsc:sync-photos')->everyTenMinutes()->withoutOverlapping();
Schedule::command('ict:match-findings')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('acsc:sync-defect-status')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('sources:sync --every=hourly')->hourly()->withoutOverlapping();   // briefing evidence, CBM closing
Schedule::command('sources:sync --every=daily')->dailyAt('05:30')->withoutOverlapping();   // AMM working groups, targets
Schedule::command('dailyreport:auto-submit')->everyFifteenMinutes();
Schedule::command('dja:notify-missing-reasons')->hourly()->between('6:00', '18:00');
Schedule::command('ims:notify-overdue-loans')->dailyAt('08:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('report:daily')->dailyAt('10:00');
Schedule::command('ops:watch')->everyThirtyMinutes();
Schedule::command('app:backup-database')->monthlyOn(1, '02:00');
Schedule::command('app:snapshot-capacity-data')->dailyAt('16:00');
Schedule::command('dashboard:sync-summaries')->everyTenMinutes()->withoutOverlapping();
