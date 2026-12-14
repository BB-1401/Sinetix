<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Refund;
use App\Models\Showtime;
use App\Models\StaffShift;
use App\Models\Ticket;
use App\Services\Booking\ReleaseExpiredHolds;

class DashboardController extends Controller
{
    public function index(ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $todayStart = now('Asia/Jakarta')->startOfDay()->utc();
        $todayEnd = now('Asia/Jakarta')->endOfDay()->utc();

        $paidBookingsToday = Booking::whereIn('status', ['CONFIRMED', 'PARTIALLY_REFUNDED', 'USED'])
            ->whereBetween('confirmed_at', [$todayStart, $todayEnd])
            ->get();

        $ticketsSoldNet = Ticket::whereIn('status', ['UNUSED', 'USED'])
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();
        $ticketsUsedToday = Ticket::where('status', 'USED')
            ->whereBetween('used_at', [$todayStart, $todayEnd])
            ->count();

        $ticketRevenue = (int) $paidBookingsToday->sum('ticket_subtotal');
        $serviceFeeRevenue = (int) $paidBookingsToday->sum('service_fee_total');
        $refundTotal = (int) Refund::where('status', 'PROCESSED')
            ->whereBetween('processed_at', [$todayStart, $todayEnd])
            ->sum('refund_amount');
        $cancellationFeeTotal = (int) Refund::where('status', 'PROCESSED')
            ->whereBetween('processed_at', [$todayStart, $todayEnd])
            ->sum('cancellation_fee');

        $todayShowtimes = Showtime::with(['film', 'studio'])
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get()
            ->map(function (Showtime $st) {
                $st->capacity = $st->activeCapacity();
                $st->sold = $st->tickets()->whereIn('status', ['UNUSED', 'USED'])->count();
                $st->checked_in = $st->tickets()->where('status', 'USED')->count();
                $st->occupancy = $st->capacity > 0 ? round(($st->sold / $st->capacity) * 100, 1) : 0;
                return $st;
            });

        $avgOccupancy = $todayShowtimes->count() > 0 ? round($todayShowtimes->avg('occupancy'), 1) : 0;
        $checkInRatio = $ticketsSoldNet > 0 ? round(($ticketsUsedToday / $ticketsSoldNet) * 100, 1) : 0;

        // Alerts panel (ADM-02)
        $alerts = [
            'pending_cash_refunds' => Refund::where('status', 'REQUESTED')->where('refund_method', 'CASH')->where('created_at', '<=', now()->subMinutes(30))->count(),
            'counter_near_deadline' => Booking::where('status', 'PENDING')->where('channel', 'COUNTER')->where('pay_deadline_at', '<=', now()->addMinutes(20))->count(),
            'overdue_shifts' => StaffShift::where('status', 'OPEN')->where('opened_at', '<=', now()->subHours(12))->count(),
            'variance_shifts' => StaffShift::where('status', 'CLOSED')->where('variance', '!=', 0)->count(),
            'high_occupancy' => $todayShowtimes->where('occupancy', '>=', 90)->count(),
        ];

        $recentBookings = Booking::with(['showtime.film', 'showtime.studio', 'user'])
            ->latest()
            ->limit(8)
            ->get();

        // 7-day trend
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now('Asia/Jakarta')->startOfDay()->subDays($i);
            $rev = (int) Booking::whereIn('status', ['CONFIRMED', 'PARTIALLY_REFUNDED', 'USED'])
                ->whereBetween('confirmed_at', [$d->copy()->utc(), $d->copy()->endOfDay()->utc()])
                ->sum('total_amount');
            $trend[] = ['label' => $d->translatedFormat('d M'), 'revenue' => $rev];
        }

        return view('admin.dashboard', compact(
            'ticketsSoldNet',
            'ticketRevenue',
            'serviceFeeRevenue',
            'refundTotal',
            'cancellationFeeTotal',
            'avgOccupancy',
            'checkInRatio',
            'alerts',
            'todayShowtimes',
            'recentBookings',
            'trend'
        ));
    }
}
