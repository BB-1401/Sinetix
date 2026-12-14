<x-layouts.customer title="Hasil Pembayaran — Sinetix" :minimalHeader="true" :step="3" :backUrl="route('orders.index')">
    <div class="max-w-xl mx-auto px-4 py-12">
        <div class="rounded-xl bg-surface-container border border-white/10 p-6 sm:p-8 text-center space-y-5">
            @if ($state === 'success')
                <div class="w-16 h-16 mx-auto rounded-full bg-success/20 border border-success flex items-center justify-center text-emerald-400">
                    <span class="material-symbols-outlined text-4xl">check_circle</span>
                </div>
                <div class="space-y-1">
                    <h1 class="text-2xl font-bold text-on-surface">Pembayaran Berhasil!</h1>
                    <p class="text-sm text-on-surface-variant">E-ticket Anda telah diterbitkan (1 QR per kursi).</p>
                </div>
                <div class="rounded-xl bg-surface-container-lowest border border-outline-variant/50 p-4 space-y-1">
                    <div class="text-xs text-on-surface-variant">Kode Booking</div>
                    <div class="text-3xl font-bold text-primary tabular-nums tracking-wider">{{ $booking->booking_code }}</div>
                </div>
                <div class="text-left rounded-xl bg-surface-container-low p-4 text-sm space-y-1.5 tabular-nums">
                    <div class="font-bold text-on-surface">{{ $booking->showtime->film->title }}</div>
                    <div class="text-xs text-on-surface-variant">{{ $booking->showtime->studio->name }} ({{ $booking->showtime->studio->typeLabel() }}) • {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB</div>
                    <div class="text-xs text-on-surface-variant">Kursi: <strong class="text-on-surface">{{ $booking->bookingSeats->pluck('seat.label')->join(', ') }}</strong></div>
                    <div class="text-xs text-on-surface-variant">Total lunas: <strong class="text-primary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <a href="{{ route('orders.show', $booking->booking_code) }}" class="h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold flex items-center justify-center gap-2 hover:brightness-110">
                        <span class="material-symbols-outlined">qr_code_2</span>
                        <span>Lihat E-Tiket</span>
                    </a>
                    <a href="{{ route('home') }}" class="h-12 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface font-semibold flex items-center justify-center hover:bg-surface-container-highest">
                        Kembali ke Beranda
                    </a>
                </div>
            @elseif ($state === 'counter')
                <div class="w-16 h-16 mx-auto rounded-full bg-tertiary/15 border border-tertiary/50 flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-4xl">storefront</span>
                </div>
                <div class="space-y-1">
                    <h1 class="text-2xl font-bold text-on-surface">Menunggu Pembayaran di Loket</h1>
                    <p class="text-sm text-on-surface-variant">Tunjukkan kode booking di bawah kepada kasir loket sebelum batas waktu lunas.</p>
                </div>
                <div class="rounded-xl bg-surface-container-lowest border border-tertiary/40 p-4 space-y-1">
                    <div class="text-xs text-on-surface-variant">Kode Booking Loket</div>
                    <div class="text-3xl font-bold text-tertiary tabular-nums tracking-wider">{{ $booking->booking_code }}</div>
                    <div class="text-xs text-secondary pt-1 tabular-nums">
                        Batas lunas: <strong>{{ $booking->pay_deadline_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</strong>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <a href="{{ route('orders.index') }}" class="h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold flex items-center justify-center">Lihat Pesanan Saya</a>
                    <a href="{{ route('home') }}" class="h-12 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface font-semibold flex items-center justify-center">Ke Beranda</a>
                </div>
            @elseif ($state === 'expired')
                <div class="w-16 h-16 mx-auto rounded-full bg-surface-container-high border border-outline-variant flex items-center justify-center text-on-surface-variant">
                    <span class="material-symbols-outlined text-4xl">timer_off</span>
                </div>
                <h1 class="text-2xl font-bold text-on-surface">Waktu Pembayaran Habis</h1>
                <p class="text-sm text-on-surface-variant">Kursi yang Anda pilih telah dilepas kembali agar dapat dipesan penonton lain.</p>
                <a href="{{ route('seats.select', $booking->showtime_id) }}" class="inline-flex items-center justify-center px-6 h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold">
                    Pesan Lagi
                </a>
            @else
                <div class="w-16 h-16 mx-auto rounded-full bg-error-container/60 border border-error flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-4xl">cancel</span>
                </div>
                <h1 class="text-2xl font-bold text-on-surface">Pembayaran Gagal</h1>
                <p class="text-sm text-on-surface-variant">Simulasi pembayaran gagal diproses. Selama waktu tahan kursi belum habis, Anda dapat mencoba metode lain.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <a href="{{ route('checkout.show', ['kode' => $booking->booking_code]) }}" class="h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold flex items-center justify-center">Pilih Metode Lain</a>
                    <a href="{{ route('home') }}" class="h-12 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface font-semibold flex items-center justify-center">Kembali ke Beranda</a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.customer>
