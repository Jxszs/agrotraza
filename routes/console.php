<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Respaldo diario de la información a las 02:00 (hora del servidor).
Schedule::command('agrotraza:backup')->dailyAt('02:00')->withoutOverlapping();
