<x-layouts.staff title="Bantuan Pelanggan & Cetak Ulang">
    <div class="max-w-3xl space-y-5">
        <h1 class="text-2xl font-bold text-on-surface">Bantuan Pelanggan &amp; Cetak Ulang Tiket (PT-10)</h1>
        <form method="GET" class="flex gap-3">
            <input name="kode" value="{{ $code }}" required placeholder="Cari kode booking (SNX-...)" class="flex-1 h-12 px-4 rounded-xl bg-surface-container-lowest border border-outline-variant text-base font-bold uppercase tabular-nums">
            <button type="submit" class="px-6 h-12 rounded-xl bg-primary-container text-on-primary-container font-bold">Cari</button>
        </form>

        @if ($booking)
            <div class="rounded-xl bg-surface-container border border-white/15 p-6 space-y-4">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="text-xl font-bold text-primary tabular-nums">{{ $booking->booking_code }}</div>
                        <div class="text-sm font-semibold text-on-surface">{{ $booking->showtime->film->title }} • {{ $booking->showtime->studio->name }}</div>
                        <div class="text-xs text-on-surface-variant">
                            Pemesan (masked): {{ $booking->customerDisplayName(true) }}
                            @if ($booking->user) • {{ $booking->user->maskedEmail() }} • {{ $booking->user->maskedPhone() }} @endif
                        </div>
                    </div>
                    <x-status-badge :status="$booking->status" />
                </div>

                <div class="divide-y divide-outline-variant/40">
                    @foreach ($booking->tickets as $t)
                        <div class="py-3 flex items-center justify-between">
                            <div>
                                <div class="font-bold text-on-surface tabular-nums">Kursi {{ $t->seat->label }} — {{ $t->ticket_code }}</div>
                                <x-status-badge :status="$t->status" class="mt-1" />
                            </div>
                            @if ($t->status === 'UNUSED')
                                <form action="{{ route('staff.tickets.reprint', $t) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-4 h-10 rounded-lg bg-primary-container text-on-primary-container text-xs font-bold">Cetak Ulang</button>
                                </form>
                            @else
                                <span class="text-xs text-on-surface-variant">Tidak dapat dicetak ulang</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.staff>
