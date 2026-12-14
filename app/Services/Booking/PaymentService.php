<?php

namespace App\Services\Booking;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\StaffShift;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly ReleaseExpiredHolds $releaser,
    ) {}

    /**
     * Process simulated online payment or reserve Pay-at-Counter (PEL-06, PEL-07, BR-14).
     */
    public function processOnlineCheckout(
        Booking $booking,
        string $method,
        string $outcome = 'SUCCESS',
        ?string $cardLast4 = null,
    ): array {
        $this->releaser->run();
        $booking->refresh();

        if ($booking->status === 'CONFIRMED') {
            return ['ok' => true, 'booking' => $booking, 'status' => 'CONFIRMED'];
        }

        if ($booking->status !== 'PENDING') {
            return ['ok' => false, 'message' => 'Waktu pemilihan kursi telah habis atau pesanan sudah dibatalkan.'];
        }

        if ($booking->hold_expires_at && $booking->hold_expires_at->isPast()) {
            $this->releaser->run();
            return ['ok' => false, 'message' => 'Waktu hold 10 menit telah habis. Silakan pilih kursi kembali.'];
        }

        $method = strtoupper($method);

        if ($method === 'COUNTER') {
            return $this->switchToPayAtCounter($booking);
        }

        return DB::transaction(function () use ($booking, $method, $outcome, $cardLast4) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status === 'CONFIRMED') {
                return ['ok' => true, 'booking' => $booking, 'status' => 'CONFIRMED'];
            }

            $booking->terms_accepted_at = now();
            $booking->save();

            $vaNumber = $method === 'VA' ? ('8808' . str_pad((string) $booking->id, 10, '0', STR_PAD_LEFT)) : null;

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'method' => $method,
                'status' => $outcome === 'SUCCESS' ? 'PAID' : 'FAILED',
                'amount' => $booking->total_amount,
                'va_number' => $vaNumber,
                'card_last4' => $method === 'CARD' ? substr((string) $cardLast4, -4) : null,
                'reference_code' => 'SIM-' . strtoupper(Str::random(10)),
                'paid_at' => $outcome === 'SUCCESS' ? now() : null,
            ]);

            if ($outcome !== 'SUCCESS') {
                return [
                    'ok' => false,
                    'status' => 'FAILED',
                    'booking' => $booking,
                    'payment' => $payment,
                    'message' => 'Simulasi pembayaran gagal. Anda dapat memilih metode lain sebelum timer habis.',
                ];
            }

            $this->finalizeConfirmedBooking($booking);

            AuditLog::record(
                'PAYMENT_SIMULATED_PAID',
                "Pembayaran simulasi {$method} lunas untuk {$booking->booking_code}",
                'Booking',
                $booking->booking_code,
                null,
                ['method' => $method, 'amount' => $booking->total_amount],
            );

            return [
                'ok' => true,
                'status' => 'CONFIRMED',
                'booking' => $booking->fresh('tickets.seat', 'showtime.film', 'showtime.studio'),
                'payment' => $payment,
            ];
        });
    }

    /**
     * Switch booking to Pay at Counter (BR-14).
     */
    private function switchToPayAtCounter(Booking $booking): array
    {
        $showtime = $booking->showtime;
        if ($showtime->starts_at->copy()->subMinutes(60)->isPast()) {
            return [
                'ok' => false,
                'message' => 'Bayar di bioskop hanya tersedia jika jam tayang masih minimal 60 menit lagi.',
            ];
        }

        $deadlineMinutes = SystemSetting::getInt('counter_deadline_minutes', 45);
        $maxHoldMinutes = SystemSetting::getInt('counter_hold_max_minutes', 120);

        $beforeShow = $showtime->starts_at->copy()->subMinutes($deadlineMinutes);
        $afterOrder = now()->addMinutes($maxHoldMinutes);
        $payDeadline = $beforeShow->lt($afterOrder) ? $beforeShow : $afterOrder;

        DB::transaction(function () use ($booking, $payDeadline) {
            $booking->channel = 'COUNTER';
            $booking->terms_accepted_at = now();
            $booking->pay_deadline_at = $payDeadline;
            $booking->hold_expires_at = $payDeadline;
            $booking->save();

            BookingSeat::where('booking_id', $booking->id)
                ->where('seat_status', 'HELD')
                ->update(['held_until' => $payDeadline]);

            Payment::updateOrCreate(
                ['booking_id' => $booking->id, 'method' => 'COUNTER'],
                [
                    'status' => 'PENDING',
                    'amount' => $booking->total_amount,
                    'reference_code' => 'CTR-' . strtoupper(Str::random(10)),
                ]
            );
        });

        return [
            'ok' => true,
            'status' => 'PENDING_COUNTER',
            'booking' => $booking->fresh('showtime.film', 'showtime.studio'),
        ];
    }

    /**
     * Confirm cash payment at counter (PTG-15, PTG-16, PTG-21, BR-15).
     */
    public function confirmCashPayment(
        Booking $booking,
        int $cashReceived,
        User $staff,
        StaffShift $shift,
        ?string $walkinName = null,
        ?string $walkinEmail = null,
    ): array {
        $this->releaser->run();

        if ($shift->status !== 'OPEN' || $shift->staff_id !== $staff->id) {
            throw new RuntimeException('Buka shift kasir terlebih dahulu sebelum menerima transaksi tunai.');
        }

        if ($shift->isOverdue()) {
            throw new RuntimeException('Shift Anda sudah terbuka lebih dari 12 jam. Tutup shift terlebih dahulu.');
        }

        return DB::transaction(function () use ($booking, $cashReceived, $staff, $shift, $walkinName, $walkinEmail) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status === 'CONFIRMED') {
                return ['ok' => true, 'booking' => $booking->load('tickets.seat'), 'idempotent' => true];
            }

            if ($booking->status === 'EXPIRED') {
                throw new RuntimeException('Batas lunas telah lewat. Kursi telah dilepas.');
            }

            if ($booking->status !== 'PENDING') {
                throw new RuntimeException('Pesanan tidak dalam status menunggu pembayaran.');
            }

            if (!in_array($booking->channel, ['COUNTER', 'WALKIN'], true)) {
                throw new RuntimeException('Hanya pesanan kanal Loket atau Walk-in yang dapat dilunasi tunai.');
            }

            if ($booking->channel === 'COUNTER' && $booking->pay_deadline_at && $booking->pay_deadline_at->isPast()) {
                $booking->status = 'EXPIRED';
                $booking->save();
                BookingSeat::where('booking_id', $booking->id)->where('seat_status', 'HELD')->update(['seat_status' => 'RELEASED']);
                throw new RuntimeException('Batas lunas telah lewat. Kursi telah dilepas.');
            }

            if ($cashReceived < (int) $booking->total_amount) {
                throw new RuntimeException('Uang diterima kurang dari total pembayaran.');
            }

            $changeAmount = $cashReceived - (int) $booking->total_amount;

            if ($walkinName !== null) {
                $booking->walkin_name = $walkinName;
            }
            if ($walkinEmail !== null) {
                $booking->walkin_email = $walkinEmail;
            }
            $booking->terms_accepted_at = $booking->terms_accepted_at ?? now();
            $booking->save();

            $payment = $booking->payments()->where('status', 'PENDING')->first();
            if ($payment) {
                $payment->update([
                    'method' => $booking->channel === 'WALKIN' ? 'CASH' : 'COUNTER',
                    'status' => 'PAID',
                    'confirmed_by' => $staff->id,
                    'shift_id' => $shift->id,
                    'cash_received' => $cashReceived,
                    'change_amount' => $changeAmount,
                    'paid_at' => now(),
                ]);
            } else {
                $payment = Payment::create([
                    'booking_id' => $booking->id,
                    'method' => $booking->channel === 'WALKIN' ? 'CASH' : 'COUNTER',
                    'status' => 'PAID',
                    'amount' => $booking->total_amount,
                    'reference_code' => 'CSH-' . strtoupper(Str::random(10)),
                    'confirmed_by' => $staff->id,
                    'shift_id' => $shift->id,
                    'cash_received' => $cashReceived,
                    'change_amount' => $changeAmount,
                    'paid_at' => now(),
                ]);
            }

            $this->finalizeConfirmedBooking($booking);
            $shift->recalculateExpectedCash();

            AuditLog::record(
                'COUNTER_PAYMENT_CONFIRMED',
                "Konfirmasi lunas tunai {$booking->booking_code} (Rp" . number_format($booking->total_amount, 0, ',', '.') . ")",
                'Booking',
                $booking->booking_code,
                null,
                ['cash_received' => $cashReceived, 'change_amount' => $changeAmount, 'shift_id' => $shift->id],
                null,
                $staff
            );

            return [
                'ok' => true,
                'booking' => $booking->fresh('tickets.seat', 'showtime.film', 'showtime.studio', 'latestPayment'),
                'payment' => $payment,
                'change_amount' => $changeAmount,
            ];
        });
    }

    /**
     * Mark booking CONFIRMED, seats BOOKED, and issue 1 QR ticket per seat.
     */
    private function finalizeConfirmedBooking(Booking $booking): void
    {
        $booking->status = 'CONFIRMED';
        $booking->confirmed_at = now();
        $booking->save();

        $bookingSeats = BookingSeat::where('booking_id', $booking->id)
            ->whereIn('seat_status', ['HELD', 'BOOKED'])
            ->with('seat')
            ->get();

        foreach ($bookingSeats as $bs) {
            $bs->seat_status = 'BOOKED';
            $bs->held_until = null;
            $bs->save();

            $exists = Ticket::where('booking_seat_id', $bs->id)->exists();
            if (!$exists) {
                $ticketCode = 'TKT-' . strtoupper(Str::random(8));
                Ticket::create([
                    'booking_id' => $booking->id,
                    'booking_seat_id' => $bs->id,
                    'showtime_id' => $booking->showtime_id,
                    'seat_id' => $bs->seat_id,
                    'ticket_code' => $ticketCode,
                    'qr_signature' => Ticket::signCode($ticketCode, $booking->id, $bs->seat_id),
                    'status' => 'UNUSED',
                ]);
            }
        }
    }
}
