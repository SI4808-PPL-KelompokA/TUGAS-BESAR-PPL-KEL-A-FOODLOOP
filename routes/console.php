<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Modul 2 (PBI-06): listing Habis/Kedaluwarsa.
Schedule::command('listing:periksa-status')->everyMinute();

// Modul 5 (PBI-15): postingan forum yang lewat batas waktu jadi Kedaluwarsa.
Schedule::command('forum:periksa-status')->everyMinute();
