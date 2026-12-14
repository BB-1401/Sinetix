<x-layouts.staff title="Bayar di Loket">
    <div class="max-w-3xl space-y-5">
        <h1 class="text-2xl font-bold text-on-surface">Pembayaran di Loket (PT-06)</h1>

        <form method="GET" class="flex gap-3">
            <input name="kode" value="{{ $code }}" required autofocus placeholder="Masukkan kode booking (mis. SNX-XXXXXX)" class="flex-1 h-14 px-4 rounded-xl bg-surface-container-lowest border border-outline-variant text-lg font-bold tabular-nums uppercase">
            <button type="submit" class="px-6 h-14 rounded-xl bg-primary-container text-on-primary-container font-bold">Cari Booking</button>
        </form>

        @if ($code !== '' && !$booking)
            <div class="rounded-xl bg-error-container/60 border border-error p-5 text-on-error-container">
                Booking dengan kode <strong class="tabular-nums">{{ $code }}</strong> tidak ditemukan.
            </div>
        @elseif ($booking)
            <div class="rounded-xl bg-surface-container border border-white/15 p-6 space-y-5" x-data="{ total: {{ (int) $booking->total_amount }}, cash: {{ (int) $booking->total_amount }} }">
                <div class="flex items-start justify-between gap-4 pb-4 border-b border-outline-variant/40">
                    <div>
                        <div class="text-2xl font-bold text-primary tabular-nums">{{ $booking->booking_code }}</div>
                        <div class="text-base font-bold text-on-surface mt-1">{{ $booking->showtime->film->title }}</div>
                        <div class="text-sm text-on-surface-variant tabular-nums">{{ $booking->showtime->studio->name }} • {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB</div>
                        <div class="text-sm text-on-surface mt-1">Kursi: <strong class="tabular-nums">{{ $booking->bookingSeats->pluck('seat.label')->join(', ') }}</strong></div>
                    </div>
                    <x-status-badge :status="$booking->status" />
                </div>

                @if ($booking->status === 'EXPIRED')
                    <div class="rounded-xl bg-error-container/70 border border-error p-4 text-on-error-container font-semibold">
                        Batas lunas telah lewat. Kursi telah dilepas (AC-05).
                    </div>
                @elseif ($booking->status === 'CONFIRMED')
                    <div class="rounded-xl bg-success/20 border border-success p-4 flex items-center justify-between">
                        <span class="font-semibold">Booking ini sudah lunas.</span>
                        <a href="{{ route('staff.tickets.print', $booking->booking_code) }}" class="px-4 h-10 rounded-lg bg-primary-container text-on-primary-container font-bold flex items-center">Cetak Tiket</a>
                    </div>
                @elseif ($booking->channel !== 'COUNTER')
                    <div class="rounded-xl bg-secondary/15 border border-secondary p-4 text-secondary">
                        Booking ini bukan kanal Bayar di Loket (kanal: {{ $booking->channel }}).
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center tabular-nums">
                        <div class="space-y-1 text-sm">
                            <div class="flex justify-between text-on-surface-variant"><span>Subtotal Tiket</span><span>Rp{{ number_format($booking->ticket_subtotal, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between text-on-surface-variant"><span>Biaya Layanan</span><span>Rp{{ number_format($booking->service_fee_total, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between text-2xl font-bold text-on-surface pt-2 border-t border-outline-variant/40"><span>Total</span><span class="text-primary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span></div>
                        </div>

                        <form action="{{ route('staff.api.counter.confirm', $booking->booking_code) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs text-on-surface-variant mb-1">Uang Diterima (Rp)</label>
                                <input name="cash_received" type="number" x-model.number="cash" required class="w-full h-14 px-4 rounded-xl bg-surface-container-lowest border border-outline-variant text-2xl font-bold text-tertiary tabular-nums">
                            </div>
                            <div class="flex gap-2">
                                <button type="button" @click="cash = total" class="flex-1 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-bold">Pas</button>
                                <button type="button" @click="cash = 100000" class="flex-1 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-bold">100.000</button>
                                <button type="button" @click="cash = 200000" class="flex-1 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-bold">200.000</button>
                            </div>
                            <div class="flex justify-between text-base font-bold text-tertiary pt-1">
                                <span>Kembalian</span>
                                <span x-text="cash >= total ? 'Rp' + (cash - total).toLocaleString('id-ID') : 'Kurang'"></span>
                            </div>
                            <button type="submit" :disabled="cash < total" class="w-full h-16 rounded-xl bg-success text-white text-lg font-bold hover:brightness-110 disabled:opacity-40">
                                Konfirmasi Lunas &amp; Terbitkan Tiket
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.staff>
