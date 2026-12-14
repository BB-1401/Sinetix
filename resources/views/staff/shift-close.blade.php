<x-layouts.staff title="Rekap & Tutup Shift">
    @if (!$shift)
        <div class="max-w-xl mx-auto rounded-xl bg-surface-container border border-white/15 p-6 space-y-4 text-center">
            <h1 class="text-xl font-bold text-on-surface">Tidak Ada Shift Terbuka</h1>
            @if (!empty($closedShift))
                <div class="rounded-xl bg-surface-container-low p-4 text-left text-sm space-y-1 tabular-nums">
                    <div class="font-bold text-primary">Rekap Shift Terakhir (#{{ $closedShift->id }})</div>
                    <div>Kas Diharapkan: <strong>Rp{{ number_format($closedShift->expected_cash, 0, ',', '.') }}</strong></div>
                    <div>Kas Fisik: <strong>Rp{{ number_format($closedShift->closing_cash ?? 0, 0, ',', '.') }}</strong></div>
                    <div>Selisih: <strong class="{{ ($closedShift->variance ?? 0) !== 0 ? 'text-error' : 'text-emerald-400' }}">Rp{{ number_format($closedShift->variance ?? 0, 0, ',', '.') }}</strong></div>
                    <div class="pt-1"><x-status-badge :status="$closedShift->status" /></div>
                </div>
            @endif
            <a href="{{ route('staff.shift.open') }}" class="inline-flex items-center justify-center px-6 h-12 rounded-xl bg-primary-container text-on-primary-container font-bold">Buka Shift Baru</a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" x-data="{ expected: {{ (int) $shift->expected_cash }}, physical: {{ (int) $shift->expected_cash }} }">
            <section class="lg:col-span-6 rounded-xl bg-surface-container border border-white/15 p-6 space-y-4 tabular-nums">
                <h1 class="text-xl font-bold text-on-surface">Rekap Shift #{{ $shift->id }} (PT-11)</h1>
                <p class="text-xs text-on-surface-variant">Dibuka: {{ $shift->opened_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>

                <div class="space-y-2.5 text-sm pt-2 border-t border-outline-variant/40">
                    <div class="flex justify-between"><span class="text-on-surface-variant">Modal Awal</span><span>Rp{{ number_format($shift->opening_cash, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span class="text-on-surface-variant">Tunai Diterima Bersih ({{ $txCount }} transaksi)</span><span class="text-emerald-400">+ Rp{{ number_format($cashIn, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span class="text-on-surface-variant">Refund Tunai Diserahkan</span><span class="text-error">− Rp{{ number_format($cashOut, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-2xl font-bold text-tertiary pt-3 border-t border-outline-variant/50">
                        <span>Kas Diharapkan</span>
                        <span>Rp{{ number_format($shift->expected_cash, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            <section class="lg:col-span-6 rounded-xl bg-surface-container border border-white/15 p-6 space-y-4">
                <h2 class="text-lg font-bold text-on-surface">Input Kas Fisik &amp; Tutup Shift</h2>
                <form action="{{ route('staff.shift.close.submit') }}" method="POST" class="space-y-4" onsubmit="return confirm('Shift yang ditutup tidak dapat diubah lagi. Lanjutkan tutup shift?')">
                    @csrf
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Kas Fisik di Laci (Rp)</label>
                        <input name="closing_cash" type="number" min="0" x-model.number="physical" required class="w-full h-14 px-4 rounded-xl bg-surface-container-lowest border border-outline-variant text-2xl font-bold text-on-surface tabular-nums">
                    </div>

                    <div class="p-4 rounded-xl border text-sm font-bold tabular-nums flex justify-between items-center" :class="(physical - expected) === 0 ? 'bg-success/15 border-success text-emerald-300' : 'bg-error-container/60 border-error text-on-error-container'">
                        <span>Selisih Kas (Fisik − Diharapkan)</span>
                        <span x-text="'Rp' + (physical - expected).toLocaleString('id-ID')"></span>
                    </div>

                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Catatan (wajib diisi jika selisih ≠ 0 — AC-11)</label>
                        <textarea name="note" rows="3" :required="(physical - expected) !== 0" placeholder="Jelaskan penyebab selisih kas..." class="w-full p-3 rounded-xl bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">{{ old('note') }}</textarea>
                        @error('note')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="w-full h-16 rounded-xl bg-primary-container text-on-primary-container text-lg font-bold hover:brightness-110">
                        Tutup Shift #{{ $shift->id }}
                    </button>
                </form>
            </section>
        </div>
    @endif
</x-layouts.staff>
