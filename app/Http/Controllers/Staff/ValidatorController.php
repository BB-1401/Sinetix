<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Showtime;
use App\Models\StaffIncidentReport;
use App\Models\Studio;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Models\TicketValidation;
use Illuminate\Http\Request;

class ValidatorController extends Controller
{
    public function selectPost()
    {
        $studios = Studio::where('is_active', true)->orderBy('name')->get();
        $todayStart = now('Asia/Jakarta')->startOfDay()->utc();
        $todayEnd = now('Asia/Jakarta')->endOfDay()->utc();

        $showtimesByStudio = Showtime::with('film')
            ->where('status', 'ACTIVE')
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get()
            ->groupBy('studio_id');

        $currentStudioId = session('staff_post_studio_id');

        return view('staff.post-select', compact('studios', 'showtimesByStudio', 'currentStudioId'));
    }

    public function setPost(Request $request)
    {
        $data = $request->validate([
            'studio_id' => ['required', 'exists:studios,id'],
            'showtime_id' => ['nullable', 'exists:showtimes,id'],
        ]);

        session([
            'staff_post_studio_id' => (int) $data['studio_id'],
            'staff_post_showtime_id' => $data['showtime_id'] ? (int) $data['showtime_id'] : null,
        ]);

        return redirect()->route('staff.validate.index')->with('toast', 'Pos pintu berhasil ditetapkan.');
    }

    public function validatePage()
    {
        $studioId = session('staff_post_studio_id');
        if (!$studioId) {
            return redirect()->route('staff.post.select')->with('status', 'Pilih Pos Pintu studio terlebih dahulu.');
        }

        $studio = Studio::findOrFail($studioId);
        $showtimeId = session('staff_post_showtime_id');
        $activeShowtime = $showtimeId
            ? Showtime::with('film')->find($showtimeId)
            : Showtime::with('film')
                ->where('studio_id', $studio->id)
                ->where('status', 'ACTIVE')
                ->where('ends_at', '>', now())
                ->orderBy('starts_at')
                ->first();

        $soldCount = $activeShowtime ? $activeShowtime->tickets()->whereIn('status', ['UNUSED', 'USED'])->count() : 0;
        $usedCount = $activeShowtime ? $activeShowtime->tickets()->where('status', 'USED')->count() : 0;

        $recentScans = TicketValidation::with(['ticket.seat'])
            ->where('staff_id', auth()->id())
            ->latest('validated_at')
            ->limit(50)
            ->get();

        return view('staff.validate', compact('studio', 'activeShowtime', 'soldCount', 'usedCount', 'recentScans'));
    }

    /**
     * Validate ticket QR/code at studio door (PTG-08, PTG-09, PTG-10).
     */
    public function validateTicket(Request $request)
    {
        $request->validate(['ticketCode' => ['required', 'string', 'max:100']]);
        $rawInput = trim($request->input('ticketCode'));
        $staff = $request->user();
        $postStudioId = (int) session('staff_post_studio_id');

        // Support lookup by booking code (returns list of tickets)
        if (str_starts_with(strtoupper($rawInput), 'SNX-')) {
            $booking = Booking::where('booking_code', strtoupper($rawInput))
                ->with(['tickets.seat', 'showtime.film', 'showtime.studio'])
                ->first();
            if (!$booking) {
                return response()->json(['result' => 'REJECTED', 'reason' => 'Kode booking tidak ditemukan.']);
            }
            return response()->json([
                'result' => 'BOOKING_LIST',
                'booking_code' => $booking->booking_code,
                'film' => $booking->showtime->film->title,
                'studio' => $booking->showtime->studio->name,
                'tickets' => $booking->tickets->map(fn ($t) => [
                    'ticket_code' => $t->ticket_code,
                    'seat' => $t->seat->label,
                    'status' => $t->status,
                ]),
            ]);
        }

        // Parse payload "TKT-XXXXXXXX.sig16" or plain "TKT-XXXXXXXX"
        $parts = explode('.', $rawInput);
        $ticketCode = strtoupper($parts[0]);
        $sigPrefix = $parts[1] ?? null;

        $ticket = Ticket::where('ticket_code', $ticketCode)
            ->with(['booking.user', 'showtime.film', 'showtime.studio', 'seat', 'validator'])
            ->first();

        // Deduplicate repeated scans within 3 seconds (PTG-10)
        $recentDup = TicketValidation::where('staff_id', $staff->id)
            ->where('ticket_code_input', $rawInput)
            ->where('validated_at', '>=', now()->subSeconds(3))
            ->first();
        if ($recentDup) {
            return response()->json([
                'result' => $recentDup->result,
                'deduplicated' => true,
                'reason' => $recentDup->reason,
                'seat' => $ticket?->seat?->label,
                'studio' => $ticket?->showtime?->studio?->name,
                'film' => $ticket?->showtime?->film?->title,
            ]);
        }

        // 1. Existence & HMAC signature check
        if (!$ticket || ($sigPrefix !== null && !hash_equals(substr($ticket->qr_signature, 0, strlen($sigPrefix)), $sigPrefix)) || !$ticket->verifySignature()) {
            return $this->logAndRespond($staff->id, $postStudioId, null, $rawInput, null, 'REJECTED', 'QR atau kode tiket tidak valid.');
        }

        $booking = $ticket->booking;
        $showtime = $ticket->showtime;

        // 2. Showtime cancelled
        if ($showtime->status === 'CANCELLED') {
            return $this->logAndRespond($staff->id, $postStudioId, $ticket, $rawInput, $showtime->id, 'REJECTED', 'Jadwal tayang ini telah dibatalkan oleh bioskop.');
        }

        // 3. Booking payment status
        if (!in_array($booking->status, ['CONFIRMED', 'PARTIALLY_REFUNDED', 'USED'], true)) {
            return $this->logAndRespond($staff->id, $postStudioId, $ticket, $rawInput, $showtime->id, 'REJECTED', 'Booking belum lunas atau telah kedaluwarsa.');
        }

        // 4. Ticket status (CANCELLED / USED)
        if ($ticket->status === 'CANCELLED') {
            return $this->logAndRespond($staff->id, $postStudioId, $ticket, $rawInput, $showtime->id, 'REJECTED', 'Tiket sudah dibatalkan / direfund.');
        }
        if ($ticket->status === 'USED') {
            $usedTime = $ticket->used_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-';
            $byName = $ticket->validator?->name ?? 'petugas';
            return $this->logAndRespond($staff->id, $postStudioId, $ticket, $rawInput, $showtime->id, 'REJECTED', "Tiket sudah dipakai pukul {$usedTime} oleh {$byName}.");
        }

        // 5. Studio match against post (AC-08)
        if ($postStudioId && $showtime->studio_id !== $postStudioId) {
            $correctTime = $showtime->starts_at->timezone('Asia/Jakarta')->format('H:i');
            return $this->logAndRespond($staff->id, $postStudioId, $ticket, $rawInput, $showtime->id, 'REJECTED', "Salah studio. Tiket ini untuk {$showtime->studio->name} pukul {$correctTime}. Arahkan ke {$showtime->studio->name}.");
        }

        // 6. Entry window check (-30m / +15m per PTG-08)
        $openBefore = SystemSetting::getInt('validation_open_minutes', 30);
        $graceAfter = SystemSetting::getInt('validation_grace_minutes', 15);
        $openAt = $showtime->starts_at->copy()->subMinutes($openBefore);
        $closeAt = $showtime->starts_at->copy()->addMinutes($graceAfter);

        if (!now()->between($openAt, $closeAt)) {
            return $this->logAndRespond(
                $staff->id,
                $postStudioId,
                $ticket,
                $rawInput,
                $showtime->id,
                'REJECTED',
                "Di luar jam masuk. Dibuka {$openAt->timezone('Asia/Jakarta')->format('H:i')}, ditutup {$closeAt->timezone('Asia/Jakarta')->format('H:i')} WIB."
            );
        }

        // Mark ticket USED
        $ticket->update(['status' => 'USED', 'used_at' => now(), 'validated_by' => $staff->id]);

        return $this->logAndRespond($staff->id, $postStudioId, $ticket, $rawInput, $showtime->id, 'VALID', null);
    }

    public function reportIncident(Request $request)
    {
        $data = $request->validate([
            'booking_code' => ['nullable', 'string', 'max:32'],
            'ticket_code' => ['nullable', 'string', 'max:40'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        StaffIncidentReport::create([
            'staff_id' => auth()->id(),
            'studio_id' => session('staff_post_studio_id'),
            'booking_code' => $data['booking_code'] ?? null,
            'ticket_code' => $data['ticket_code'] ?? null,
            'note' => $data['note'],
            'status' => 'OPEN',
            'created_at' => now(),
        ]);

        return back()->with('toast', 'Laporan masalah telah dikirim ke Admin.');
    }

    private function logAndRespond(int $staffId, int $studioId, ?Ticket $ticket, string $rawInput, ?int $showtimeId, string $result, ?string $reason)
    {
        TicketValidation::create([
            'ticket_id' => $ticket?->id,
            'ticket_code_input' => $rawInput,
            'showtime_id' => $showtimeId,
            'studio_id' => $studioId ?: null,
            'staff_id' => $staffId,
            'result' => $result,
            'reason' => $reason,
            'validated_at' => now(),
        ]);

        return response()->json([
            'result' => $result,
            'reason' => $reason,
            'seat' => $ticket?->seat?->label,
            'studio' => $ticket?->showtime?->studio?->name,
            'film' => $ticket?->showtime?->film?->title,
            'time' => $ticket?->showtime?->starts_at?->timezone('Asia/Jakarta')->format('H:i'),
            'customer' => $ticket?->booking?->customerDisplayName(true),
            'ticket_code' => $ticket?->ticket_code,
        ]);
    }
}
