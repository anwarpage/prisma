<?php

use App\Models\InternProfile;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tutup magang yang tanggal selesainya sudah lewat setiap dini hari WITA
Schedule::call(function () {
    InternProfile::where('status', 'ACTIVE')
        ->whereDate('end_date', '<', today())
        ->update(['status' => 'COMPLETED']);
})->dailyAt('00:05')->name('prisma:close-ended-internships');
