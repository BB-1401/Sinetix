<?php

namespace App\Services\Booking;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Refund;
use App\Models\Showtime;
use App\Models\ShowtimeCancellation;
use App\Models\StaffShift;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RefundService
{
    /**
     * Preview refund calculation per selected ticket based on policy_snapshot (BR-17).
     *
     * @param  array<int, int>  $ticketIds
     */
    public function previewForBooking(Booking $booking, array $ticketIds): array
    {
        $showtime = $booking->showtime;
        $now = now();
        $hoursUntilShow = $now->diffInSeconds($showtime->starts_at, false) / 3600;

        if ($hoursUntilShow <= 0) {
            return [
                'eligible' => false,
                'reason' => 'Film sudah dimulai. Tiket tidak dapat dibatalkan.',
                'hours_until_show' => $hoursUntilShow,
                'percentage' => 0,
                'items' => [],
                'total_refund' => 0,
                'total_cancellation_fee' => 0,
                'total_service_fee_retained' => 0,
            ];
        }

        $snapshot = $booking->policy_snapshot ?: SystemSetting::policySnapshot();
        $tierGt24 = (int) ($snapshot['refund_tier_gt_24h'] ?? 75);
        $tier3To24 = (int) ($snapshot['refund_tier_3_24h'] ?? 50);
        $tierLt3 = (int) ($snapshot['refund_tier_lt_3h'] ?? 25);
        $serviceFeePerSeat = (int) ($snapshot['service_fee_per_seat'] ?? 3000);
        if ($booking->channel === 'WALKIN' && !($snapshot['service_fee_walkin_enabled'] ?? true)) {
            $serviceFeePerSeat = 0;
        }

        if ($hoursUntilShow > 24) {
            $percentage = $tierGt24;
            $tierLabel = '> 24 jam sebelum tayang';
        } elseif ($hoursUntilShow >= 3) {
            $percentage = $tier3To24;
            $tierLabel = '3–24 jam sebelum tayang';
        } else {
            $percentage = $tierLt3;
            $tierLabel = '< 3 jam sebelum tayang';
        }

        $tickets = $booking->tickets()
            ->whereIn('id', $ticketIds)
            ->where('status', 'UNUSED')
            ->with(['seat', 'bookingSeat'])
            ->get();

        $items = [];
        $totalRefund = 0;
        $totalCancelFee = 0;
        $totalServiceFeeRetained = 0;

        foreach ($tickets as $ticket) {
            $price = (int) ($ticket->bookingSeat?->price ?? $showtime->base_price);
            $refundAmount = (int) round($price * ($percentage / 100));
            $cancelFee = $price - $refundAmount;

            $items[] = [
                'ticket_id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'seat_label' => $ticket->seat->label,
                'ticket_price' => $price,
                'refund_percentage' => $percentage,
                'refund_amount' => $refundAmount,
                'cancellation_fee' => $cancelFee,
                'service_fee_retained' => $serviceFeePerSeat,
            ];

            $totalRefund += $refundAmount;
            $totalCancelFee += $cancelFee;
            $totalServiceFeeRetained += $serviceFeePerSeat;
        }

        return [
            'eligible' => count($items) > 0,
            'tier_label' => $tierLabel,
            'hours_until_show' => round($hoursUntilShow, 2),
            'percentage' => $percentage,
            'tiers' => [
                'gt_24h' => $tierGt24,
                'between_3_24h' => $tier3To24,
                'lt_3h' => $tierLt3,
            ],
            'items' => $items,
            'total_refund' => $totalRefund,
            'total_cancellation_fee' => $totalCancelFee,
            'total_service_fee_retained' => $totalServiceFeeRetained,
        ];
    }

    /**
     * Customer cancels seats on their own booking (PEL-09, PEL-11, BR-16).
     * ONLINE -> PROCESSED immediately (simulated).
     * COUNTER -> REQUESTED for cash pickup at counter.
     */
    public function submitCustomerRefund(Booking $booking, array $ticketIds, string $reason, ?User $actor = null): array
    {
        $preview = $this->previewForBooking($booking, $ticketIds);
        if (!$preview['eligible']) {
            throw new RuntimeException($preview['reason'] ?? 'Tidak ada kursi yang memenuhi syarat pembatalan.');
        }

        $isOnline = $booking->channel === 'ONLINE';
        $claimDays = (int) (($booking->policy_snapshot['cash_refund_claim_days'] ?? null) ?? SystemSetting::getInt('cash_refund_claim_days', 30));

        return DB::transaction(function () use ($booking, $preview, $reason, $isOnline, $claimDays, $actor) {
            $refunds = [];
            foreach ($preview['items'] as $item) {
                $ticket = Ticket::whereKey($item['ticket_id'])->lockForUpdate()->firstOrFail();
                if ($ticket->status !== 'UNUSED') {
                    continue;
                }

                $refund = Refund::create([
                    'booking_id' => $booking->id,
                    'ticket_id' => $ticket->id,
                    'refund_method' => $isOnline ? 'SIMULATED' : 'CASH',
                    'status' => $isOnline ? 'PROCESSED' : 'REQUESTED',
                    'reason' => $reason,
                    'ticket_price' => $item['ticket_price'],
                    'refund_percentage' => $item['refund_percentage'],
                    'refund_amount' => $item['refund_amount'],
                    'cancellation_fee' => $item['cancellation_fee'],
                    'service_fee_retained' => $item['service_fee_retained'],
                    'service_fee_refunded' => 0,
                    'claim_expires_at' => $isOnline ? null : now()->addDays($claimDays),
                    'processed_at' => $isOnline ? now() : null,
                ]);

                if ($isOnline) {
                    $ticket->status = 'CANCELLED';
                    $ticket->save();
                    BookingSeat::whereKey($ticket->booking_seat_id)->update(['seat_status' => 'RELEASED']);
                }

                $refunds[] = $refund;
            }

            if ($isOnline) {
                $this->syncBookingStatusAfterRefund($booking);
            }

            AuditLog::record(
                $isOnline ? 'ONLINE_REFUND_PROCESSED' : 'CASH_REFUND_REQUESTED',
                "Pembatalan " . count($refunds) . " kursi pada {$booking->booking_code}",
                'Booking',
                $booking->booking_code,
                null,
                ['total_refund' => $preview['total_refund'], 'method' => $isOnline ? 'SIMULATED' : 'CASH'],
                $reason,
                $actor
            );

            return ['ok' => true, 'refunds' => $refunds, 'preview' => $preview];
        });
    }

    /**
     * Cashier processes a cash refund at the counter (PTG-22..PTG-26).
     */
    public function processCashRefund(
        Refund $refund,
        User $staff,
        StaffShift $shift,
        bool $identityVerified,
    ): Refund {
        if (!$identityVerified) {
            throw new RuntimeException('Verifikasi identitas pemesan wajib dicentang sebelum menyerahkan tunai.');
        }

        if ($shift->status !== 'OPEN' || $shift->staff_id !== $staff->id) {
            throw new RuntimeException('Buka shift kasir terlebih dahulu sebelum memproses refund tunai.');
        }

        if ($shift->isOverdue()) {
            throw new RuntimeException('Shift Anda sudah terbuka lebih dari 12 jam. Tutup shift terlebih dahulu.');
        }

        return DB::transaction(function () use ($refund, $staff, $shift) {
            $refund = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();

            if ($refund->status !== 'REQUESTED') {
                throw new RuntimeException('Permintaan refund ini sudah diproses atau ditolak.');
            }

            if ($refund->claim_expires_at && $refund->claim_expires_at->isPast()) {
                throw new RuntimeException('Batas waktu klaim refund tunai telah kedaluwarsa.');
            }

            $booking = $refund->booking;
            if (!in_array($booking->channel, ['COUNTER', 'WALKIN'], true) && !$refund->batch_id) {
                throw new RuntimeException('Pembatalan booking online dilakukan pelanggan sendiri.');
            }

            if ($refund->ticket) {
                $ticket = Ticket::whereKey($refund->ticket_id)->lockForUpdate()->first();
                if ($ticket && !$refund->batch_id) {
                    if ($ticket->status === 'USED') {
                        throw new RuntimeException('Tiket sudah dipakai dan tidak dapat direfund.');
                    }
                    if ($booking->showtime->starts_at->isPast()) {
                        throw new RuntimeException('Film sudah dimulai. Refund tidak dapat diproses.');
                    }
                }
                if ($ticket && $ticket->status !== 'CANCELLED') {
                    $ticket->status = 'CANCELLED';
                    $ticket->save();
                    BookingSeat::whereKey($ticket->booking_seat_id)->update(['seat_status' => 'RELEASED']);
                }
            }

            $refund->update([
                'status' => 'PROCESSED',
                'shift_id' => $shift->id,
                'processed_by' => $staff->id,
                'identity_verified' => true,
                'processed_at' => now(),
            ]);

            $this->syncBookingStatusAfterRefund($booking);
            $shift->recalculateExpectedCash();

            AuditLog::record(
                'CASH_REFUND_PROCESSED',
                "Serah tunai refund Rp" . number_format($refund->refund_amount, 0, ',', '.') . " untuk {$booking->booking_code}",
                'Refund',
                $refund->id,
                ['status' => 'REQUESTED'],
                ['status' => 'PROCESSED', 'shift_id' => $shift->id],
                $refund->reason,
                $staff
            );

            return $refund->fresh();
        });
    }

    /**
     * Cancel an entire showtime by Cinema Admin with 100% ticket + 100% service fee refund (ADM-19..23, BR-19).
     */
    public function cancelShowtimeByCinema(Showtime $showtime, string $reason, ?string $note, User $admin): ShowtimeCancellation
    {
        if ($showtime->status === 'CANCELLED') {
            throw new RuntimeException('Jadwal ini sudah dibatalkan sebelumnya.');
        }

        $batchId = 'BTL-' . strtoupper(Str::random(8));
        $claimDays = SystemSetting::getInt('cash_refund_claim_days', 30);

        return DB::transaction(function () use ($showtime, $reason, $note, $admin, $batchId, $claimDays) {
            $showtime = Showtime::whereKey($showtime->id)->lockForUpdate()->firstOrFail();
            $showtime->status = 'CANCELLED';
            $showtime->save();

            $cancellation = ShowtimeCancellation::create([
                'showtime_id' => $showtime->id,
                'batch_id' => $batchId,
                'reason' => $reason,
                'note' => $note,
                'cancelled_by' => $admin->id,
                'status' => 'RUNNING',
            ]);

            $bookings = $showtime->bookings()
                ->whereIn('status', ['PENDING', 'CONFIRMED', 'PARTIALLY_REFUNDED', 'USED'])
                ->with(['tickets.bookingSeat', 'bookingSeats'])
                ->get();

            $affectedBookings = 0;
            $affectedSeats = 0;
            $totalRefund = 0;

            foreach ($bookings as $booking) {
                $affectedBookings++;

                if ($booking->status === 'PENDING') {
                    $booking->status = 'CANCELLED';
                    $booking->save();
                    $booking->payments()->where('status', 'PENDING')->update(['status' => 'EXPIRED']);
                    BookingSeat::where('booking_id', $booking->id)->update(['seat_status' => 'RELEASED']);
                    continue;
                }

                $snapshot = $booking->policy_snapshot ?: SystemSetting::policySnapshot();
                $serviceFeePerSeat = ($booking->channel === 'WALKIN' && !($snapshot['service_fee_walkin_enabled'] ?? true))
                    ? 0
                    : (int) ($snapshot['service_fee_per_seat'] ?? 3000);

                $isOnline = $booking->channel === 'ONLINE';

                foreach ($booking->tickets as $ticket) {
                    if ($ticket->status === 'CANCELLED') {
                        continue;
                    }

                    $price = (int) ($ticket->bookingSeat?->price ?? $showtime->base_price);
                    $refundTotalPerSeat = $price + $serviceFeePerSeat;

                    Refund::create([
                        'booking_id' => $booking->id,
                        'ticket_id' => $ticket->id,
                        'refund_method' => $isOnline ? 'SIMULATED' : 'CASH',
                        'status' => $isOnline ? 'PROCESSED' : 'REQUESTED',
                        'reason' => "Pembatalan jadwal oleh bioskop: {$reason}",
                        'ticket_price' => $price,
                        'refund_percentage' => 100,
                        'refund_amount' => $refundTotalPerSeat,
                        'cancellation_fee' => 0,
                        'service_fee_retained' => 0,
                        'service_fee_refunded' => $serviceFeePerSeat,
                        'batch_id' => $batchId,
                        'claim_expires_at' => $isOnline ? null : now()->addDays($claimDays),
                        'processed_at' => $isOnline ? now() : null,
                    ]);

                    $ticket->status = 'CANCELLED';
                    $ticket->save();
                    BookingSeat::whereKey($ticket->booking_seat_id)->update(['seat_status' => 'RELEASED']);

                    $affectedSeats++;
                    $totalRefund += $refundTotalPerSeat;
                }

                $booking->status = 'REFUNDED';
                $booking->save();
                $booking->payments()->where('status', 'PAID')->update(['status' => 'REFUNDED']);
            }

            $cancellation->update([
                'affected_bookings' => $affectedBookings,
                'affected_seats' => $affectedSeats,
                'total_refund' => $totalRefund,
                'status' => 'DONE',
            ]);

            AuditLog::record(
                'SHOWTIME_CANCELLED_BY_CINEMA',
                "Pembatalan jadwal #{$showtime->id} ({$affectedBookings} booking, {$affectedSeats} kursi, total refund Rp" . number_format($totalRefund, 0, ',', '.') . ")",
                'Showtime',
                $showtime->id,
                ['status' => 'ACTIVE'],
                ['status' => 'CANCELLED', 'batch_id' => $batchId],
                trim("{$reason} {$note}"),
                $admin
            );

            return $cancellation;
        });
    }

    public function syncBookingStatusAfterRefund(Booking $booking): void
    {
        $booking->refresh();
        $totalTickets = $booking->tickets()->count();
        $cancelledTickets = $booking->tickets()->where('status', 'CANCELLED')->count();

        if ($totalTickets > 0 && $cancelledTickets >= $totalTickets) {
            $booking->status = 'REFUNDED';
            $booking->save();
            $booking->payments()->where('status', 'PAID')->update(['status' => 'REFUNDED']);
        } elseif ($cancelledTickets > 0) {
            $booking->status = 'PARTIALLY_REFUNDED';
            $booking->save();
            $booking->payments()->where('status', 'PAID')->update(['status' => 'PARTIALLY_REFUNDED']);
        }
    }
}
