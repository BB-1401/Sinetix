<?php

use App\Services\Booking\ReleaseExpiredHolds;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('sinetix:release-holds', function (ReleaseExpiredHolds $releaser) {
    $res = $releaser->run();
    $this->info("Released {$res['released_seats']} seats, expired {$res['expired_bookings']} bookings.");
})->purpose('Lepas kursi hold yang kedaluwarsa dan perbarui status jadwal selesai');

Schedule::command('sinetix:release-holds')->everyMinute();
