<x-layouts.customer title="E-Tiket {{ $booking->booking_code }} — Sinetix">
    <div class="max-w-[1100px] mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 no-print">
            <div>
                <a href="{{ route('orders.index') }}" class="text-xs text-primary hover:underline inline-flex items-center gap-1 mb-1">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Kembali ke Pesanan Saya
                </a>
                <h1 class="text-2xl font-bold text-on-surface tabular-nums">Pesanan {{ $booking->booking_code }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()" class="px-4 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm font-medium inline-flex items-center gap-1.5 hover:bg-surface-container-highest">
                    <span class="material-symbols-outlined text-lg">print</span>
                    <span>Cetak / Unduh PDF</span>
                </button>
                @if (in_array($booking->status, ['CONFIRMED', 'PARTIALLY_REFUNDED'], true) && $booking->showtime->starts_at->isFuture())
                    <a href="{{ route('orders.cancel', $booking->booking_code) }}" class="px-4 h-10 rounded-lg bg-error-container/70 border border-error/40 text-on-error-container text-sm font-semibold inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-lg">cancel</span>
                        <span>Batalkan Kursi</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left: Order & Payment Info --}}
            <aside class="lg:col-span-4 rounded-xl bg-surface-container border border-white/10 p-5 space-y-4 no-print">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-on-surface-variant">Status Pesanan</span>
                    <x-status-badge :status="$booking->status" />
                </div>

                <div class="flex gap-3 pt-2 border-t border-outline-variant/40">
                    <img src="{{ $booking->showtime->film->posterUrl() }}" alt="{{ $booking->showtime->film->title }}" class="w-14 h-20 rounded-lg object-cover shrink-0">
                    <div>
                        <h2 class="font-bold text-on-surface">{{ $booking->showtime->film->title }}</h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">{{ $booking->showtime->studio->name }} ({{ $booking->showtime->studio->typeLabel() }})</p>
                        <p class="text-xs text-primary font-semibold tabular-nums mt-1">
                            {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
                        </p>
                    </div>
                </div>

                <div class="space-y-1.5 pt-3 border-t border-outline-variant/40 text-xs tabular-nums">
                    <div class="flex justify-between text-on-surface-variant">
                        <span>Subtotal Tiket</span>
                        <span class="text-on-surface">Rp{{ number_format($booking->ticket_subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-on-surface-variant">
                        <span>Biaya Layanan</span>
                        <span class="text-on-surface">Rp{{ number_format($booking->service_fee_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-on-surface pt-2 border-t border-outline-variant/40">
                        <span>Total</span>
                        <span class="text-primary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                    </div>
                    @if ($booking->latestPayment)
                        <div class="flex justify-between text-on-surface-variant pt-2">
                            <span>Metode</span>
                            <span>{{ $booking->latestPayment->method }} {{ $booking->latestPayment->card_last4 ? '•••• ' . $booking->latestPayment->card_last4 : '' }}</span>
                        </div>
                    @endif
                </div>

                @if ($booking->refunds->isNotEmpty())
                    <div class="pt-3 border-t border-outline-variant/40 space-y-2">
                        <h3 class="text-xs font-bold text-on-surface">Riwayat Refund</h3>
                        @foreach ($booking->refunds as $ref)
                            <div class="rounded-lg bg-surface-container-lowest p-2.5 text-xs space-y-1 tabular-nums">
                                <div class="flex justify-between">
                                    <span class="font-semibold text-on-surface">Rp{{ number_format($ref->refund_amount, 0, ',', '.') }} ({{ $ref->refund_percentage }}%)</span>
                                    <x-status-badge :status="$ref->status" />
                                </div>
                                <div class="text-[11px] text-on-surface-variant">{{ $ref->refund_method === 'CASH' ? 'Ambil tunai di loket' : 'Dikembalikan otomatis (simulasi)' }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </aside>

            {{-- Right: E-Ticket Cards (1 QR per seat, high-contrast white QR panel per DESIGN.md) --}}
            <section class="lg:col-span-8">
                @if ($booking->tickets->isEmpty())
                    <div class="rounded-xl bg-surface-container border border-white/10 p-8 text-center text-sm text-on-surface-variant">
                        Tiket QR akan diterbitkan setelah pembayaran lunas.
                    </div>
                @elseif ($booking->tickets->count() === 1)
                    @php $ticket = $booking->tickets->first(); @endphp
                    <div class="print-ticket rounded-xl bg-surface-container border border-white/10 overflow-hidden">
                        <div class="px-5 py-3.5 bg-surface-container-low border-b border-outline-variant/40 flex items-center justify-between">
                            <span class="text-sm font-bold text-on-surface">E-Ticket (1 dari 1)</span>
                            <x-status-badge :status="$ticket->status" />
                        </div>

                        <div class="p-6 flex flex-col sm:flex-row items-center justify-between gap-6">
                            <div class="flex-1 w-full space-y-4 text-left">
                                <div>
                                    <div class="text-xs text-on-surface-variant">{{ $booking->showtime->studio->name }} • {{ $booking->showtime->studio->typeLabel() }}</div>
                                    <h2 class="text-xl font-bold text-on-surface mt-0.5">{{ $booking->showtime->film->title }}</h2>
                                    <div class="text-xs text-primary font-semibold tabular-nums mt-1">
                                        {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-outline-variant/40">
                                    <div class="rounded-lg bg-surface-container-low p-3 border border-outline-variant/30">
                                        <div class="text-[11px] text-on-surface-variant uppercase tracking-wider">Kursi</div>
                                        <div class="text-3xl font-bold text-primary tabular-nums mt-0.5">{{ $ticket->seat->label }}</div>
                                    </div>
                                    <div class="rounded-lg bg-surface-container-low p-3 border border-outline-variant/30">
                                        <div class="text-[11px] text-on-surface-variant uppercase tracking-wider">Kode Tiket</div>
                                        <div class="text-sm font-bold text-on-surface tabular-nums mt-2 tracking-wider break-all">{{ $ticket->ticket_code }}</div>
                                    </div>
                                </div>

                                <p class="text-xs text-on-surface-variant">
                                    Tunjukkan kode QR ini kepada petugas pintu studio 30 menit sebelum film dimulai.
                                </p>
                                @if ($ticket->used_at)
                                    <div class="text-xs text-primary font-medium tabular-nums">Masuk pada {{ $ticket->used_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</div>
                                @endif
                            </div>

                            {{-- High-contrast WHITE QR Panel --}}
                            <div class="relative bg-white p-4 rounded-xl shrink-0 {{ $ticket->status !== 'UNUSED' ? 'opacity-40' : '' }}">
                                <img src="{{ $qrImages[$ticket->id] }}" alt="QR Tiket {{ $ticket->ticket_code }}" class="w-44 h-44 block">
                                @if ($ticket->status === 'CANCELLED')
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="px-3 py-1 rounded bg-error-container text-on-error-container text-xs font-bold -rotate-12 border border-error">DIBATALKAN</span>
                                    </div>
                                @elseif ($ticket->status === 'USED')
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="px-3 py-1 rounded bg-surface-container-lowest/90 text-primary text-xs font-bold border border-primary">SUDAH DIPAKAI</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($booking->tickets as $idx => $ticket)
                            <div class="print-ticket rounded-xl bg-surface-container border border-white/10 overflow-hidden flex flex-col">
                                <div class="px-5 py-3.5 bg-surface-container-low border-b border-outline-variant/40 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-on-surface tabular-nums">E-Ticket {{ $idx + 1 }} dari {{ $booking->tickets->count() }}</span>
                                    <x-status-badge :status="$ticket->status" />
                                </div>

                                <div class="p-5 flex-1 flex flex-col items-center text-center space-y-4">
                                    <div class="w-full flex items-center justify-between text-left">
                                        <div>
                                            <div class="text-xs text-on-surface-variant">{{ $booking->showtime->studio->name }} • {{ $booking->showtime->studio->typeLabel() }}</div>
                                            <div class="font-bold text-on-surface">{{ $booking->showtime->film->title }}</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-[11px] text-on-surface-variant">KURSI</div>
                                            <div class="text-2xl font-bold text-primary tabular-nums">{{ $ticket->seat->label }}</div>
                                        </div>
                                    </div>

                                    {{-- High-contrast WHITE QR Panel --}}
                                    <div class="relative bg-white p-3.5 rounded-xl inline-block {{ $ticket->status !== 'UNUSED' ? 'opacity-40' : '' }}">
                                        <img src="{{ $qrImages[$ticket->id] }}" alt="QR Tiket {{ $ticket->ticket_code }}" class="w-44 h-44 block">
                                        @if ($ticket->status === 'CANCELLED')
                                            <div class="absolute inset-0 flex items-center justify-center">
                                                <span class="px-3 py-1 rounded bg-error-container text-on-error-container text-xs font-bold -rotate-12 border border-error">DIBATALKAN</span>
                                            </div>
                                        @elseif ($ticket->status === 'USED')
                                            <div class="absolute inset-0 flex items-center justify-center">
                                                <span class="px-3 py-1 rounded bg-surface-container-lowest/90 text-primary text-xs font-bold border border-primary">SUDAH DIPAKAI</span>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="w-full pt-2 border-t border-dashed border-outline-variant/60 space-y-1 text-xs tabular-nums">
                                        <div class="font-bold text-on-surface tracking-wider">{{ $ticket->ticket_code }}</div>
                                        <div class="text-on-surface-variant">
                                            {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
                                        </div>
                                        @if ($ticket->used_at)
                                            <div class="text-primary">Masuk pada {{ $ticket->used_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.customer>
