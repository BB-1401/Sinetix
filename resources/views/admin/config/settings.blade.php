<x-layouts.admin title="Parameter Sistem">
    <div class="rounded-xl bg-primary-container/15 border border-primary/40 px-4 py-3 text-xs text-primary">
        <strong>Catatan Kebijakan (BR-17):</strong> Perubahan parameter hanya berlaku untuk transaksi baru. Pesanan lama tetap menggunakan snapshot kebijakan saat konfirmasi.
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST" class="max-w-3xl rounded-xl bg-surface-container border border-white/10 p-6 space-y-6">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Biaya Layanan per Kursi (Rp)</label>
                <input name="service_fee_per_seat" type="number" min="0" value="{{ old('service_fee_per_seat', $settings['service_fee_per_seat']->value ?? 3000) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm tabular-nums">
            </div>
            <div class="flex items-end pb-2">
                <label class="flex items-center gap-2 text-xs text-on-surface cursor-pointer">
                    <input type="checkbox" name="service_fee_walkin_enabled" value="1" @checked(($settings['service_fee_walkin_enabled']->value ?? '1') === '1') class="rounded border-outline-variant bg-surface-container-lowest">
                    <span>Kenakan biaya layanan untuk penjualan langsung (Walk-in)</span>
                </label>
            </div>
        </div>

        <div class="space-y-2 pt-3 border-t border-outline-variant/40">
            <h2 class="text-sm font-bold text-on-surface">Jenjang Refund (% — tidak boleh menaik)</h2>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">&gt; 24 jam (%)</label>
                    <input name="refund_tier_gt_24h" type="number" min="0" max="100" value="{{ old('refund_tier_gt_24h', $settings['refund_tier_gt_24h']->value ?? 75) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">3–24 jam (%)</label>
                    <input name="refund_tier_3_24h" type="number" min="0" max="100" value="{{ old('refund_tier_3_24h', $settings['refund_tier_3_24h']->value ?? 50) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">&lt; 3 jam (%)</label>
                    <input name="refund_tier_lt_3h" type="number" min="0" max="100" value="{{ old('refund_tier_lt_3h', $settings['refund_tier_lt_3h']->value ?? 25) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm tabular-nums">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-3 border-t border-outline-variant/40">
            @foreach ([
                'seat_hold_minutes' => 'Durasi Hold (mnt)',
                'max_seats_per_booking' => 'Maks Kursi/Booking',
                'counter_deadline_minutes' => 'Batas Lunas Loket (mnt)',
                'counter_hold_max_minutes' => 'Maks Hold Loket (mnt)',
                'validation_open_minutes' => 'Buka Pintu (mnt)',
                'validation_grace_minutes' => 'Toleransi Masuk (mnt)',
                'cash_refund_claim_days' => 'Batas Klaim Refund (hari)',
            ] as $key => $label)
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">{{ $label }}</label>
                    <input name="{{ $key }}" type="number" value="{{ old($key, $settings[$key]->value ?? 10) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm tabular-nums">
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-4 border-t border-outline-variant/40">
            <input name="reason" required placeholder="Alasan perubahan parameter (wajib)" class="h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
            <input name="password" type="password" required placeholder="Konfirmasi kata sandi Admin (re-auth)" class="h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
        </div>
        <button type="submit" class="px-5 h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Simpan Perubahan</button>
    </form>
</x-layouts.admin>
