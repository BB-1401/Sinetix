<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Showtime;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredHolds
{
    /**
     * Release expired seat holds, expire unpaid bookings, and finish past showtimes.
     */
    public function run(): array
    {
        $now = now();
        $expiredBookingsCount = 0;
        $releasedSeatsCount = 0;

        DB::transaction(function () use ($now, &$expiredBookingsCount, &$releasedSeatsCount) {
            $expiredBookings = Booking::where('status', 'PENDING')
                ->where(function ($q) use ($now) {
                    $q->where(function ($q2) use ($now) {
                        $q2->whereIn('channel', ['ONLINE', 'WALKIN'])
                            ->whereNotNull('hold_expires_at')
                            ->where('hold_expires_at', '<=', $now);
                    })->orWhere(function ($q2) use ($now) {
                        $q2->where('channel', 'COUNTER')
                            ->whereNotNull('pay_deadline_at')
                            ->where('pay_deadline_at', '<=', $now);
                    });
                })
                ->get();

            foreach ($expiredBookings as $booking) {
                $booking->status = 'EXPIRED';
                $booking->save();

                $booking->payments()->where('status', 'PENDING')->update(['status' => 'EXPIRED']);

                $released = BookingSeat::where('booking_id', $booking->id)
                    ->where('seat_status', 'HELD')
                    ->update(['seat_status' => 'RELEASED']);

                $releasedSeatsCount += $released;
                $expiredBookingsCount++;
            }

            // Safety net: release any orphaned HELD seats past held_until
            $releasedSeatsCount += BookingSeat::where('seat_status', 'HELD')
                ->whereNotNull('held_until')
                ->where('held_until', '<=', $now)
                ->update(['seat_status' => 'RELEASED']);

            // Automatically mark finished showtimes (ADM-13)
            Showtime::where('status', 'ACTIVE')
                ->where('ends_at', '<=', $now)
                ->update(['status' => 'FINISHED']);
        });

        return [
            'expired_bookings' => $expiredBookingsCount,
            'released_seats' => $releasedSeatsCount,
        ];
    }
}
