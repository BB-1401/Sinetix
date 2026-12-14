<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class HoldService
{
    public function __construct(
        private readonly ReleaseExpiredHolds $releaser,
    ) {}

    /**
     * Atomically hold seats for a showtime.
     *
     * @param  array<int, int>  $seatIds
     * @return array{ok: bool, booking?: Booking, conflictSeatIds?: array<int, int>, message?: string}
     */
    public function holdSeats(
        int $showtimeId,
        array $seatIds,
        ?User $customer = null,
        string $channel = 'ONLINE',
        ?User $staff = null,
    ): array {
        $this->releaser->run();

        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));
        $maxSeats = SystemSetting::getInt('max_seats_per_booking', 10);

        if (count($seatIds) < 1) {
            return ['ok' => false, 'message' => 'Pilih minimal 1 kursi pada denah.'];
        }
        if (count($seatIds) > $maxSeats) {
            return ['ok' => false, 'message' => "Maksimal {$maxSeats} kursi per pemesanan."];
        }

        try {
            $booking = DB::transaction(function () use ($showtimeId, $seatIds, $customer, $channel, $staff) {
                $showtime = Showtime::whereKey($showtimeId)
                    ->where('status', 'ACTIVE')
                    ->where('starts_at', '>', now())
                    ->lockForUpdate()
                    ->first();

                if (!$showtime) {
                    throw new RuntimeException('Jadwal tayang tidak tersedia atau sudah dimulai.');
                }

                // Release previous pending ONLINE hold for the same customer to prevent hoarding
                if ($customer && $channel === 'ONLINE') {
                    $existingPending = Booking::where('user_id', $customer->id)
                        ->where('channel', 'ONLINE')
                        ->where('status', 'PENDING')
                        ->get();
                    foreach ($existingPending as $old) {
                        $old->status = 'CANCELLED';
                        $old->save();
                        BookingSeat::where('booking_id', $old->id)
                            ->where('seat_status', 'HELD')
                            ->update(['seat_status' => 'RELEASED']);
                    }
                }

                $validSeats = Seat::where('studio_id', $showtime->studio_id)
                    ->where('layout_version', $showtime->layout_version)
                    ->whereIn('id', $seatIds)
                    ->where('is_active', true)
                    ->get();

                if ($validSeats->count() !== count($seatIds)) {
                    throw new RuntimeException('Salah satu kursi yang dipilih tidak tersedia atau sedang nonaktif.');
                }

                $conflicts = BookingSeat::where('showtime_id', $showtime->id)
                    ->whereIn('seat_id', $seatIds)
                    ->whereIn('seat_status', ['HELD', 'BOOKED'])
                    ->pluck('seat_id')
                    ->all();

                if (!empty($conflicts)) {
                    $e = new SeatConflictException('Kursi yang dipilih baru saja diambil orang lain. Pilih kursi lain di denah.');
                    $e->conflictSeatIds = array_map('intval', $conflicts);
                    throw $e;
                }

                $snapshot = SystemSetting::policySnapshot();
                $serviceFeePerSeat = $channel === 'WALKIN' && !$snapshot['service_fee_walkin_enabled']
                    ? 0
                    : (int) $snapshot['service_fee_per_seat'];

                $seatCount = count($seatIds);
                $ticketSubtotal = $seatCount * (int) $showtime->base_price;
                $serviceFeeTotal = $seatCount * $serviceFeePerSeat;
                $totalAmount = $ticketSubtotal + $serviceFeeTotal;

                $holdMinutes = SystemSetting::getInt('seat_hold_minutes', 10);
                $holdExpiresAt = now()->addMinutes($holdMinutes);

                $booking = Booking::create([
                    'booking_code' => $this->generateBookingCode(),
                    'user_id' => $customer?->id,
                    'showtime_id' => $showtime->id,
                    'channel' => $channel,
                    'created_by_staff_id' => $staff?->id,
                    'status' => 'PENDING',
                    'ticket_subtotal' => $ticketSubtotal,
                    'service_fee_total' => $serviceFeeTotal,
                    'total_amount' => $totalAmount,
                    'policy_snapshot' => $snapshot,
                    'hold_expires_at' => $holdExpiresAt,
                ]);

                foreach ($seatIds as $seatId) {
                    BookingSeat::create([
                        'booking_id' => $booking->id,
                        'showtime_id' => $showtime->id,
                        'seat_id' => $seatId,
                        'seat_status' => 'HELD',
                        'held_until' => $holdExpiresAt,
                        'price' => $showtime->base_price,
                    ]);
                }

                return $booking;
            });

            return ['ok' => true, 'booking' => $booking->load('bookingSeats.seat', 'showtime.film', 'showtime.studio')];
        } catch (SeatConflictException $e) {
            return [
                'ok' => false,
                'conflictSeatIds' => $e->conflictSeatIds,
                'message' => $e->getMessage(),
            ];
        } catch (QueryException $e) {
            // Partial unique index violation (uq_active_seat) under race condition
            if (str_contains($e->getMessage(), 'uq_active_seat') || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                $conflicts = BookingSeat::where('showtime_id', $showtimeId)
                    ->whereIn('seat_id', $seatIds)
                    ->whereIn('seat_status', ['HELD', 'BOOKED'])
                    ->pluck('seat_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                return [
                    'ok' => false,
                    'conflictSeatIds' => $conflicts,
                    'message' => 'Kursi yang dipilih baru saja diambil orang lain. Pilih kursi lain di denah.',
                ];
            }
            throw $e;
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function releaseBooking(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            if ($booking->status === 'PENDING') {
                $booking->status = 'CANCELLED';
                $booking->save();

                BookingSeat::where('booking_id', $booking->id)
                    ->where('seat_status', 'HELD')
                    ->update(['seat_status' => 'RELEASED']);
            }
        });
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'SNX-' . strtoupper(Str::random(6));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }
}

class SeatConflictException extends RuntimeException
{
    /** @var array<int, int> */
    public array $conflictSeatIds = [];
}
