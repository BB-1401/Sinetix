<x-layouts.customer title="Pilih Kursi — {{ $showtime->film->title }}" :minimalHeader="true" :step="1" :backUrl="route('film.show', $showtime->film_id)">
    @push('head')
        @vite(['resources/js/seatmap.js'])
    @endpush

    <x-slot:headerRight>
        <span class="px-2.5 py-1 rounded-full bg-surface-container-high border border-outline-variant text-xs font-semibold text-primary">
            {{ $showtime->studio->typeLabel() }}
        </span>
    </x-slot:headerRight>

    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6" id="seat-selection-root">
        {{-- Toast Banner --}}
        <div id="seat-toast" class="hidden mb-4 px-4 py-3 rounded-xl bg-secondary/15 border border-secondary/50 text-secondary text-sm flex items-center gap-2" role="alert" aria-live="assertive">
            <span class="material-symbols-outlined">info</span>
            <span id="seat-toast-text"></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left: Dynamic Studio SeatMap --}}
            <div class="lg:col-span-8 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-surface-container rounded-xl border border-white/10 px-4 py-3">
                    <div>
                        <h1 class="font-bold text-on-surface">{{ $showtime->film->title }}</h1>
                        <p class="text-xs text-on-surface-variant tabular-nums">
                            {{ $showtime->studio->name }} ({{ $showtime->studio->typeLabel() }}) • {{ $showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
                        </p>
                    </div>
                    <span class="text-xs text-emerald-400 flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Sinkron real-time
                    </span>
                </div>

                <div id="customer-seatmap">
                    <div class="rounded-xl bg-surface-container-lowest border border-outline-variant/40 p-10 text-center text-sm text-on-surface-variant">
                        Memuat denah kursi {{ $showtime->studio->typeLabel() }}...
                    </div>
                </div>
            </div>

            {{-- Right: Sticky Order Summary Panel (Desktop + Mobile Sheet) --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-20 rounded-xl bg-surface-container border border-white/10 p-5 space-y-5">
                <div class="flex items-center gap-3 pb-4 border-b border-outline-variant/40">
                    <img src="{{ $showtime->film->posterUrl() }}" alt="{{ $showtime->film->title }}" class="w-12 h-16 rounded-lg object-cover bg-surface-container-lowest shrink-0">
                    <div class="min-w-0">
                        <h2 class="font-bold text-on-surface truncate">{{ $showtime->film->title }}</h2>
                        <p class="text-xs text-on-surface-variant">{{ $showtime->studio->name }} · {{ $showtime->studio->typeLabel() }}</p>
                        <p class="text-xs text-primary font-semibold tabular-nums mt-0.5">Rp{{ number_format($showtime->base_price, 0, ',', '.') }} / kursi</p>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-on-surface-variant">
                        <span>Kursi terpilih</span>
                        <span class="tabular-nums" id="selected-count">0 / {{ $maxSeats }}</span>
                    </div>
                    <div id="selected-chips" class="flex flex-wrap gap-1.5 min-h-[34px]">
                        <span class="text-xs text-outline">Ketuk kursi tersedia pada denah.</span>
                    </div>
                </div>

                <div class="space-y-2 pt-3 border-t border-outline-variant/40 text-sm tabular-nums">
                    <div class="flex justify-between text-on-surface-variant">
                        <span>Tiket (<span id="sum-qty">0</span> × Rp{{ number_format($showtime->base_price, 0, ',', '.') }})</span>
                        <span id="sum-subtotal">Rp0</span>
                    </div>
                    <div class="flex justify-between text-on-surface-variant">
                        <span>Biaya layanan (<span id="sum-fee-qty">0</span> × Rp{{ number_format($serviceFee, 0, ',', '.') }})</span>
                        <span id="sum-fee">Rp0</span>
                    </div>
                    <div class="flex justify-between text-base font-bold text-on-surface pt-2 border-t border-outline-variant/40">
                        <span>Total</span>
                        <span class="text-primary" id="sum-total">Rp0</span>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-proceed-hold"
                    disabled
                    class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110 disabled:opacity-40 disabled:cursor-not-allowed transition"
                >
                    Lanjut ke Pembayaran
                </button>
                <p class="text-[11px] text-on-surface-variant text-center">
                    Kursi akan dikunci sementara selama 10 menit setelah Anda melanjutkan.
                </p>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script type="module">
            const basePrice = {{ (int) $showtime->base_price }};
            const serviceFee = {{ (int) $serviceFee }};
            const maxSeats = {{ (int) $maxSeats }};
            const pollUrl = @json(route('api.seatmap', $showtime));
            const holdUrl = @json(route('api.seats.hold', $showtime));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            const fmt = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
            const toastEl = document.getElementById('seat-toast');
            const toastText = document.getElementById('seat-toast-text');
            let toastTimeout = null;

            function showToast(msg) {
                toastText.textContent = msg;
                toastEl.classList.remove('hidden');
                clearTimeout(toastTimeout);
                toastTimeout = setTimeout(() => toastEl.classList.add('hidden'), 5000);
            }

            let selectedSeats = [];
            const btnProceed = document.getElementById('btn-proceed-hold');

            function updateSummary(seats) {
                selectedSeats = seats;
                const qty = seats.length;
                document.getElementById('selected-count').textContent = `${qty} / ${maxSeats}`;
                document.getElementById('sum-qty').textContent = qty;
                document.getElementById('sum-fee-qty').textContent = qty;
                document.getElementById('sum-subtotal').textContent = fmt(qty * basePrice);
                document.getElementById('sum-fee').textContent = fmt(qty * serviceFee);
                document.getElementById('sum-total').textContent = fmt(qty * (basePrice + serviceFee));

                const chipsEl = document.getElementById('selected-chips');
                if (qty === 0) {
                    chipsEl.innerHTML = '<span class="text-xs text-outline">Ketuk kursi tersedia pada denah.</span>';
                    btnProceed.disabled = true;
                } else {
                    chipsEl.innerHTML = seats.map((s) => `
                        <button type="button" data-remove-seat="${s.id}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold tabular-nums hover:brightness-110">
                            <span>${s.label}</span>
                            <span class="material-symbols-outlined text-[14px]">close</span>
                        </button>
                    `).join('');
                    chipsEl.querySelectorAll('[data-remove-seat]').forEach((b) => {
                        b.addEventListener('click', () => map.deselectSeat(Number(b.getAttribute('data-remove-seat'))));
                    });
                    btnProceed.disabled = false;
                }
            }

            const map = new window.SinetixSeatMap('#customer-seatmap', {
                mode: 'select',
                portal: 'customer',
                maxSeats,
                pollUrl,
                pollIntervalMs: 4000,
                onSelectionChange: updateSummary,
                onToast: showToast,
            });

            btnProceed.addEventListener('click', async () => {
                if (!selectedSeats.length) return;
                btnProceed.disabled = true;
                btnProceed.textContent = 'Mengunci kursi...';

                try {
                    const res = await fetch(holdUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ seat_ids: selectedSeats.map((s) => s.id) }),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        showToast(data.message || 'Gagal mengunci kursi.');
                        map.fetchAndRender();
                        btnProceed.disabled = false;
                        btnProceed.textContent = 'Lanjut ke Pembayaran';
                        return;
                    }
                    window.location.href = data.redirectUrl;
                } catch (err) {
                    showToast('Koneksi terputus. Coba lagi.');
                    btnProceed.disabled = false;
                    btnProceed.textContent = 'Lanjut ke Pembayaran';
                }
            });
        </script>
    @endpush
</x-layouts.customer>
