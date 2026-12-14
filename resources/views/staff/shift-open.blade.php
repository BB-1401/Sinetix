<x-layouts.staff title="Buka Shift Kasir">
    <div class="max-w-lg mx-auto">
        @if ($openShift)
            <div class="rounded-xl bg-secondary-container border border-secondary p-6 space-y-4 text-center">
                <span class="material-symbols-outlined text-4xl text-secondary">warning</span>
                <h1 class="text-xl font-bold text-secondary">Tutup Shift Sebelumnya Dulu</h1>
                <p class="text-sm text-on-surface">Shift #{{ $openShift->id }} masih terbuka sejak {{ $openShift->opened_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB.</p>
                <a href="{{ route('staff.shift.close') }}" class="inline-flex items-center justify-center px-6 h-12 rounded-lg bg-primary-container text-on-primary-container font-bold">
                    Tutup Shift #{{ $openShift->id }}
                </a>
            </div>
        @else
            <div class="rounded-xl bg-surface-container border border-white/15 p-6 space-y-5">
                <h1 class="text-2xl font-bold text-on-surface">Buka Shift Kasir (PT-03)</h1>
                <p class="text-sm text-on-surface-variant">Masukkan jumlah uang modal awal di laci kas sebelum menerima transaksi tunai.</p>

                <form action="{{ route('staff.shift.open.submit') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1.5">Modal Awal Kas (Rp)</label>
                        <input name="opening_cash" type="number" min="0" step="1000" value="{{ old('opening_cash', 500000) }}" required autofocus class="w-full h-14 px-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-2xl font-bold text-tertiary tabular-nums">
                    </div>
                    <button type="submit" class="w-full h-16 rounded-xl bg-primary-container text-on-primary-container text-lg font-bold hover:brightness-110">
                        Buka Shift Sekarang
                    </button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.staff>
