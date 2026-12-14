<x-layouts.admin title="Denah Real-Time — {{ $showtime->film->title }}">
    @push('head')
        @vite(['resources/js/seatmap.js'])
    @endpush

    <div class="flex flex-wrap items-center justify-between gap-3 bg-surface-container rounded-xl border border-white/10 px-5 py-3.5">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base font-bold text-on-surface">{{ $showtime->film->title }}</h1>
                <span class="px-2 py-0.5 rounded bg-primary-container/25 border border-primary/40 text-primary text-xs font-semibold">{{ $showtime->studio->name }} · {{ $showtime->studio->typeLabel() }}</span>
            </div>
            <p class="text-xs text-on-surface-variant tabular-nums">
                {{ $showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }}–{{ $showtime->ends_at->timezone('Asia/Jakarta')->format('H:i') }} WIB (Baca-saja · BR-12)
            </p>
        </div>
        <div class="flex items-center gap-3 text-xs">
            <span class="text-emerald-400 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Sinkron real-time (<span id="rt-clock">--:--:--</span>)
            </span>
            <button type="button" id="btn-refresh-rt" class="px-3 h-8 rounded-lg bg-surface-container-high border border-outline-variant font-semibold">Segarkan</button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 tabular-nums">
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Total Kapasitas</div>
            <div class="text-2xl font-bold text-on-surface" id="cnt-total">0</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Tersedia</div>
            <div class="text-2xl font-bold text-emerald-400" id="cnt-available">0</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Ditahan Sementara</div>
            <div class="text-2xl font-bold text-secondary" id="cnt-held">0</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Sudah Dipesan</div>
            <div class="text-2xl font-bold text-primary" id="cnt-booked">0</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8" id="admin-rt-seatmap"></div>
        <aside class="lg:col-span-4 space-y-4">
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2 text-xs" id="seat-detail-card">
                <h2 class="text-sm font-bold text-on-surface">Detail Kursi Terpilih</h2>
                <p class="text-on-surface-variant">Klik salah satu kursi di denah untuk melihat status dan kode booking (data pemesan ter-masking sesuai BR-21).</p>
            </div>
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2.5 text-xs">
                <h2 class="text-sm font-bold text-on-surface">Log Sinkronisasi</h2>
                <ul id="rt-log-list" class="space-y-1.5 text-on-surface-variant tabular-nums">
                    <li>Memuat log...</li>
                </ul>
            </div>
        </aside>
    </div>

    @push('scripts')
        <script type="module">
            const pollUrl = @json(route('admin.api.showtimes.seatmap', $showtime));
            const detailCard = document.getElementById('seat-detail-card');

            const map = new window.SinetixSeatMap('#admin-rt-seatmap', {
                mode: 'readonly',
                portal: 'admin',
                pollUrl,
                pollIntervalMs: 4000,
                onDataUpdate: (data) => {
                    document.getElementById('cnt-total').textContent = data.counts.total;
                    document.getElementById('cnt-available').textContent = data.counts.available;
                    document.getElementById('cnt-held').textContent = data.counts.held;
                    document.getElementById('cnt-booked').textContent = data.counts.booked;
                    document.getElementById('rt-clock').textContent = data.serverTime;

                    const logList = document.getElementById('rt-log-list');
                    if (!data.logs.length) {
                        logList.innerHTML = '<li>Belum ada aktivitas kursi pada jadwal ini.</li>';
                    } else {
                        logList.innerHTML = data.logs.map((l) => `
                            <li class="flex justify-between py-1 border-b border-outline-variant/30">
                                <span>Kursi <strong>${l.seat}</strong> → ${l.status} ${l.booking_code ? `(${l.booking_code})` : ''}</span>
                                <span>${l.time}</span>
                            </li>
                        `).join('');
                    }
                },
                onSeatClick: (seat) => {
                    detailCard.innerHTML = `
                        <h2 class="text-sm font-bold text-on-surface">Kursi ${seat.label} (${seat.seat_zone})</h2>
                        <div class="space-y-1.5 pt-2">
                            <div class="flex justify-between"><span class="text-on-surface-variant">Status</span><strong class="text-on-surface">${seat.status}</strong></div>
                            <div class="flex justify-between"><span class="text-on-surface-variant">Pemesan (masked)</span><span>${seat.customer_masked || '—'}</span></div>
                            <div class="flex justify-between"><span class="text-on-surface-variant">Kode Booking</span>${seat.booking_code ? `<a href="/admin/transaksi/${seat.booking_code}" class="text-primary underline font-semibold">${seat.booking_code}</a>` : '—'}</div>
                            <div class="flex justify-between"><span class="text-on-surface-variant">Status Tiket</span><span>${seat.ticket_status || '—'}</span></div>
                        </div>
                    `;
                },
            });

            document.getElementById('btn-refresh-rt').addEventListener('click', () => map.fetchAndRender());
        </script>
    @endpush
</x-layouts.admin>
