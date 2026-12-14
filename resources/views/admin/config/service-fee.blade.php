<x-layouts.admin title="Manajemen Biaya Layanan">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form action="{{ route('admin.settings.service-fee.update') }}" method="POST" class="lg:col-span-6 rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="text-base font-bold text-on-surface">Edit Tarif Biaya Layanan (ADM-17A)</h2>
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Biaya Layanan per Kursi (Rp)</label>
                <input name="service_fee_per_seat" type="number" min="0" value="{{ $feePerSeat }}" required class="w-full h-11 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-base font-bold tabular-nums">
            </div>
            <label class="flex items-center gap-2 text-xs text-on-surface cursor-pointer">
                <input type="checkbox" name="service_fee_walkin_enabled" value="1" @checked($walkinEnabled) class="rounded border-outline-variant bg-surface-container-lowest">
                <span>Berlaku untuk penjualan langsung (Walk-in)</span>
            </label>
            <input name="reason" required placeholder="Alasan perubahan tarif" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
            <input name="password" type="password" required placeholder="Konfirmasi kata sandi Admin" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
            <button type="submit" class="w-full h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Simpan Tarif</button>
        </form>

        <div class="lg:col-span-6 space-y-4">
            <div class="rounded-xl bg-surface-container border border-white/10 p-5">
                <div class="text-xs text-on-surface-variant">Total Pendapatan Biaya Layanan (Lunas)</div>
                <div class="text-3xl font-bold text-primary tabular-nums mt-1">Rp{{ number_format($totalServiceFeeRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2 text-xs tabular-nums">
                <h3 class="text-sm font-bold text-on-surface">Pratinjau Perhitungan Pelanggan (2 kursi × Rp50.000)</h3>
                <div class="flex justify-between text-on-surface-variant"><span>Subtotal Tiket</span><span>Rp100.000</span></div>
                <div class="flex justify-between text-on-surface-variant"><span>Biaya Layanan (2 × Rp{{ number_format($feePerSeat, 0, ',', '.') }})</span><span>Rp{{ number_format($feePerSeat * 2, 0, ',', '.') }}</span></div>
                <div class="flex justify-between font-bold text-on-surface pt-2 border-t border-outline-variant/40"><span>Total</span><span class="text-primary">Rp{{ number_format(100000 + $feePerSeat * 2, 0, ',', '.') }}</span></div>
            </div>
        </div>
    </div>

    <section class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-outline-variant/40 text-sm font-bold text-on-surface">Riwayat Perubahan Tarif</div>
        <table class="w-full text-xs text-left tabular-nums">
            <thead class="bg-surface-container-high text-on-surface-variant">
                <tr>
                    <th class="px-4 py-2.5">Waktu WIB</th>
                    <th class="px-4 py-2.5">Aktor</th>
                    <th class="px-4 py-2.5">Ringkasan</th>
                    <th class="px-4 py-2.5">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse ($history as $h)
                    <tr>
                        <td class="px-4 py-2.5">{{ $h->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td class="px-4 py-2.5">{{ $h->actor?->name ?? 'Sistem' }}</td>
                        <td class="px-4 py-2.5 text-on-surface">{{ $h->summary }}</td>
                        <td class="px-4 py-2.5 text-on-surface-variant">{{ $h->reason ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-5 text-center text-on-surface-variant">Belum ada perubahan tarif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.admin>
