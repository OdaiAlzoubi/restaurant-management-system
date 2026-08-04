<?php

use App\Domains\QrSession\Jobs\ExpireStaleQrSessionsJob;
use App\Domains\Reporting\Jobs\GenerateDailySalesSummaryJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ExpireStaleQrSessionsJob)->everyFiveMinutes();
Schedule::job(new GenerateDailySalesSummaryJob)->dailyAt('00:05');

Schedule::command('backup:run')->dailyAt('02:00');
Schedule::command('backup:clean')->dailyAt('02:30');
