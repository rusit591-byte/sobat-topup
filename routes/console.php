<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tutup pesanan yang tidak dibayar sampai batas waktu. Di server alwaysdata perintah ini
// dijalankan langsung oleh scheduled task tiap 5 menit; di laptop bisa lewat "php artisan schedule:work".
Schedule::command('pesanan:tutup-kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();
