<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Showtime;
use App\Models\StaffShift;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Models\TicketReprint;
use App\Services\Booking\HoldService;
use App\Services\Booking\PaymentService;
use App\Services\Booking\RefundService;
use App\Services\Booking\ReleaseExpiredHolds;
use App\Services\QrCodeService;
use Illuminate\Http\Request;

class CashierController extends Controller
{
    // PT-02 Beranda Petugas
    public function home(ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $todayStart = now('Asia/Jakarta')->startOfDay()->utc();
        $todayEnd = now('Asia/Jakarta')->endOfDay()->utc();

        $todayShowtimes = Showtime::with(['film', 'studio'])
            ->where('status', 'ACTIVE')
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get()
            ->map(function (Showtime $st) {
                $st->capacity = $st->activeCapacity();
                $st->sold = $st->tickets()->whereIn('status', ['UNUSED', 'USED'])->count();
                $st->checked_in = $st->tickets()->where('status', 'USED')->count();
                $st->door_open = $st->isValidationWindowOpen();
                return $st;
            });

        $pendingCounter = Booking::with(['showtime.film', 'showtime.studio', 'user'])
            ->where('channel', 'COUNTER')
            ->where('status', 'PENDING')
            ->orderBy('pay_deadline_at')
            ->limit(10)
            ->get();

        $pendingRefunds = Refund::with(['booking.showtime.film', 'ticket.seat'])
            ->where('refund_method', 'CASH')
            ->where('status', 'REQUESTED')
            ->latest()
            ->limit(10)
            ->get();

        $openShift = auth()->user()->openShift;

        return view('staff.home', compact('todayShowtimes', 'pendingCounter', 'pendingRefunds', 'openShift'));
    }

    // PT-03 Buka Shift
    public function showOpenShift()
    {
        $openShift = auth()->user()->openShift;
        $lastShift = auth()->user()->shifts()->latest('opened_at')->first();
        return view('staff.shift-open', compact('openShift', 'lastShift'));
    }

    public function openShift(Request $request)
    {
        $user = auth()->user();
        if ($user->openShift) {
            return redirect()->route('staff.shift.close')->with('error', 'Tutup shift sebelumnya terlebih dahulu sebelum membuka shift baru.');
        }

        $data = $request->validate(['opening_cash' => ['required', 'integer', 'min:0', 'max:50000000']]);

        $shift = StaffShift::create([
            'staff_id' => $user->id,
            'opening_cash' => $data['opening_cash'],
            'expected_cash' => $data['opening_cash'],
            'status' => 'OPEN',
            'opened_at' => now(),
        ]);

        AuditLog::record('SHIFT_OPENED', "Kasir {$user->name} membuka shift #{$shift->id} (modal awal Rp" . number_format($shift->opening_cash, 0, ',', '.') . ")", 'StaffShift', $shift->id);

        return redirect()->route('staff.home')->with('toast', "Shift #{$shift->id} dibuka.");
    }

    // PT-11 Rekap & Tutup Shift
    public function showCloseShift()
    {
        $shift = auth()->user()->openShift;
        if (!$shift) {
            $closedShift = auth()->user()->shifts()->whereIn('status', ['CLOSED', 'VERIFIED', 'FOLLOW_UP'])->latest('closed_at')->first();
            return view('staff.shift-close', ['shift' => null, 'closedShift' => $closedShift, 'cashIn' => 0, 'cashOut' => 0, 'txCount' => 0]);
        }

        $shift->recalculateExpectedCash();
        $cashIn = (int) $shift->payments()->where('status', 'PAID')->sum('amount');
        $cashOut = (int) $shift->refunds()->where('status', 'PROCESSED')->where('refund_method', 'CASH')->sum('refund_amount');
        $txCount = $shift->payments()->where('status', 'PAID')->count();

        return view('staff.shift-close', compact('shift', 'cashIn', 'cashOut', 'txCount'));
    }

    public function closeShift(Request $request)
    {
        $shift = auth()->user()->openShift;
        if (!$shift) {
            return redirect()->route('staff.shift.open')->with('error', 'Tidak ada shift terbuka.');
        }

        $shift->recalculateExpectedCash();

        $data = $request->validate([
            'closing_cash' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $variance = (int) $data['closing_cash'] - (int) $shift->expected_cash;

        // AC-11: non-zero variance MUST have a note
        if ($variance !== 0 && trim((string) ($data['note'] ?? '')) === '') {
            return back()->withInput()->withErrors(['note' => 'Selisih kas tidak nol (Rp' . number_format($variance, 0, ',', '.') . '). Catatan wajib diisi.']);
        }

        $shift->update([
            'closing_cash' => $data['closing_cash'],
            'variance' => $variance,
            'note' => $data['note'],
            'status' => 'CLOSED',
            'closed_at' => now(),
        ]);

        AuditLog::record('SHIFT_CLOSED', "Shift #{$shift->id} ditutup (selisih Rp" . number_format($variance, 0, ',', '.') . ")", 'StaffShift', $shift->id, null, [
            'expected_cash' => $shift->expected_cash,
            'closing_cash' => $shift->closing_cash,
            'variance' => $variance,
        ], $data['note']);

        return redirect()->route('staff.shift.close')->with('toast', "Shift #{$shift->id} berhasil ditutup dan menunggu verifikasi Admin.");
    }

    // PT-06 Bayar di Loket
    public function counterPay(Request $request, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $openShift = auth()->user()->openShift;
        $code = strtoupper(trim((string) $request->query('kode', '')));
        $booking = null;

        if ($code !== '') {
            $booking = Booking::where('booking_code', $code)
                ->with(['showtime.film', 'showtime.studio', 'bookingSeats.seat', 'user'])
                ->first();
        }

        return view('staff.counter-pay', compact('openShift', 'code', 'booking'));
    }

    public function confirmCounter(Request $request, string $code, PaymentService $paymentService)
    {
        $openShift = auth()->user()->openShift;
        if (!$openShift) {
            return redirect()->route('staff.shift.open')->with('error', 'Buka shift kasir terlebih dahulu sebelum menerima pembayaran tunai.');
        }

        $data = $request->validate(['cash_received' => ['required', 'integer', 'min:0']]);
        $booking = Booking::where('booking_code', strtoupper($code))->firstOrFail();

        try {
            $paymentService->confirmCashPayment($booking, (int) $data['cash_received'], auth()->user(), $openShift);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.tickets.print', $booking->booking_code)->with('toast', 'Pembayaran loket lunas. Tiket siap dicetak.');
    }

    // PT-07 Penjualan Langsung (Walk-in)
    public function walkin(Request $request, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $openShift = auth()->user()->openShift;
        if (!$openShift) {
            return redirect()->route('staff.shift.open')->with('error', 'Buka shift kasir terlebih dahulu sebelum menjual tiket walk-in (AC-06).');
        }

        $showtimes = Showtime::with(['film', 'studio'])
            ->where('status', 'ACTIVE')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->limit(24)
            ->get();

        $selectedShowtime = $request->query('showtime_id')
            ? Showtime::with(['film', 'studio'])->find($request->query('showtime_id'))
            : $showtimes->first();

        $serviceFee = SystemSetting::getBool('service_fee_walkin_enabled', true)
            ? SystemSetting::getInt('service_fee_per_seat', 3000)
            : 0;
        $maxSeats = SystemSetting::getInt('max_seats_per_booking', 10);

        return view('staff.walkin', compact('openShift', 'showtimes', 'selectedShowtime', 'serviceFee', 'maxSeats'));
    }

    public function walkinHold(Request $request, HoldService $holdService)
    {
        $data = $request->validate([
            'showtime_id' => ['required', 'exists:showtimes,id'],
            'seat_ids' => ['required', 'array', 'min:1'],
            'seat_ids.*' => ['integer'],
        ]);

        $res = $holdService->holdSeats((int) $data['showtime_id'], $data['seat_ids'], null, 'WALKIN', auth()->user());
        if (!$res['ok']) {
            return response()->json(['message' => $res['message'], 'conflictSeatIds' => $res['conflictSeatIds'] ?? []], !empty($res['conflictSeatIds']) ? 409 : 422);
        }

        $b = $res['booking'];
        return response()->json([
            'booking_code' => $b->booking_code,
            'ticket_subtotal' => $b->ticket_subtotal,
            'service_fee_total' => $b->service_fee_total,
            'total_amount' => $b->total_amount,
            'hold_expires_at' => $b->hold_expires_at?->toIso8601String(),
        ], 201);
    }

    public function walkinConfirm(Request $request, PaymentService $paymentService)
    {
        $openShift = auth()->user()->openShift;
        if (!$openShift) {
            return redirect()->route('staff.shift.open')->with('error', 'Buka shift kasir terlebih dahulu.');
        }

        $data = $request->validate([
            'booking_code' => ['required', 'string'],
            'walkin_name' => ['nullable', 'string', 'max:120'],
            'walkin_email' => ['nullable', 'email', 'max:150'],
            'terms_conveyed' => ['accepted'],
            'cash_received' => ['required', 'integer', 'min:0'],
        ], [
            'terms_conveyed.accepted' => 'Wajib mencentang bahwa S&K pembatalan dan refund telah disampaikan kepada pelanggan (PTG-20).',
        ]);

        $booking = Booking::where('booking_code', $data['booking_code'])->where('channel', 'WALKIN')->firstOrFail();

        try {
            $paymentService->confirmCashPayment(
                $booking,
                (int) $data['cash_received'],
                auth()->user(),
                $openShift,
                $data['walkin_name'] ?? null,
                $data['walkin_email'] ?? null
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.tickets.print', $booking->booking_code)->with('toast', 'Penjualan walk-in berhasil. Silakan cetak tiket.');
    }

    // PT-08 Cetak Tiket 80mm
    public function printTickets(string $code, QrCodeService $qrService)
    {
        $booking = Booking::where('booking_code', strtoupper($code))
            ->with(['showtime.film', 'showtime.studio', 'tickets.seat', 'latestPayment'])
            ->firstOrFail();

        $qrImages = [];
        foreach ($booking->tickets as $t) {
            $qrImages[$t->id] = $qrService->toDataUri($t->qrPayload(), 180);
        }

        return view('staff.tickets-print', compact('booking', 'qrImages'));
    }

    // PT-09 Refund Tunai
    public function refunds(Request $request)
    {
        $openShift = auth()->user()->openShift;
        $waiting = Refund::with(['booking.showtime.film', 'booking.user', 'ticket.seat'])
            ->where('refund_method', 'CASH')
            ->where('status', 'REQUESTED')
            ->latest()
            ->get();

        $doneToday = Refund::with(['booking.showtime.film', 'ticket.seat'])
            ->where('refund_method', 'CASH')
            ->where('status', 'PROCESSED')
            ->whereDate('processed_at', now()->toDateString())
            ->latest('processed_at')
            ->limit(20)
            ->get();

        $selectedRefund = $request->query('refund_id')
            ? $waiting->firstWhere('id', (int) $request->query('refund_id'))
            : $waiting->first();

        $lookupBooking = null;
        $lookupPreview = null;
        if ($code = strtoupper(trim((string) $request->query('kode', '')))) {
            $lookupBooking = Booking::where('booking_code', $code)
                ->with(['showtime.film', 'showtime.studio', 'tickets.seat', 'tickets.bookingSeat'])
                ->first();
            if ($lookupBooking && in_array($lookupBooking->channel, ['COUNTER', 'WALKIN'], true)) {
                $unusedIds = $lookupBooking->tickets->where('status', 'UNUSED')->pluck('id')->all();
                $lookupPreview = app(RefundService::class)->previewForBooking($lookupBooking, $unusedIds);
            }
        }

        return view('staff.refunds', compact('openShift', 'waiting', 'doneToday', 'selectedRefund', 'lookupBooking', 'lookupPreview'));
    }

    public function createWalkinRefund(Request $request, RefundService $refundService)
    {
        $data = $request->validate([
            'booking_code' => ['required', 'string'],
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $booking = Booking::where('booking_code', strtoupper($data['booking_code']))->firstOrFail();
        if (!in_array($booking->channel, ['COUNTER', 'WALKIN'], true)) {
            return back()->with('error', 'Pembatalan booking online dilakukan pelanggan sendiri (PTG-23).');
        }

        try {
            $refundService->submitCustomerRefund($booking, $data['ticket_ids'], $data['reason'], auth()->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.refunds.index')->with('toast', 'Permintaan refund tunai dibuat dan masuk ke antrean Menunggu.');
    }

    public function processRefund(Request $request, Refund $refund, RefundService $refundService)
    {
        $openShift = auth()->user()->openShift;
        if (!$openShift) {
            return redirect()->route('staff.shift.open')->with('error', 'Buka shift kasir terlebih dahulu sebelum menyerahkan refund tunai.');
        }

        $request->validate(['identity_verified' => ['accepted']], [
            'identity_verified.accepted' => 'Wajib mencentang verifikasi identitas pemesan sebelum menyerahkan tunai (PTG-25).',
        ]);

        try {
            $refundService->processCashRefund($refund, auth()->user(), $openShift, true);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.refunds.index')->with('toast', 'Refund tunai Rp' . number_format($refund->refund_amount, 0, ',', '.') . ' berhasil diserahkan.');
    }

    // PT-10 Bantuan Pelanggan & Cetak Ulang
    public function help(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('kode', '')));
        $booking = null;
        if ($code !== '') {
            $booking = Booking::where('booking_code', $code)
                ->with(['showtime.film', 'showtime.studio', 'tickets.seat', 'user'])
                ->first();
        }
        return view('staff.help', compact('code', 'booking'));
    }

    public function reprintTicket(Ticket $ticket)
    {
        if ($ticket->status !== 'UNUSED') {
            return back()->with('error', 'Cetak ulang hanya diizinkan untuk tiket berstatus Belum dipakai (PTG-28).');
        }

        TicketReprint::create([
            'ticket_id' => $ticket->id,
            'printed_by' => auth()->id(),
            'printed_at' => now(),
        ]);

        AuditLog::record('TICKET_REPRINTED', "Cetak ulang tiket {$ticket->ticket_code}", 'Ticket', $ticket->id);

        return redirect()->route('staff.tickets.print', $ticket->booking->booking_code)->with('toast', "Cetak ulang tiket {$ticket->ticket_code} dicatat.");
    }

    // PT-12 Riwayat Transaksi Kasir
    public function history()
    {
        $user = auth()->user();
        $openShift = $user->openShift;

        $payments = Payment::with(['booking.showtime.film'])
            ->where('confirmed_by', $user->id)
            ->whereDate('paid_at', now()->toDateString())
            ->latest('paid_at')
            ->get();

        $refunds = Refund::with(['booking.showtime.film'])
            ->where('processed_by', $user->id)
            ->whereDate('processed_at', now()->toDateString())
            ->latest('processed_at')
            ->get();

        return view('staff.history', compact('openShift', 'payments', 'refunds'));
    }
}
