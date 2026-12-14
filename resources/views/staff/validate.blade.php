<x-layouts.staff title="Validasi Tiket Pintu">
    <div class="space-y-5" x-data="doorValidator()" @keydown.window.f2.prevent="$refs.scanInput.focus()">
        {{-- Active Post Header & Check-in Counter --}}
        <div class="rounded-xl bg-surface-container border border-white/15 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs text-primary font-semibold">POS PINTU AKTIF • Tekan F2 untuk fokus kolom scan</div>
                <h1 class="text-xl font-bold text-on-surface">
                    {{ $studio->name }} ({{ $studio->typeLabel() }})
                    @if ($activeShowtime)
                        — {{ $activeShowtime->film->title }} ({{ $activeShowtime->starts_at->timezone('Asia/Jakarta')->format('H:i') }} WIB)
                    @endif
                </h1>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right tabular-nums">
                    <div class="text-xs text-on-surface-variant">Penghitung Masuk</div>
                    <div class="text-2xl font-bold text-emerald-400">Masuk <span x-text="usedCount"></span> / Terjual {{ $soldCount }}</div>
                </div>
                <a href="{{ route('staff.post.select') }}" class="px-3.5 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-semibold flex items-center">Ganti Pos</a>
            </div>
        </div>

        {{-- Scan Input (64px high, auto-focus per DESIGN-petugas §4) --}}
        <form @submit.prevent="submitCode()" class="flex gap-3">
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-primary text-3xl">qr_code_scanner</span>
                <input
                    x-ref="scanInput"
                    x-model="code"
                    type="text"
                    autofocus
                    required
                    placeholder="Pindai QR atau ketik kode tiket (TKT-...) / kode booking (SNX-...)"
                    class="w-full h-16 pl-14 pr-4 rounded-xl bg-surface-container-lowest border-2 border-primary/50 text-xl font-bold text-on-surface tabular-nums focus:border-primary"
                >
            </div>
            <button type="submit" class="px-8 h-16 rounded-xl bg-primary-container text-on-primary-container text-lg font-bold hover:brightness-110">
                Cek (Enter)
            </button>
        </form>

        {{-- Full-width Validation Result Panel (VALID Green #0E7C3A / DITOLAK Red #93000a) --}}
        <div x-show="result" x-cloak role="alert" aria-live="assertive">
            <template x-if="result?.result === 'VALID'">
                <div class="rounded-2xl bg-success text-white p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-5">
                        <span class="material-symbols-outlined text-7xl">check_circle</span>
                        <div>
                            <div class="text-5xl sm:text-6xl font-bold tracking-tight">VALID</div>
                            <div class="text-lg opacity-95 mt-1" x-text="`${result.film} • ${result.time} WIB • ${result.customer}`"></div>
                        </div>
                    </div>
                    <div class="text-center sm:text-right">
                        <div class="text-sm uppercase tracking-widest opacity-85" x-text="result.studio"></div>
                        <div class="text-6xl font-bold tabular-nums" x-text="`KURSI ${result.seat}`"></div>
                    </div>
                </div>
            </template>

            <template x-if="result?.result === 'REJECTED'">
                <div class="rounded-2xl bg-error-container text-on-error-container border-2 border-error p-8 space-y-4">
                    <div class="flex items-center gap-5">
                        <span class="material-symbols-outlined text-7xl text-error">cancel</span>
                        <div>
                            <div class="text-5xl sm:text-6xl font-bold tracking-tight">DITOLAK</div>
                            <div class="text-xl font-semibold mt-1" x-text="result.reason"></div>
                        </div>
                    </div>
                    <form action="{{ route('staff.incident.report') }}" method="POST" class="flex gap-2 pt-3 border-t border-error/30">
                        @csrf
                        <input type="hidden" name="ticket_code" :value="lastScanned">
                        <input name="note" required placeholder="Catatan kendala untuk Admin..." class="flex-1 h-10 px-3 rounded-lg bg-surface-container-lowest text-on-surface text-sm">
                        <button type="submit" class="px-4 h-10 rounded-lg bg-surface-container text-on-surface text-xs font-bold">Laporkan Masalah ke Admin</button>
                    </form>
                </div>
            </template>

            <template x-if="result?.result === 'BOOKING_LIST'">
                <div class="rounded-xl bg-surface-container border border-primary/50 p-5 space-y-3">
                    <div class="font-bold text-on-surface" x-text="`Booking ${result.booking_code} — ${result.film} (${result.studio})`"></div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <template x-for="t in result.tickets" :key="t.ticket_code">
                            <button type="button" @click="code = t.ticket_code; submitCode()" class="p-3 rounded-lg bg-surface-container-high border border-outline-variant text-left hover:border-primary">
                                <div class="text-lg font-bold text-primary tabular-nums" x-text="`Kursi ${t.seat}`"></div>
                                <div class="text-xs text-on-surface-variant tabular-nums" x-text="`${t.ticket_code} · ${t.status}`"></div>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- 50 Recent Scans History (PTG-12) --}}
        <section class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
            <div class="px-5 py-3 border-b border-outline-variant/40 text-sm font-bold text-on-surface">50 Pindai Terakhir Anda</div>
            <table class="w-full text-xs text-left tabular-nums">
                <thead class="bg-surface-container-high text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-2.5">Waktu WIB</th>
                        <th class="px-4 py-2.5">Kode / Kursi</th>
                        <th class="px-4 py-2.5">Hasil</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @forelse ($recentScans as $sc)
                        <tr>
                            <td class="px-4 py-2.5">{{ $sc->validated_at->timezone('Asia/Jakarta')->format('H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-semibold">{{ $sc->ticket_code_input }} {{ $sc->ticket?->seat ? '(' . $sc->ticket->seat->label . ')' : '' }}</td>
                            <td class="px-4 py-2.5 font-bold {{ $sc->result === 'VALID' ? 'text-emerald-400' : 'text-error' }}">{{ $sc->result }}</td>
                            <td class="px-4 py-2.5 text-on-surface-variant">{{ $sc->reason ?? 'Berhasil masuk' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-on-surface-variant">Belum ada riwayat pindai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    @push('scripts')
        <script>
            function doorValidator() {
                return {
                    code: '',
                    lastScanned: '',
                    result: null,
                    usedCount: {{ (int) $usedCount }},
                    async submitCode() {
                        const val = this.code.trim();
                        if (!val) return;
                        this.lastScanned = val;
                        this.code = '';
                        const res = await fetch(@json(route('staff.api.validate')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ ticketCode: val }),
                        });
                        const data = await res.json();
                        this.result = data;
                        if (data.result === 'VALID' && !data.deduplicated) {
                            this.usedCount++;
                        }
                        this.$refs.scanInput.focus();
                    },
                };
            }
        </script>
    @endpush
</x-layouts.staff>
