<x-layouts.staff title="Beranda Petugas">
    {{-- Quick Action Shortcuts --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @if (auth()->user()->canValidate())
            <a href="{{ route('staff.validate.index') }}" class="h-20 px-6 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-between font-bold text-lg hover:brightness-110">
                <span>Pindai Tiket</span>
                <span class="material-symbols-outlined text-3xl">qr_code_scanner</span>
            </a>
        @endif
        @if (auth()->user()->canCashier())
            <a href="{{ route('staff.walkin.index') }}" class="h-20 px-6 rounded-xl bg-surface-container border-2 border-primary/50 text-on-surface flex items-center justify-between font-bold text-lg hover:bg-surface-container-high">
                <span>Jual Tiket Walk-in</span>
                <span class="material-symbols-outlined text-3xl text-primary">confirmation_number</span>
            </a>
            <a href="{{ route('staff.counter.pay') }}" class="h-20 px-6 rounded-xl bg-surface-container border border-tertiary/50 text-tertiary flex items-center justify-between font-bold text-lg hover:bg-surface-container-high">
                <span>Bayar di Loket</span>
                <span class="material-symbols-outlined text-3xl">payments</span>
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left: Today Showtimes --}}
        <section class="lg:col-span-7 space-y-3">
            <h2 class="text-lg font-bold text-on-surface">Jadwal Hari Ini</h2>
            <div class="space-y-3">
                @forelse ($todayShowtimes as $st)
                    <div class="rounded-xl bg-surface-container border border-white/10 p-4 flex items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-lg font-bold tabular-nums text-primary">{{ $st->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</span>
                                <span class="px-2 py-0.5 rounded bg-surface-container-high text-xs font-semibold">{{ $st->studio->name }} · {{ $st->studio->typeLabel() }}</span>
                                @if ($st->door_open)
                                    <span class="px-2 py-0.5 rounded bg-success text-white text-[11px] font-bold">Pintu Dibuka</span>
                                @endif
                            </div>
                            <div class="font-bold text-on-surface">{{ $st->film->title }}</div>
                        </div>
                        <div class="text-right text-xs tabular-nums space-y-1">
                            <div>Terjual: <strong class="text-on-surface">{{ $st->sold }} / {{ $st->capacity }}</strong></div>
                            <div>Masuk: <strong class="text-emerald-400">{{ $st->checked_in }} / {{ $st->sold }}</strong></div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl bg-surface-container border border-white/10 p-6 text-center text-sm text-on-surface-variant">Tidak ada jadwal aktif hari ini.</div>
                @endforelse
            </div>
        </section>

        {{-- Right: Task Queues (Counter Pay & Cash Refunds) --}}
        <section class="lg:col-span-5 space-y-5">
            @if (auth()->user()->canCashier())
                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
                    <h2 class="text-base font-bold text-tertiary">Bayar di Loket Menunggu ({{ $pendingCounter->count() }})</h2>
                    @forelse ($pendingCounter as $b)
                        <div class="p-3 rounded-lg bg-surface-container-low flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-base text-on-surface tabular-nums">{{ $b->booking_code }}</div>
                                <div class="text-xs text-on-surface-variant">{{ $b->showtime->film->title }} • Batas {{ $b->pay_deadline_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB</div>
                            </div>
                            <a href="{{ route('staff.counter.pay', ['kode' => $b->booking_code]) }}" class="px-4 h-10 rounded-lg bg-primary-container text-on-primary-container text-xs font-bold flex items-center">Buka</a>
                        </div>
                    @empty
                        <p class="text-xs text-on-surface-variant">Tidak ada antrean bayar di loket.</p>
                    @endforelse
                </div>

                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
                    <h2 class="text-base font-bold text-secondary">Refund Tunai Menunggu ({{ $pendingRefunds->count() }})</h2>
                    @forelse ($pendingRefunds as $r)
                        <div class="p-3 rounded-lg bg-surface-container-low flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-on-surface tabular-nums">{{ $r->booking->booking_code }} · Kursi {{ $r->ticket?->seat?->label }}</div>
                                <div class="text-xs text-tertiary font-semibold tabular-nums">Rp{{ number_format($r->refund_amount, 0, ',', '.') }}</div>
                            </div>
                            <a href="{{ route('staff.refunds.index', ['refund_id' => $r->id]) }}" class="px-4 h-10 rounded-lg bg-secondary/20 border border-secondary text-secondary text-xs font-bold flex items-center">Proses</a>
                        </div>
                    @empty
                        <p class="text-xs text-on-surface-variant">Tidak ada antrean refund tunai.</p>
                    @endforelse
                </div>
            @endif
        </section>
    </div>
</x-layouts.staff>
