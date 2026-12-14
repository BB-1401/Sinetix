<x-layouts.customer title="Konfirmasi & Pembayaran — Sinetix" :minimalHeader="true" :step="2" :backUrl="route('seats.select', $booking->showtime_id)">
    <x-slot:headerRight>
        <div
            x-data="{
                remaining: Math.max(0, Math.floor((new Date('{{ $booking->hold_expires_at?->toIso8601String() }}') - new Date()) / 1000)),
                init() {
                    setInterval(() => {
                        if (this.remaining > 0) this.remaining--;
                    }, 1000);
                },
                formatted() {
                    const m = String(Math.floor(this.remaining / 60)).padStart(2, '0');
                    const s = String(this.remaining % 60).padStart(2, '0');
                    return `${m}:${s}`;
                }
            }"
            class="px-3 py-1.5 rounded-full border text-xs font-bold tabular-nums flex items-center gap-1.5"
            :class="remaining < 120 ? 'bg-error-container/60 border-error text-on-error-container' : 'bg-secondary/15 border-secondary/50 text-secondary'"
        >
            <span class="material-symbols-outlined text-sm">schedule</span>
            <span>Sisa <span x-text="formatted()"></span></span>
        </div>
    </x-slot:headerRight>

    <div
        class="max-w-[1040px] mx-auto px-4 sm:px-6 py-6 space-y-5"
        x-data="{
            method: 'VA',
            acceptTerms: false,
            acceptAge: false,
            cardNumber: '',
            copied: false,
            canSubmit() { return this.acceptTerms && this.acceptAge; },
            copyVa(val) {
                navigator.clipboard?.writeText(val);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
        }"
    >
        {{-- Simulation Banner --}}
        <div class="rounded-xl bg-primary-container/20 border border-primary/40 px-4 py-3 flex items-center gap-3 text-sm text-primary">
            <span class="material-symbols-outlined">science</span>
            <div>
                <strong>MODE SIMULASI LOKAL</strong> — tidak ada uang nyata yang diproses. Gunakan panel Alat Simulasi di bawah untuk menguji hasil berhasil atau gagal.
            </div>
        </div>

        <form action="{{ route('checkout.pay') }}" method="POST" id="checkout-form" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf
            <input type="hidden" name="booking_code" value="{{ $booking->booking_code }}">
            <input type="hidden" name="outcome" id="sim-outcome" value="SUCCESS">

            {{-- Left Column: Order Summary, Consents, Payment Methods --}}
            <div class="lg:col-span-7 space-y-5">
                {{-- Movie & Seats Summary --}}
                <section class="rounded-xl bg-surface-container border border-white/10 p-5 flex gap-4 items-center">
                    <img src="{{ $booking->showtime->film->posterUrl() }}" alt="{{ $booking->showtime->film->title }}" class="w-16 h-24 rounded-lg object-cover bg-surface-container-lowest shrink-0">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-secondary/15 text-secondary text-[11px] font-bold">{{ $booking->showtime->film->age_rating }}</span>
                            <span class="text-xs text-on-surface-variant tabular-nums">{{ $booking->booking_code }}</span>
                        </div>
                        <h1 class="text-lg font-bold text-on-surface">{{ $booking->showtime->film->title }}</h1>
                        <p class="text-xs text-on-surface-variant tabular-nums">
                            {{ $booking->showtime->studio->name }} ({{ $booking->showtime->studio->typeLabel() }}) • {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
                        </p>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @foreach ($booking->bookingSeats as $bs)
                                <span class="px-2 py-0.5 rounded bg-primary-container/25 border border-primary/40 text-primary text-xs font-semibold tabular-nums">{{ $bs->seat->label }}</span>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- Payment Method Selection --}}
                <section class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
                    <h2 class="text-base font-bold text-on-surface">Pilih Metode Pembayaran</h2>

                    @php
                        $methods = [
                            ['id' => 'VA', 'title' => 'Transfer Bank (Virtual Account)', 'desc' => 'Nomor VA simulasi 8808…', 'icon' => 'account_balance', 'enabled' => true],
                            ['id' => 'CARD', 'title' => 'Kartu Kredit / Debit (Simulasi)', 'desc' => 'Hanya 4 digit terakhir disimpan', 'icon' => 'credit_card', 'enabled' => true],
                            ['id' => 'QRIS', 'title' => 'E-Wallet / QRIS (Simulasi)', 'desc' => 'Scan QR instan mode lokal', 'icon' => 'qr_code_2', 'enabled' => true],
                            ['id' => 'COUNTER', 'title' => 'Bayar di Bioskop (Loket Tunai)', 'desc' => $counterEligible ? 'Kursi ditahan sampai batas lunas loket' : 'Tersedia hanya jika tayang ≥ 60 menit lagi', 'icon' => 'storefront', 'enabled' => $counterEligible],
                        ];
                    @endphp

                    <div class="space-y-2.5">
                        @foreach ($methods as $m)
                            <label
                                class="flex items-start gap-3 p-3.5 rounded-xl border transition {{ $m['enabled'] ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                                :class="method === '{{ $m['id'] }}' ? 'bg-primary-container/15 border-primary' : 'bg-surface-container-high/50 border-outline-variant/60 hover:border-outline'"
                            >
                                <input type="radio" name="method" value="{{ $m['id'] }}" x-model="method" {{ $m['enabled'] ? '' : 'disabled' }} class="mt-1 text-primary-container">
                                <span class="material-symbols-outlined text-primary mt-0.5">{{ $m['icon'] }}</span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold text-on-surface">{{ $m['title'] }}</div>
                                    <div class="text-xs text-on-surface-variant">{{ $m['desc'] }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    {{-- Dynamic Method Instruction Panel --}}
                    <div class="mt-3 rounded-xl bg-surface-container-lowest border border-outline-variant/50 p-4 text-xs text-on-surface-variant space-y-3">
                        <div x-show="method === 'VA'" class="space-y-2">
                            <p class="font-semibold text-on-surface">Nomor Virtual Account Sinetix (Simulasi)</p>
                            <div class="flex items-center justify-between gap-2 bg-surface-container px-3.5 py-2.5 rounded-lg border border-outline-variant">
                                <span class="text-base font-bold text-primary tabular-nums tracking-wider">{{ $vaPreview }}</span>
                                <button type="button" @click="copyVa('{{ $vaPreview }}')" class="text-xs px-2.5 py-1 rounded bg-surface-container-high text-on-surface hover:bg-surface-container-highest">
                                    <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                </button>
                            </div>
                        </div>

                        <div x-show="method === 'CARD'" class="space-y-3">
                            <p class="font-semibold text-on-surface">Kartu Simulasi (bukan kartu sungguhan)</p>
                            <input type="text" name="card_number" x-model="cardNumber" placeholder="4242 4242 4242 4242" maxlength="19" class="w-full h-10 px-3 rounded-lg bg-surface-container border border-outline-variant text-sm text-on-surface tabular-nums">
                            <div class="grid grid-cols-2 gap-3">
                                <input type="text" placeholder="MM/YY (12/28)" maxlength="5" class="h-10 px-3 rounded-lg bg-surface-container border border-outline-variant text-sm text-on-surface">
                                <input type="text" placeholder="CVV (123)" maxlength="4" class="h-10 px-3 rounded-lg bg-surface-container border border-outline-variant text-sm text-on-surface">
                            </div>
                            <p class="text-[11px] text-secondary">Catatan keamanan: hanya 4 digit terakhir kartu yang disimpan di sistem.</p>
                        </div>

                        <div x-show="method === 'QRIS'" class="flex items-center gap-4">
                            <div class="w-20 h-20 rounded-lg bg-white p-2 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-5xl text-black">qr_code_2</span>
                            </div>
                            <div class="space-y-1">
                                <p class="font-semibold text-on-surface">QRIS Simulasi Lokal</p>
                                <p>Tekan tombol konfirmasi atau gunakan panel Alat Simulasi untuk menyimulasikan pembayaran QRIS.</p>
                            </div>
                        </div>

                        <div x-show="method === 'COUNTER'" class="space-y-1.5">
                            <p class="font-semibold text-tertiary">Bayar Tunai di Loket Bioskop</p>
                            <p>Tunjukkan kode booking <strong class="text-on-surface tabular-nums">{{ $booking->booking_code }}</strong> ke kasir loket sebelum batas lunas (45 menit sebelum tayang atau maksimal 120 menit sejak pemesanan).</p>
                        </div>
                    </div>
                </section>

                {{-- Mandatory Consents (PL-07) --}}
                <section class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
                    <label class="flex items-start gap-3 text-sm text-on-surface cursor-pointer">
                        <input type="checkbox" name="accept_terms" value="1" x-model="acceptTerms" class="mt-1 rounded border-outline-variant bg-surface-container-lowest">
                        <span>
                            Saya setuju dengan
                            <button type="button" @click="termsOpen = true" class="text-primary underline font-semibold">Syarat dan Ketentuan pembatalan dan refund</button>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 text-sm text-on-surface cursor-pointer">
                        <input type="checkbox" name="accept_age" value="1" x-model="acceptAge" class="mt-1 rounded border-outline-variant bg-surface-container-lowest">
                        <span>Saya memahami rating usia film ini (<strong>{{ $booking->showtime->film->age_rating }}</strong>)</span>
                    </label>
                    @error('accept_terms')<p class="text-xs text-error">{{ $message }}</p>@enderror
                    @error('accept_age')<p class="text-xs text-error">{{ $message }}</p>@enderror
                </section>
            </div>

            {{-- Right Column: Price Breakdown + Submit + Simulation Tools --}}
            <aside class="lg:col-span-5 space-y-4 lg:sticky lg:top-20">
                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
                    <h2 class="text-base font-bold text-on-surface">Rincian Pembayaran</h2>
                    @php
                        $seatCount = $booking->bookingSeats->count();
                        $feePerSeat = $seatCount > 0 ? (int) ($booking->service_fee_total / $seatCount) : 0;
                    @endphp
                    <div class="space-y-2 text-sm tabular-nums">
                        <div class="flex justify-between text-on-surface-variant">
                            <span>Tiket ({{ $seatCount }} × Rp{{ number_format($booking->showtime->base_price, 0, ',', '.') }})</span>
                            <span class="text-on-surface">Rp{{ number_format($booking->ticket_subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-on-surface-variant">
                            <span>Biaya layanan ({{ $seatCount }} × Rp{{ number_format($feePerSeat, 0, ',', '.') }})</span>
                            <span class="text-on-surface">Rp{{ number_format($booking->service_fee_total, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-lg font-bold text-on-surface pt-3 border-t border-outline-variant/50">
                            <span>Total</span>
                            <span class="text-primary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="!canSubmit()"
                        onclick="document.getElementById('sim-outcome').value='SUCCESS'"
                        class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110 disabled:opacity-40 disabled:cursor-not-allowed transition"
                    >
                        <span x-text="method === 'COUNTER' ? 'Konfirmasi Bayar di Loket' : 'Konfirmasi dan Bayar'"></span>
                    </button>
                </div>

                {{-- Dashed Simulation Tool Panel (DESIGN-pelanggan PL-08) --}}
                <div x-show="method !== 'COUNTER'" class="rounded-xl border-2 border-dashed border-secondary/50 bg-surface-container-low p-4 space-y-3">
                    <div class="flex items-center gap-2 text-xs font-bold text-secondary uppercase tracking-wider">
                        <span class="material-symbols-outlined text-base">tune</span>
                        <span>Alat Simulasi Pembayaran</span>
                    </div>
                    <p class="text-xs text-on-surface-variant">Uji kedua skenario pembayaran online secara instan (centang kedua persetujuan dulu):</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <button
                            type="submit"
                            :disabled="!canSubmit()"
                            onclick="document.getElementById('sim-outcome').value='SUCCESS'"
                            class="h-10 px-3 rounded-lg bg-success text-white text-xs font-semibold hover:brightness-110 disabled:opacity-40"
                        >
                            Simulasikan Berhasil
                        </button>
                        <button
                            type="submit"
                            :disabled="!canSubmit()"
                            onclick="document.getElementById('sim-outcome').value='FAILED'"
                            class="h-10 px-3 rounded-lg bg-error-container text-on-error-container text-xs font-semibold hover:brightness-110 disabled:opacity-40"
                        >
                            Simulasikan Gagal
                        </button>
                    </div>
                </div>
            </aside>
        </form>
    </div>
</x-layouts.customer>
