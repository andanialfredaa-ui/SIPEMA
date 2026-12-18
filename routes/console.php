<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
<<<<<<< HEAD

// Jalankan harian: php artisan schedule:work (dev) atau cron `* * * * * php artisan schedule:run`
Illuminate\Support\Facades\Schedule::command('sipema:cek-jatuh-tempo')->dailyAt('07:00');
=======
>>>>>>> origin/main
