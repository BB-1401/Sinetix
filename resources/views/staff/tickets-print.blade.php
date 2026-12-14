<x-layouts.staff title="Cetak Tiket {{ $booking->booking_code }}">
    <div class="rounded-xl bg-success/20 border border-success p-5 flex flex-wrap items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-4xl text-emerald-400">check_circle</span>
            <div>
                <h1 class="text-xl font-bold text-on-surface">Pembayaran Lunas — {{ $booking->booking_code }}</h1>
                <p class="text-xs text-on-surface-variant tabular-nums">
                    Total Rp{{ number_format($booking->total_amount, 0, ',', '.') }}
                    @if ($booking->latestPayment?->cash_received)
                        • Diterima Rp{{ number_format($booking->latestPayment->cash_received, 0, ',', '.') }} • Kembalian Rp{{ number_format($booking->latestPayment->change_amount ?? 0, 0, ',', '.') }}
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="px-6 h-12 rounded-xl bg-primary-container text-on-primary-container font-bold inline-flex items-center gap-2">
                <span class="material-symbols-outlined">print</span>
                <span>Cetak Semua Tiket (80mm)</span>
            </button>
            <a href="{{ route('staff.walkin.index') }}" class="px-4 h-12 rounded-xl bg-surface-container-high border border-outline-variant font-semibold flex items-center">Transaksi Baru</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($booking->tickets as $t)
            <div class="print-ticket rounded-xl bg-surface-container border border-white/15 p-5 text-center space-y-3">
                <div class="text-xs font-bold uppercase tracking-widest text-primary">SINETIX BIOSKOP</div>
                <div class="font-bold text-base text-on-surface">{{ $booking->showtime->film->title }}</div>
                <div class="text-xs text-on-surface-variant tabular-nums">
                    {{ $booking->showtime->studio->name }} ({{ $booking->showtime->studio->typeLabel() }}) • {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB
                </div>
                <div class="text-3xl font-bold text-primary tabular-nums">KURSI {{ $t->seat->label }}</div>
                <div class="bg-white p-3 rounded-xl inline-block">
                    <img src="{{ $qrImages[$t->id] }}" alt="{{ $t->ticket_code }}" class="w-40 h-40 block">
                </div>
                <div class="text-xs font-bold tabular-nums">{{ $t->ticket_code }}</div>
                <div class="text-[11px] text-on-surface-variant tabular-nums">Booking: {{ $booking->booking_code }}</div>
            </div>
        @endforeach
    </div>
</x-layouts.staff>
