<x-layouts.customer title="Pesanan Saya — Sinetix">
    <div class="max-w-[1000px] mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-on-surface">Pesanan Saya</h1>
            <div class="inline-flex rounded-xl bg-surface-container p-1 border border-outline-variant/60">
                <a href="{{ route('orders.index', ['tab' => 'aktif']) }}" class="px-4 py-1.5 rounded-lg text-sm font-semibold {{ $tab === 'aktif' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface' }}">Aktif</a>
                <a href="{{ route('orders.index', ['tab' => 'riwayat']) }}" class="px-4 py-1.5 rounded-lg text-sm font-semibold {{ $tab === 'riwayat' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface' }}">Riwayat</a>
            </div>
        </div>

        @if ($bookings->isEmpty())
            <div class="rounded-xl bg-surface-container border border-outline-variant/60 p-10 text-center space-y-3">
                <span class="material-symbols-outlined text-4xl text-outline">confirmation_number</span>
                <p class="font-semibold text-on-surface">Belum ada pesanan pada tab ini.</p>
                <p class="text-sm text-on-surface-variant">Lihat film yang sedang tayang untuk mulai memesan kursi.</p>
                <a href="{{ route('home') }}" class="inline-flex items-center px-5 h-11 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">
                    Lihat Film Sedang Tayang
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($bookings as $b)
                    <article class="rounded-xl bg-surface-container border border-white/10 p-4 sm:p-5 space-y-3">
                        @if ($b->showtime->status === 'CANCELLED')
                            <div class="rounded-lg bg-secondary/15 border border-secondary/50 px-3.5 py-2.5 text-xs text-secondary flex items-start gap-2">
                                <span class="material-symbols-outlined text-base shrink-0">warning</span>
                                <div>
                                    <strong>Jadwal dibatalkan oleh bioskop.</strong>
                                    @if ($b->channel === 'ONLINE')
                                        Dana 100% (tiket + biaya layanan) telah dikembalikan otomatis ke metode simulasi.
                                    @else
                                        Silakan ambil refund tunai 100% di loket bioskop dengan membawa kode booking dan identitas.
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="flex flex-col sm:flex-row gap-4 justify-between">
                            <div class="flex gap-3.5">
                                <img src="{{ $b->showtime->film->posterUrl() }}" alt="{{ $b->showtime->film->title }}" class="w-14 h-20 rounded-lg object-cover bg-surface-container-lowest shrink-0">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-primary tabular-nums">{{ $b->booking_code }}</span>
                                        <x-status-badge :status="$b->status" />
                                        <span class="text-[11px] px-2 py-0.5 rounded bg-surface-container-high text-on-surface-variant">{{ $b->channel }}</span>
                                    </div>
                                    <h2 class="font-bold text-on-surface">{{ $b->showtime->film->title }}</h2>
                                    <p class="text-xs text-on-surface-variant tabular-nums">
                                        {{ $b->showtime->studio->name }} ({{ $b->showtime->studio->typeLabel() }}) • {{ $b->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
                                    </p>
                                    <p class="text-xs text-on-surface-variant">
                                        Kursi: <strong class="text-on-surface tabular-nums">{{ $b->bookingSeats->pluck('seat.label')->join(', ') }}</strong>
                                    </p>
                                </div>
                            </div>

                            <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-outline-variant/40">
                                <div class="text-right">
                                    <div class="text-xs text-on-surface-variant">Total</div>
                                    <div class="text-base font-bold text-primary tabular-nums">Rp{{ number_format($b->total_amount, 0, ',', '.') }}</div>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @if ($b->status === 'PENDING' && $b->channel === 'ONLINE')
                                        <a href="{{ route('checkout.show', ['kode' => $b->booking_code]) }}" class="px-3.5 h-9 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold flex items-center">Bayar Sekarang</a>
                                        <form action="{{ route('orders.cancel-pending', $b->booking_code) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini tanpa biaya?')">
                                            @csrf
                                            <button type="submit" class="px-3 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-medium text-error">Batalkan</button>
                                        </form>
                                    @elseif ($b->status === 'PENDING' && $b->channel === 'COUNTER')
                                        <span class="text-xs text-secondary tabular-nums self-center">Batas lunas {{ $b->pay_deadline_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                                        <form action="{{ route('orders.cancel-pending', $b->booking_code) }}" method="POST" onsubmit="return confirm('Batalkan pesanan loket ini?')">
                                            @csrf
                                            <button type="submit" class="px-3 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-medium text-error">Batalkan</button>
                                        </form>
                                    @elseif (in_array($b->status, ['CONFIRMED', 'PARTIALLY_REFUNDED'], true))
                                        <a href="{{ route('orders.show', $b->booking_code) }}" class="px-3.5 h-9 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">qr_code_2</span>
                                            <span>Lihat E-Tiket</span>
                                        </a>
                                        @if ($b->showtime->starts_at->isFuture())
                                            <a href="{{ route('orders.cancel', $b->booking_code) }}" class="px-3 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-medium text-on-surface flex items-center">
                                                {{ $b->channel === 'COUNTER' ? 'Ajukan Refund' : 'Batalkan Kursi' }}
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('orders.show', $b->booking_code) }}" class="px-3 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-medium flex items-center">Detail</a>
                                        <a href="{{ route('film.show', $b->showtime->film_id) }}" class="px-3 h-9 rounded-lg bg-primary-container/20 border border-primary/40 text-primary text-xs font-semibold flex items-center">Pesan Lagi</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>{{ $bookings->links() }}</div>
        @endif
    </div>
</x-layouts.customer>
