<x-layouts.staff title="Penjualan Langsung (Walk-in)">
    @push('head')
        @vite(['resources/js/seatmap.js'])
    @endpush

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-on-surface">Penjualan Langsung / Walk-in (PT-07)</h1>
                <p class="text-xs text-on-surface-variant">Denah kursi mengikuti tipe studio jadwal yang dipilih (Reguler, Premiere, atau IMAX).</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <select name="showtime_id" onchange="this.form.submit()" class="h-11 px-3 rounded-xl bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    @foreach ($showtimes as $st)
                        <option value="{{ $st->id }}" @selected($selectedShowtime?->id === $st->id)>
                            {{ $st->starts_at->timezone('Asia/Jakarta')->format('d M H:i') }} — {{ $st->film->title }} ({{ $st->studio->name }} · {{ $st->studio->typeLabel() }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if (!$selectedShowtime)
            <div class="rounded-xl bg-surface-container border border-white/10 p-8 text-center text-sm text-on-surface-variant">
                Belum ada jadwal aktif yang dapat dijual saat ini.
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left: Unified SeatMap (Desktop Staff size) --}}
                <div class="lg:col-span-8 space-y-3">
                    <div id="walkin-toast" class="hidden px-4 py-3 rounded-xl bg-secondary/20 border border-secondary text-secondary text-sm"></div>
                    <div id="walkin-seatmap"></div>
                </div>

                {{-- Right: Order, S&K, Cash Pad --}}
                <aside class="lg:col-span-4 rounded-xl bg-surface-container border border-white/15 p-5 space-y-4">
                    <div>
                        <div class="text-xs text-primary font-bold">{{ $selectedShowtime->studio->name }} • {{ $selectedShowtime->studio->typeLabel() }}</div>
                        <h2 class="font-bold text-on-surface">{{ $selectedShowtime->film->title }}</h2>
                        <div class="text-xs text-on-surface-variant tabular-nums">
                            {{ $selectedShowtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB • Rp{{ number_format($selectedShowtime->base_price, 0, ',', '.') }} / kursi
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-3 border-t border-outline-variant/40 text-xs tabular-nums">
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Kursi terpilih</span>
                            <strong id="wk-seats-label" class="text-primary">—</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Subtotal Tiket</span>
                            <span id="wk-subtotal">Rp0</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Biaya Layanan</span>
                            <span id="wk-fee">Rp0</span>
                        </div>
                        <div class="flex justify-between text-lg font-bold text-on-surface pt-2 border-t border-outline-variant/40">
                            <span>Total</span>
                            <span id="wk-total" class="text-primary">Rp0</span>
                        </div>
                    </div>

                    {{-- Step 2->3 Hold Button --}}
                    <button type="button" id="btn-walkin-hold" disabled class="w-full h-12 rounded-xl bg-primary-container text-on-primary-container font-bold disabled:opacity-40">
                        Kunci Kursi &amp; Lanjut Bayar Tunai
                    </button>

                    {{-- Step 3 & 4: Customer Info, S&K Checkbox, Cash Payment (unlocked after hold) --}}
                    <form action="{{ route('staff.api.walkin.confirm') }}" method="POST" id="walkin-pay-form" class="hidden space-y-3 pt-3 border-t border-primary/40">
                        @csrf
                        <input type="hidden" name="booking_code" id="wk-booking-code">
                        <div class="rounded-lg bg-secondary/15 border border-secondary/50 px-3 py-2 text-xs text-secondary font-semibold tabular-nums">
                            Kursi dikunci (<span id="wk-code-display"></span>). Selesaikan pembayaran dalam 10 menit.
                        </div>
                        <input name="walkin_name" placeholder="Nama pemesan (opsional)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                        <input name="walkin_email" type="email" placeholder="Email untuk e-ticket (opsional)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">

                        <label class="flex items-start gap-2.5 text-xs text-on-surface cursor-pointer p-2.5 rounded-lg bg-surface-container-low border border-outline-variant">
                            <input type="checkbox" name="terms_conveyed" value="1" required class="mt-0.5 w-5 h-5 rounded">
                            <span>S&amp;K pembatalan dan refund telah disampaikan kepada pelanggan (PTG-20)</span>
                        </label>

                        <div>
                            <label class="block text-xs text-on-surface-variant mb-1">Uang Diterima (Rp)</label>
                            <input name="cash_received" id="wk-cash-input" type="number" required class="w-full h-12 px-3 rounded-xl bg-surface-container-lowest border border-outline-variant text-xl font-bold text-tertiary tabular-nums">
                            <div class="text-xs text-tertiary font-bold mt-1 tabular-nums" id="wk-change-display">Kembalian: Rp0</div>
                        </div>

                        <button type="submit" class="w-full h-14 rounded-xl bg-success text-white font-bold text-base hover:brightness-110">
                            Konfirmasi &amp; Cetak Tiket
                        </button>
                    </form>
                </aside>
            </div>
        @endif
    </div>

    @if ($selectedShowtime)
        @push('scripts')
            <script type="module">
                const basePrice = {{ (int) $selectedShowtime->base_price }};
                const serviceFee = {{ (int) $serviceFee }};
                const maxSeats = {{ (int) $maxSeats }};
                const showtimeId = {{ (int) $selectedShowtime->id }};
                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                const fmt = (n) => 'Rp' + Number(n).toLocaleString('id-ID');

                let selected = [];
                let heldTotal = 0;

                const btnHold = document.getElementById('btn-walkin-hold');
                const payForm = document.getElementById('walkin-pay-form');
                const cashInput = document.getElementById('wk-cash-input');
                const toast = document.getElementById('walkin-toast');

                const map = new window.SinetixSeatMap('#walkin-seatmap', {
                    mode: 'select',
                    portal: 'staff',
                    maxSeats,
                    pollUrl: @json(route('api.seatmap', $selectedShowtime)),
                    pollIntervalMs: 4000,
                    onToast: (msg) => {
                        toast.textContent = msg;
                        toast.classList.remove('hidden');
                        setTimeout(() => toast.classList.add('hidden'), 4000);
                    },
                    onSelectionChange: (seats) => {
                        selected = seats;
                        const qty = seats.length;
                        document.getElementById('wk-seats-label').textContent = qty ? seats.map((s) => s.label).join(', ') : '—';
                        document.getElementById('wk-subtotal').textContent = fmt(qty * basePrice);
                        document.getElementById('wk-fee').textContent = fmt(qty * serviceFee);
                        document.getElementById('wk-total').textContent = fmt(qty * (basePrice + serviceFee));
                        btnHold.disabled = qty === 0;
                    },
                });

                btnHold.addEventListener('click', async () => {
                    if (!selected.length) return;
                    btnHold.disabled = true;
                    btnHold.textContent = 'Mengunci kursi...';
                    const res = await fetch(@json(route('staff.api.walkin.hold')), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ showtime_id: showtimeId, seat_ids: selected.map((s) => s.id) }),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        toast.textContent = data.message || 'Gagal mengunci kursi.';
                        toast.classList.remove('hidden');
                        btnHold.disabled = false;
                        btnHold.textContent = 'Kunci Kursi & Lanjut Bayar Tunai';
                        map.fetchAndRender();
                        return;
                    }
                    heldTotal = data.total_amount;
                    document.getElementById('wk-booking-code').value = data.booking_code;
                    document.getElementById('wk-code-display').textContent = data.booking_code;
                    cashInput.value = heldTotal;
                    cashInput.min = heldTotal;
                    payForm.classList.remove('hidden');
                    btnHold.classList.add('hidden');
                    map.fetchAndRender();
                });

                cashInput.addEventListener('input', () => {
                    const diff = Number(cashInput.value || 0) - heldTotal;
                    document.getElementById('wk-change-display').textContent = diff >= 0 ? `Kembalian: ${fmt(diff)}` : 'Uang kurang';
                });
            </script>
        @endpush
    @endif
</x-layouts.staff>
