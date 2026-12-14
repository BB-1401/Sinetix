<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\PricingRule;
use App\Models\Showtime;
use App\Models\ShowtimeCancellation;
use App\Models\SystemSetting;
use App\Services\Booking\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ConfigController extends Controller
{
    // AD-09 Tarif dan Kalender Libur
    public function pricing()
    {
        $rules = PricingRule::all()->groupBy('studio_type')->map(fn ($g) => $g->keyBy('day_category'));
        $holidays = Holiday::orderBy('date')->get();

        return view('admin.config.pricing', compact('rules', 'holidays'));
    }

    public function updatePricing(Request $request)
    {
        $request->validate([
            'prices' => ['required', 'array'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($request->input('password'), auth()->user()->password)) {
            return back()->with('error', 'Kata sandi konfirmasi tidak sesuai.');
        }

        $old = PricingRule::all()->mapWithKeys(fn ($r) => ["{$r->studio_type}_{$r->day_category}" => $r->price])->all();
        $new = [];

        foreach ($request->input('prices', []) as $type => $cats) {
            foreach ($cats as $dayCat => $val) {
                $price = max(10000, (int) $val);
                PricingRule::updateOrCreate(
                    ['studio_type' => $type, 'day_category' => $dayCat],
                    ['price' => $price]
                );
                $new["{$type}_{$dayCat}"] = $price;
            }
        }

        AuditLog::record('PRICING_UPDATED', 'Memperbarui matriks tarif tiket', 'PricingRule', 'matrix', $old, $new, $request->input('reason'));

        return back()->with('toast', 'Matriks tarif berhasil disimpan (berlaku untuk jadwal baru).');
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        $holiday = Holiday::create($data);
        AuditLog::record('HOLIDAY_CREATED', "Menambah hari libur {$holiday->name} ({$holiday->date->format('Y-m-d')})", 'Holiday', $holiday->id);
        return back()->with('toast', 'Hari libur ditambahkan.');
    }

    public function destroyHoliday(Holiday $holiday)
    {
        $name = $holiday->name;
        $holiday->delete();
        AuditLog::record('HOLIDAY_DELETED', "Menghapus hari libur {$name}", 'Holiday', $holiday->id);
        return back()->with('toast', 'Hari libur dihapus.');
    }

    // AD-10 Parameter Sistem
    public function settings()
    {
        $settings = SystemSetting::all()->keyBy('key');
        return view('admin.config.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'service_fee_per_seat' => ['required', 'integer', 'min:0', 'max:50000'],
            'service_fee_walkin_enabled' => ['nullable', 'boolean'],
            'refund_tier_gt_24h' => ['required', 'integer', 'min:0', 'max:100'],
            'refund_tier_3_24h' => ['required', 'integer', 'min:0', 'max:100'],
            'refund_tier_lt_3h' => ['required', 'integer', 'min:0', 'max:100'],
            'seat_hold_minutes' => ['required', 'integer', 'min:3', 'max:30'],
            'max_seats_per_booking' => ['required', 'integer', 'min:1', 'max:20'],
            'counter_deadline_minutes' => ['required', 'integer', 'min:15', 'max:180'],
            'counter_hold_max_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'validation_open_minutes' => ['required', 'integer', 'min:10', 'max:120'],
            'validation_grace_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'cash_refund_claim_days' => ['required', 'integer', 'min:1', 'max:90'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($data['password'], auth()->user()->password)) {
            return back()->withInput()->with('error', 'Kata sandi konfirmasi tidak sesuai.');
        }

        // Non-increasing tier validation (ADM-17)
        if (!($data['refund_tier_gt_24h'] >= $data['refund_tier_3_24h'] && $data['refund_tier_3_24h'] >= $data['refund_tier_lt_3h'])) {
            return back()->withInput()->with('error', 'Jenjang refund tidak boleh menaik (> 24 jam ≥ 3–24 jam ≥ < 3 jam).');
        }

        $old = SystemSetting::pluck('value', 'key')->all();
        $keys = [
            'service_fee_per_seat', 'refund_tier_gt_24h', 'refund_tier_3_24h', 'refund_tier_lt_3h',
            'seat_hold_minutes', 'max_seats_per_booking', 'counter_deadline_minutes', 'counter_hold_max_minutes',
            'validation_open_minutes', 'validation_grace_minutes', 'cash_refund_claim_days',
        ];

        $new = [];
        foreach ($keys as $k) {
            SystemSetting::where('key', $k)->update([
                'value' => (string) $data[$k],
                'updated_by' => auth()->id(),
                'updated_at' => now(),
            ]);
            $new[$k] = (string) $data[$k];
        }
        $walkinFlag = $request->boolean('service_fee_walkin_enabled') ? '1' : '0';
        SystemSetting::where('key', 'service_fee_walkin_enabled')->update([
            'value' => $walkinFlag,
            'updated_by' => auth()->id(),
            'updated_at' => now(),
        ]);
        $new['service_fee_walkin_enabled'] = $walkinFlag;

        AuditLog::record('SYSTEM_SETTINGS_UPDATED', 'Memperbarui parameter sistem', 'SystemSetting', 'all', $old, $new, $data['reason']);

        return back()->with('toast', 'Parameter sistem disimpan. Perubahan hanya berlaku untuk transaksi baru.');
    }

    // AD-10A Halaman Biaya Layanan
    public function serviceFee()
    {
        $feePerSeat = SystemSetting::getInt('service_fee_per_seat', 3000);
        $walkinEnabled = SystemSetting::getBool('service_fee_walkin_enabled', true);

        $totalServiceFeeRevenue = (int) Booking::whereIn('status', ['CONFIRMED', 'PARTIALLY_REFUNDED', 'USED'])->sum('service_fee_total');
        $history = AuditLog::with('actor')
            ->whereIn('action', ['SERVICE_FEE_UPDATED', 'SYSTEM_SETTINGS_UPDATED'])
            ->latest('created_at')
            ->limit(15)
            ->get();

        return view('admin.config.service-fee', compact('feePerSeat', 'walkinEnabled', 'totalServiceFeeRevenue', 'history'));
    }

    public function updateServiceFee(Request $request)
    {
        $data = $request->validate([
            'service_fee_per_seat' => ['required', 'integer', 'min:0', 'max:50000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($data['password'], auth()->user()->password)) {
            return back()->with('error', 'Kata sandi konfirmasi tidak sesuai.');
        }

        $old = [
            'service_fee_per_seat' => SystemSetting::getValue('service_fee_per_seat', '3000'),
            'service_fee_walkin_enabled' => SystemSetting::getValue('service_fee_walkin_enabled', '1'),
        ];

        $walkinFlag = $request->boolean('service_fee_walkin_enabled') ? '1' : '0';
        SystemSetting::where('key', 'service_fee_per_seat')->update(['value' => (string) $data['service_fee_per_seat'], 'updated_by' => auth()->id(), 'updated_at' => now()]);
        SystemSetting::where('key', 'service_fee_walkin_enabled')->update(['value' => $walkinFlag, 'updated_by' => auth()->id(), 'updated_at' => now()]);

        AuditLog::record(
            'SERVICE_FEE_UPDATED',
            "Mengubah biaya layanan: Rp{$old['service_fee_per_seat']} -> Rp{$data['service_fee_per_seat']}",
            'SystemSetting',
            'service_fee_per_seat',
            $old,
            ['service_fee_per_seat' => (string) $data['service_fee_per_seat'], 'service_fee_walkin_enabled' => $walkinFlag],
            $data['reason']
        );

        return back()->with('toast', 'Tarif biaya layanan diperbarui (hanya berlaku untuk transaksi baru).');
    }

    // AD-11 Pembatalan Jadwal oleh Bioskop
    public function cancellations(Request $request)
    {
        $activeShowtimes = Showtime::with(['film', 'studio'])
            ->where('status', 'ACTIVE')
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $selectedShowtime = null;
        $impact = null;

        if ($id = $request->query('showtime_id')) {
            $selectedShowtime = Showtime::with(['film', 'studio', 'bookings.tickets', 'bookings.user'])->find($id);
            if ($selectedShowtime) {
                $bookings = $selectedShowtime->bookings->whereIn('status', ['PENDING', 'CONFIRMED', 'PARTIALLY_REFUNDED', 'USED']);
                $online = $bookings->where('channel', 'ONLINE');
                $counterWalkin = $bookings->whereIn('channel', ['COUNTER', 'WALKIN']);
                $impact = [
                    'total_bookings' => $bookings->count(),
                    'total_seats' => $bookings->sum(fn ($b) => $b->tickets->where('status', '!=', 'CANCELLED')->count()),
                    'used_tickets' => $bookings->sum(fn ($b) => $b->tickets->where('status', 'USED')->count()),
                    'online_count' => $online->count(),
                    'counter_count' => $counterWalkin->count(),
                    'estimated_refund' => $bookings->where('status', '!=', 'PENDING')->sum('total_amount'),
                    'bookings' => $bookings,
                ];
            }
        }

        $history = ShowtimeCancellation::with(['showtime.film', 'showtime.studio', 'actor'])
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.config.cancellations', compact('activeShowtimes', 'selectedShowtime', 'impact', 'history'));
    }

    public function executeCancellation(Request $request, Showtime $showtime, RefundService $refundService)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'confirm_irreversible' => ['accepted'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($data['password'], auth()->user()->password)) {
            return back()->with('error', 'Kata sandi konfirmasi tidak sesuai.');
        }

        try {
            $job = $refundService->cancelShowtimeByCinema($showtime, $data['reason'], $data['note'] ?? null, auth()->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.cancellations.index')
            ->with('toast', "Jadwal dibatalkan (Batch {$job->batch_id}). {$job->affected_bookings} booking diproses, total refund Rp" . number_format($job->total_refund, 0, ',', '.') . ".");
    }
}
