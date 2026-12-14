<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\SystemSetting;
use App\Services\Booking\HoldService;
use App\Services\Booking\PaymentService;
use App\Services\Booking\RefundService;
use App\Services\Booking\ReleaseExpiredHolds;
use App\Services\QrCodeService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function selectSeats(Showtime $showtime, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        if ($showtime->status !== 'ACTIVE' || $showtime->starts_at->isPast()) {
            return redirect()->route('film.show', $showtime->film_id)
                ->with('error', 'Jadwal tayang ini sudah dimulai atau dibatalkan.');
        }

        $showtime->load(['film', 'studio']);
        $maxSeats = SystemSetting::getInt('max_seats_per_booking', 10);
        $serviceFee = SystemSetting::getInt('service_fee_per_seat', 3000);

        return view('customer.select-seats', compact('showtime', 'maxSeats', 'serviceFee'));
    }

    public function seatmapJson(Showtime $showtime, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $layout = $showtime->layout();
        $seats = Seat::where('studio_id', $showtime->studio_id)
            ->where('layout_version', $showtime->layout_version)
            ->orderBy('grid_row')
            ->orderBy('grid_col')
            ->get();

        $occupied = BookingSeat::where('showtime_id', $showtime->id)
            ->whereIn('seat_status', ['HELD', 'BOOKED'])
            ->pluck('seat_status', 'seat_id');

        $payloadSeats = $seats->map(function (Seat $seat) use ($occupied) {
            if (!$seat->is_active) {
                $status = 'UNAVAILABLE';
            } elseif (isset($occupied[$seat->id])) {
                $status = $occupied[$seat->id];
            } else {
                $status = 'AVAILABLE';
            }

            return [
                'id' => $seat->id,
                'label' => $seat->label,
                'row_label' => $seat->row_label,
                'seat_number' => $seat->seat_number,
                'grid_row' => $seat->grid_row,
                'grid_col' => $seat->grid_col,
                'seat_shape' => $seat->seat_shape,
                'seat_zone' => $seat->seat_zone,
                'status' => $status,
            ];
        })->values();

        return response()->json([
            'layout' => $layout?->layout_json,
            'seats' => $payloadSeats,
            'serverTime' => now()->toIso8601String(),
        ]);
    }

    public function holdSeats(Request $request, Showtime $showtime, HoldService $holdService)
    {
        $data = $request->validate([
            'seat_ids' => ['required', 'array', 'min:1'],
            'seat_ids.*' => ['integer'],
        ]);

        $res = $holdService->holdSeats($showtime->id, $data['seat_ids'], $request->user(), 'ONLINE');

        if (!$res['ok']) {
            $status = !empty($res['conflictSeatIds']) ? 409 : 422;
            return response()->json([
                'message' => $res['message'],
                'conflictSeatIds' => $res['conflictSeatIds'] ?? [],
            ], $status);
        }

        $booking = $res['booking'];
        session(['active_booking_code' => $booking->booking_code]);

        return response()->json([
            'bookingId' => $booking->id,
            'bookingCode' => $booking->booking_code,
            'holdExpiresAt' => $booking->hold_expires_at?->toIso8601String(),
            'redirectUrl' => route('checkout.show', ['kode' => $booking->booking_code]),
        ], 201);
    }

    public function releaseHold(Booking $booking, HoldService $holdService)
    {
        if ($booking->user_id !== auth()->id()) {
            abort(403);
        }
        $holdService->releaseBooking($booking);
        return response()->json(['ok' => true]);
    }

    public function checkout(Request $request, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $code = $request->query('kode', session('active_booking_code'));
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->with(['showtime.film', 'showtime.studio', 'bookingSeats.seat'])
            ->first();

        if (!$booking) {
            return redirect()->route('orders.index')->with('error', 'Pesanan tidak ditemukan.');
        }

        if ($booking->status === 'CONFIRMED') {
            return redirect()->route('checkout.result', $booking->booking_code);
        }

        $counterEligible = $booking->showtime->starts_at->copy()->subMinutes(60)->isFuture();
        $vaPreview = '8808' . str_pad((string) $booking->id, 10, '0', STR_PAD_LEFT);

        return view('customer.checkout', compact('booking', 'counterEligible', 'vaPreview'));
    }

    public function processPayment(Request $request, PaymentService $paymentService)
    {
        $data = $request->validate([
            'booking_code' => ['required', 'string'],
            'method' => ['required', 'in:VA,CARD,QRIS,COUNTER'],
            'outcome' => ['nullable', 'in:SUCCESS,FAILED'],
            'card_number' => ['nullable', 'string'],
            'accept_terms' => ['accepted'],
            'accept_age' => ['accepted'],
        ], [
            'accept_terms.accepted' => 'Anda wajib menyetujui Syarat dan Ketentuan pembatalan dan refund.',
            'accept_age.accepted' => 'Anda wajib memahami rating usia film ini.',
        ]);

        $booking = Booking::where('booking_code', $data['booking_code'])
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $cardDigits = preg_replace('/\D/', '', (string) ($data['card_number'] ?? ''));
        $cardLast4 = $cardDigits ? substr($cardDigits, -4) : '4242';

        $res = $paymentService->processOnlineCheckout(
            $booking,
            $data['method'],
            $data['outcome'] ?? 'SUCCESS',
            $cardLast4
        );

        if (!$res['ok']) {
            if (($res['status'] ?? null) === 'FAILED') {
                return redirect()->route('checkout.result', ['code' => $booking->booking_code, 'state' => 'failed'])
                    ->with('error', $res['message']);
            }
            return back()->with('error', $res['message']);
        }

        return redirect()->route('checkout.result', $booking->booking_code);
    }

    public function result(Request $request, string $code, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->with(['showtime.film', 'showtime.studio', 'bookingSeats.seat', 'tickets.seat', 'latestPayment'])
            ->firstOrFail();

        $state = $request->query('state');
        if (!$state) {
            $state = match (true) {
                $booking->status === 'CONFIRMED' => 'success',
                $booking->status === 'EXPIRED' => 'expired',
                $booking->status === 'PENDING' && $booking->channel === 'COUNTER' => 'counter',
                default => 'failed',
            };
        }

        return view('customer.payment-result', compact('booking', 'state'));
    }

    public function orders(Request $request, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $tab = $request->query('tab', 'aktif');
        $query = Booking::where('user_id', auth()->id())
            ->with(['showtime.film', 'showtime.studio', 'bookingSeats.seat', 'tickets', 'refunds'])
            ->latest();

        if ($tab === 'riwayat') {
            $query->whereIn('status', ['USED', 'EXPIRED', 'CANCELLED', 'REFUNDED']);
        } else {
            $query->whereIn('status', ['PENDING', 'CONFIRMED', 'PARTIALLY_REFUNDED']);
        }

        $bookings = $query->paginate(10)->withQueryString();

        return view('customer.orders', compact('bookings', 'tab'));
    }

    public function orderDetail(string $code, QrCodeService $qrService, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->with(['showtime.film', 'showtime.studio', 'bookingSeats.seat', 'tickets.seat', 'latestPayment', 'refunds'])
            ->firstOrFail();

        $qrImages = [];
        foreach ($booking->tickets as $ticket) {
            $qrImages[$ticket->id] = $qrService->toDataUri($ticket->qrPayload(), 220);
        }

        return view('customer.order-detail', compact('booking', 'qrImages'));
    }

    public function cancelPending(string $code, HoldService $holdService)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->where('status', 'PENDING')
            ->firstOrFail();

        $holdService->releaseBooking($booking);

        return redirect()->route('orders.index')->with('toast', "Pesanan {$booking->booking_code} berhasil dibatalkan tanpa biaya.");
    }

    public function showCancel(Request $request, string $code, RefundService $refundService)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->with(['showtime.film', 'showtime.studio', 'tickets.seat', 'tickets.bookingSeat'])
            ->firstOrFail();

        $unusedTickets = $booking->tickets->where('status', 'UNUSED')->values();
        $selectedIds = $request->query('tickets', $unusedTickets->pluck('id')->all());
        $preview = $refundService->previewForBooking($booking, (array) $selectedIds);

        if ($request->boolean('preview')) {
            return response()->json($preview);
        }

        return view('customer.cancel-refund', compact('booking', 'unusedTickets', 'preview'));
    }

    public function processCancel(Request $request, string $code, RefundService $refundService)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $data = $request->validate([
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $refundService->submitCustomerRefund($booking, $data['ticket_ids'], $data['reason'], auth()->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = $booking->channel === 'ONLINE'
            ? 'Pembatalan berhasil diproses dan dana simulasi telah dikembalikan.'
            : 'Permintaan refund tunai diajukan. Bawa kode booking & identitas ke loket bioskop.';

        return redirect()->route('orders.show', $booking->booking_code)->with('toast', $msg);
    }
}
