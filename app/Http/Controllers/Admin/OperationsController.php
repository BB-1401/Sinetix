<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Refund;
use App\Models\StaffProfile;
use App\Models\StaffShift;
use App\Models\Ticket;
use App\Models\TicketValidation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OperationsController extends Controller
{
    // AD-12 Daftar Transaksi
    public function transactions(Request $request)
    {
        $query = Booking::with(['showtime.film', 'showtime.studio', 'user', 'bookingSeats.seat', 'latestPayment'])->latest();

        if ($q = trim((string) $request->query('q'))) {
            $query->where('booking_code', 'like', "%{$q}%");
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($channel = $request->query('channel')) {
            $query->where('channel', $channel);
        }

        $bookings = $query->paginate(20)->withQueryString();
        return view('admin.operations.transactions', compact('bookings'));
    }

    // AD-13 Detail Transaksi & Override
    public function transactionDetail(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->with(['showtime.film', 'showtime.studio', 'user', 'bookingSeats.seat', 'tickets.seat', 'tickets.validator', 'payments.confirmer', 'refunds.processor'])
            ->firstOrFail();

        $audits = AuditLog::with('actor')
            ->where('entity_id', $booking->booking_code)
            ->orderByDesc('created_at')
            ->get();

        return view('admin.operations.transaction-detail', compact('booking', 'audits'));
    }

    public function overrideTransaction(Request $request, string $code)
    {
        $data = $request->validate([
            'override_action' => ['required', 'in:cancel_pending_counter,manual_validate,revert_ticket_used'],
            'ticket_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($data['password'], auth()->user()->password)) {
            return back()->with('error', 'Kata sandi konfirmasi tidak sesuai.');
        }

        $booking = Booking::where('booking_code', $code)->with(['showtime', 'tickets'])->firstOrFail();

        if ($data['override_action'] === 'cancel_pending_counter') {
            if ($booking->status !== 'PENDING' || $booking->channel !== 'COUNTER') {
                return back()->with('error', 'Override ini hanya berlaku untuk booking Loket berstatus Menunggu pembayaran.');
            }
            $booking->update(['status' => 'CANCELLED']);
            BookingSeat::where('booking_id', $booking->id)->update(['seat_status' => 'RELEASED']);
            AuditLog::record('ADMIN_OVERRIDE_CANCEL_COUNTER', "Override batalkan booking loket {$booking->booking_code}", 'Booking', $booking->booking_code, ['status' => 'PENDING'], ['status' => 'CANCELLED'], $data['reason']);
            return back()->with('toast', 'Booking loket berhasil dibatalkan melalui override.');
        }

        $ticket = $booking->tickets->firstWhere('id', (int) $data['ticket_id']);
        if (!$ticket) {
            return back()->with('error', 'Pilih tiket terlebih dahulu.');
        }

        if ($data['override_action'] === 'manual_validate') {
            if ($ticket->status !== 'UNUSED') {
                return back()->with('error', 'Hanya tiket berstatus Belum dipakai yang dapat divalidasi manual.');
            }
            $ticket->update(['status' => 'USED', 'used_at' => now(), 'validated_by' => auth()->id()]);
            TicketValidation::create([
                'ticket_id' => $ticket->id,
                'ticket_code_input' => $ticket->ticket_code,
                'showtime_id' => $booking->showtime_id,
                'studio_id' => $booking->showtime->studio_id,
                'staff_id' => auth()->id(),
                'result' => 'VALID',
                'reason' => 'Override Admin: ' . $data['reason'],
                'validated_at' => now(),
            ]);
            AuditLog::record('ADMIN_OVERRIDE_VALIDATE', "Override validasi manual tiket {$ticket->ticket_code}", 'Booking', $booking->booking_code, ['status' => 'UNUSED'], ['status' => 'USED'], $data['reason']);
            return back()->with('toast', "Tiket {$ticket->ticket_code} divalidasi manual.");
        }

        if ($data['override_action'] === 'revert_ticket_used') {
            if ($ticket->status !== 'USED' || $booking->showtime->status === 'FINISHED') {
                return back()->with('error', 'Pengembalian status tiket hanya berlaku untuk tiket USED sebelum jadwal selesai.');
            }
            $ticket->update(['status' => 'UNUSED', 'used_at' => null, 'validated_by' => null]);
            AuditLog::record('ADMIN_OVERRIDE_REVERT_TICKET', "Override kembalikan tiket {$ticket->ticket_code} ke UNUSED", 'Booking', $booking->booking_code, ['status' => 'USED'], ['status' => 'UNUSED'], $data['reason']);
            return back()->with('toast', "Status tiket {$ticket->ticket_code} dikembalikan ke Belum dipakai.");
        }

        return back();
    }

    // AD-14 Pelanggan
    public function customers(Request $request)
    {
        $query = User::where('role', 'CUSTOMER')->withCount('bookings')->latest();
        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
        }
        $customers = $query->paginate(20)->withQueryString();
        $revealedIds = session('revealed_customer_ids', []);

        return view('admin.operations.customers', compact('customers', 'revealedIds'));
    }

    public function revealCustomer(User $user)
    {
        AuditLog::record('CUSTOMER_PII_REVEALED', "Membuka data pribadi pelanggan #{$user->id} ({$user->maskedEmail()})", 'User', $user->id);
        $ids = session('revealed_customer_ids', []);
        $ids[] = $user->id;
        session(['revealed_customer_ids' => array_unique($ids)]);
        return back()->with('toast', 'Data pribadi ditampilkan dan tercatat di audit log.');
    }

    public function toggleCustomer(Request $request, User $user)
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $old = $user->status;
        $new = $user->status === 'INACTIVE' ? 'ACTIVE' : 'INACTIVE';
        $user->update(['status' => $new]);

        if ($new === 'INACTIVE') {
            Booking::where('user_id', $user->id)->where('status', 'PENDING')->each(function (Booking $b) {
                $b->update(['status' => 'CANCELLED']);
                BookingSeat::where('booking_id', $b->id)->update(['seat_status' => 'RELEASED']);
            });
        }

        AuditLog::record('CUSTOMER_STATUS_CHANGED', "Mengubah status pelanggan #{$user->id}: {$old} -> {$new}", 'User', $user->id, ['status' => $old], ['status' => $new], $request->input('reason'));
        return back()->with('toast', "Status akun pelanggan diperbarui menjadi {$new}.");
    }

    // AD-15 Akun Staf
    public function staff()
    {
        $staffMembers = User::whereIn('role', ['STAFF', 'ADMIN'])->with('staffProfile')->orderBy('role')->orderBy('name')->get();
        return view('admin.operations.staff', compact('staffMembers'));
    }

    public function storeStaff(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'STAFF',
            'status' => 'ACTIVE',
            'email_verified_at' => now(),
        ]);

        StaffProfile::create([
            'user_id' => $user->id,
            'can_validate' => $request->boolean('can_validate'),
            'can_cashier' => $request->boolean('can_cashier'),
            'must_change_password' => true,
            'activation_token' => Str::random(32),
        ]);

        AuditLog::record('STAFF_CREATED', "Membuat akun staf {$user->email}", 'User', $user->id, null, [
            'can_validate' => $request->boolean('can_validate'),
            'can_cashier' => $request->boolean('can_cashier'),
        ]);

        return back()->with('toast', "Akun staf {$user->name} berhasil dibuat.");
    }

    public function updateStaff(Request $request, User $user)
    {
        if ($user->role !== 'STAFF') {
            return back()->with('error', 'Izin fungsi hanya berlaku untuk akun Petugas.');
        }

        $profile = $user->staffProfile;
        $old = ['can_validate' => $profile?->can_validate, 'can_cashier' => $profile?->can_cashier];
        $new = ['can_validate' => $request->boolean('can_validate'), 'can_cashier' => $request->boolean('can_cashier')];

        StaffProfile::updateOrCreate(['user_id' => $user->id], $new);
        AuditLog::record('STAFF_PERMISSIONS_UPDATED', "Mengubah izin fungsi staf {$user->email}", 'User', $user->id, $old, $new);

        return back()->with('toast', "Izin fungsi {$user->name} diperbarui.");
    }

    public function toggleStaff(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Admin tidak dapat menonaktifkan akunnya sendiri (ADM-30).');
        }
        if ($user->role === 'ADMIN' && $user->status === 'ACTIVE' && User::where('role', 'ADMIN')->where('status', 'ACTIVE')->count() <= 1) {
            return back()->with('error', 'Minimal satu Admin aktif harus tetap ada di sistem.');
        }

        $old = $user->status;
        $new = $user->status === 'INACTIVE' ? 'ACTIVE' : 'INACTIVE';
        $user->update(['status' => $new]);

        AuditLog::record('STAFF_STATUS_CHANGED', "Mengubah status akun {$user->email}: {$old} -> {$new}", 'User', $user->id, ['status' => $old], ['status' => $new]);
        return back()->with('toast', "Status akun {$user->name} diubah menjadi {$new}.");
    }

    // AD-16 Laporan & Ekspor CSV (Proteksi Formula Injection per ADM-32)
    public function reports(Request $request)
    {
        $type = $request->query('jenis', 'penjualan');
        $from = $request->query('dari', now('Asia/Jakarta')->subDays(7)->toDateString());
        $to = $request->query('sampai', now('Asia/Jakarta')->toDateString());

        $startUtc = \Carbon\Carbon::parse($from, 'Asia/Jakarta')->startOfDay()->utc();
        $endUtc = \Carbon\Carbon::parse($to, 'Asia/Jakarta')->endOfDay()->utc();

        $bookings = Booking::with(['showtime.film', 'showtime.studio'])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->get();

        $paid = $bookings->whereIn('status', ['CONFIRMED', 'PARTIALLY_REFUNDED', 'USED']);
        $refunds = Refund::with('booking')->whereBetween('created_at', [$startUtc, $endUtc])->get();
        $shifts = StaffShift::with('staff')->whereBetween('opened_at', [$startUtc, $endUtc])->get();
        $validations = TicketValidation::whereBetween('validated_at', [$startUtc, $endUtc])->get();

        $summary = [
            'gross_ticket' => $paid->sum('ticket_subtotal'),
            'service_fee' => $paid->sum('service_fee_total'),
            'total_refund' => $refunds->where('status', 'PROCESSED')->sum('refund_amount'),
            'booking_count' => $paid->count(),
            'by_channel' => [
                'ONLINE' => $paid->where('channel', 'ONLINE')->sum('total_amount'),
                'COUNTER' => $paid->where('channel', 'COUNTER')->sum('total_amount'),
                'WALKIN' => $paid->where('channel', 'WALKIN')->sum('total_amount'),
            ],
            'valid_count' => $validations->where('result', 'VALID')->count(),
            'rejected_count' => $validations->where('result', 'REJECTED')->count(),
        ];

        return view('admin.operations.reports', compact('type', 'from', 'to', 'summary', 'paid', 'refunds', 'shifts', 'validations'));
    }

    public function exportReport(Request $request)
    {
        $from = $request->query('dari', now('Asia/Jakarta')->subDays(7)->toDateString());
        $to = $request->query('sampai', now('Asia/Jakarta')->toDateString());
        $startUtc = \Carbon\Carbon::parse($from, 'Asia/Jakarta')->startOfDay()->utc();
        $endUtc = \Carbon\Carbon::parse($to, 'Asia/Jakarta')->endOfDay()->utc();

        $rows = Booking::with(['showtime.film', 'showtime.studio'])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderBy('created_at')
            ->get();

        AuditLog::record('REPORT_EXPORTED', "Ekspor CSV laporan periode {$from} s/d {$to} (" . $rows->count() . " baris)", 'Report', 'csv');

        $sanitize = function (?string $v): string {
            $val = (string) $v;
            if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $val;
            }
            return $val;
        };

        $filename = "sinetix-laporan-{$from}-{$to}.csv";

        return response()->streamDownload(function () use ($rows, $sanitize) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode Booking', 'Waktu WIB', 'Film', 'Studio', 'Kanal', 'Status', 'Subtotal Tiket', 'Biaya Layanan', 'Total']);
            foreach ($rows as $b) {
                fputcsv($out, [
                    $sanitize($b->booking_code),
                    $b->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                    $sanitize($b->showtime?->film?->title),
                    $sanitize($b->showtime?->studio?->name),
                    $sanitize($b->channel),
                    $sanitize($b->status),
                    $b->ticket_subtotal,
                    $b->service_fee_total,
                    $b->total_amount,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // AD-17 Verifikasi Shift Kasir
    public function shifts()
    {
        $shifts = StaffShift::with(['staff', 'verifier'])->latest('opened_at')->paginate(20);
        return view('admin.operations.shifts', compact('shifts'));
    }

    public function verifyShift(Request $request, StaffShift $shift)
    {
        $data = $request->validate([
            'status' => ['required', 'in:VERIFIED,FOLLOW_UP'],
            'verify_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($shift->status !== 'CLOSED' && $shift->status !== 'FOLLOW_UP') {
            return back()->with('error', 'Hanya shift yang sudah ditutup yang dapat diverifikasi.');
        }

        $old = ['status' => $shift->status];
        $shift->update([
            'status' => $data['status'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verify_note' => $data['verify_note'],
        ]);

        AuditLog::record('SHIFT_VERIFIED', "Verifikasi shift #{$shift->id} menjadi {$data['status']}", 'StaffShift', $shift->id, $old, ['status' => $data['status']], $data['verify_note']);

        return back()->with('toast', "Shift #{$shift->id} ditandai sebagai {$data['status']}.");
    }

    // AD-18 Audit Log (Baca-saja)
    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('actor')->latest('created_at');
        if ($action = $request->query('action')) {
            $query->where('action', 'like', "%{$action}%");
        }
        if ($entity = $request->query('entity')) {
            $query->where('entity_type', $entity);
        }
        $logs = $query->paginate(30)->withQueryString();
        return view('admin.operations.audit', compact('logs'));
    }
}
