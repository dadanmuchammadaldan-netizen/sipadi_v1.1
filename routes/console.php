<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('activity-log:prune --days=7')
    ->dailyAt('01:00')
    ->description('Otomatis membersihkan log aktivitas user yang berusia lebih dari 7 hari agar kapasitas database tetap terjaga');

Schedule::command('assignments:end-expired')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->description('Otomatis menyelesaikan penugasan jabatan (Plt/Plh) yang melewati batas waktu dan memindahkan pekerjaannya');
