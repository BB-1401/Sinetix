<x-layouts.staff title="Refund Tunai">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left: Queue & Counter Lookup --}}
        <div class="lg:col-span-5 space-y-4">
            <section class="rounded-xl bg-surface-container border border-white/10 p-4 space-y-3">
                <h2 class="text-sm font-bold text-on-surface">Ajukan Refund Langsung di Loket (Counter/Walk-in)</h2>
                <form method="GET" class="flex gap-2">
                    <input name="kode" value="{{ request('kode') }}" placeholder="Kode booking loket/walk-in" class="flex-1 h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs uppercase tabular-nums">
                    <button type="submit" class="px-4 h-10 rounded-lg bg-primary-container text-on-primary-container text-xs font-bold">Cari</button>
                </form>

                @if ($lookupBooking && $lookupPreview && $lookupPreview['eligible'])
                    <form action="{{ route('staff.refunds.create') }}" method="POST" class="space-y-2.5 pt-2 border-t border-outline-variant/40 text-xs">
                        @csrf
                        <input type="hidden" name="booking_code" value="{{ $lookupBooking->booking_code }}">
                        <div class="font-bold text-on-surface">{{ $lookupBooking->booking_code }} — {{ $lookupBooking->showtime->film->title }}</div>
                        <div class="space-y-1">
                            @foreach ($lookupPreview['items'] as $item)
                                <label class="flex items-center justify-between p-2 rounded bg-surface-container-low">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="ticket_ids[]" value="{{ $item['ticket_id'] }}" checked>
                                        <span>Kursi {{ $item['seat_label'] }} ({{ $item['refund_percentage'] }}%)</span>
                                    </span>
                                    <strong class="text-tertiary tabular-nums">Rp{{ number_format($item['refund_amount'], 0, ',', '.') }}</strong>
                                </label>
                            @endforeach
                        </div>
                        <input name="reason" required value="Permintaan pelanggan di loket" class="w-full h-9 px-2.5 rounded bg-surface-container-lowest border border-outline-variant text-xs">
                        <button type="submit" class="w-full h-10 rounded-lg bg-secondary/20 border border-secondary text-secondary font-bold">Masukkan ke Antrean Refund Tunai</button>
                    </form>
                @elseif (request('kode'))
                    <p class="text-xs text-error">Booking tidak ditemukan, bukan kanal Counter/Walk-in, atau sudah tidak memenuhi syarat refund.</p>
                @endif
            </section>

            <section class="rounded-xl bg-surface-container border border-white/10 p-4 space-y-2">
                <h2 class="text-sm font-bold text-secondary">Antrean Menunggu ({{ $waiting->count() }})</h2>
                @forelse ($waiting as $w)
                    <a href="{{ route('staff.refunds.index', ['refund_id' => $w->id]) }}" class="block p-3 rounded-lg border {{ $selectedRefund?->id === $w->id ? 'bg-primary-container/20 border-primary' : 'bg-surface-container-low border-transparent hover:border-outline-variant' }}">
                        <div class="flex justify-between text-xs font-bold tabular-nums">
                            <span class="text-on-surface">{{ $w->booking->booking_code }} · Kursi {{ $w->ticket?->seat?->label }}</span>
                            <span class="text-tertiary">Rp{{ number_format($w->refund_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="text-[11px] text-on-surface-variant mt-0.5">
                            {{ $w->batch_id ? 'Pembatalan Jadwal Bioskop (100%)' : $w->reason }}
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-on-surface-variant py-3">Tidak ada antrean refund tunai.</p>
                @endforelse
            </section>
        </div>

        {{-- Right: Read-only Refund Preview & Cash Handover --}}
        <div class="lg:col-span-7 space-y-4">
            @if ($selectedRefund)
                <div class="rounded-xl bg-surface-container border border-white/15 p-6 space-y-5">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-secondary font-bold">DIHITUNG OTOMATIS OLEH SISTEM (HANYA-BACA · PTG-24)</div>
                            <h2 class="text-xl font-bold text-on-surface mt-1 tabular-nums">{{ $selectedRefund->booking->booking_code }} — Kursi {{ $selectedRefund->ticket?->seat?->label }}</h2>
                            <p class="text-xs text-on-surface-variant">Pemesan: {{ $selectedRefund->booking->customerDisplayName() }} • {{ $selectedRefund->booking->showtime->film->title }}</p>
                        </div>
                        @if ($selectedRefund->batch_id)
                            <span class="px-2.5 py-1 rounded bg-error-container text-on-error-container text-xs font-bold">Pembatalan Jadwal: 100%</span>
                        @endif
                    </div>

                    <div class="rounded-xl bg-surface-container-lowest border border-outline-variant/50 p-4 space-y-2 text-sm tabular-nums">
                        <div class="flex justify-between text-on-surface-variant"><span>Harga Tiket</span><span>Rp{{ number_format($selectedRefund->ticket_price, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between text-on-surface-variant"><span>Persentase Refund</span><span>{{ $selectedRefund->refund_percentage }}%</span></div>
                        <div class="flex justify-between text-on-surface-variant"><span>Biaya Pembatalan</span><span>Rp{{ number_format($selectedRefund->cancellation_fee, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between text-on-surface-variant"><span>Biaya Layanan Ditahan</span><span>Rp{{ number_format($selectedRefund->service_fee_retained, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between text-2xl font-bold text-tertiary pt-3 border-t border-outline-variant/50">
                            <span>Dana Tunai Diserahkan</span>
                            <span>Rp{{ number_format($selectedRefund->refund_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <form action="{{ route('staff.api.refunds.process', $selectedRefund) }}" method="POST" class="space-y-4" onsubmit="return confirm('Pastikan uang tunai Rp{{ number_format($selectedRefund->refund_amount, 0, ',', '.') }} telah diserahkan kepada pelanggan sebelum menekan OK.')">
                        @csrf
                        <label class="flex items-center gap-3 p-4 rounded-xl bg-surface-container-low border border-outline-variant cursor-pointer">
                            <input type="checkbox" name="identity_verified" value="1" required class="w-6 h-6 rounded">
                            <span class="text-sm font-semibold text-on-surface">Identitas pemesan telah diverifikasi (PTG-25)</span>
                        </label>
                        @error('identity_verified')<p class="text-xs text-error">{{ $message }}</p>@enderror

                        <button type="submit" class="w-full h-16 rounded-xl bg-tertiary text-surface-container-lowest text-lg font-bold hover:brightness-110">
                            Serahkan Tunai Rp{{ number_format($selectedRefund->refund_amount, 0, ',', '.') }}
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-xl bg-surface-container border border-white/10 p-10 text-center text-sm text-on-surface-variant">
                    Pilih permintaan refund dari antrean di sebelah kiri untuk memproses penyerahan tunai.
                </div>
            @endif
        </div>
    </div>
</x-layouts.staff>
