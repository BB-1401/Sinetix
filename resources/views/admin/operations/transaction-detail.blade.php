<x-layouts.admin title="Detail Transaksi {{ $booking->booking_code }}">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Left: Info & Tickets --}}
        <div class="lg:col-span-5 space-y-4">
            <section class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-primary tabular-nums">{{ $booking->booking_code }}</h2>
                    <x-status-badge :status="$booking->status" />
                </div>
                <div class="text-on-surface font-semibold">{{ $booking->showtime->film->title }}</div>
                <div class="text-on-surface-variant tabular-nums">{{ $booking->showtime->studio->name }} ({{ $booking->showtime->studio->typeLabel() }}) • {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB</div>
                <div class="text-on-surface-variant">Pemesan: <strong class="text-on-surface">{{ $booking->customerDisplayName() }}</strong> • Kanal: <strong>{{ $booking->channel }}</strong></div>
            </section>

            <section class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
                <div class="px-4 py-3 border-b border-outline-variant/40 text-xs font-bold">Tiket per Kursi</div>
                <table class="w-full text-xs text-left tabular-nums">
                    <thead class="bg-surface-container-high text-on-surface-variant">
                        <tr><th class="px-3 py-2">Kursi</th><th class="px-3 py-2">Kode Tiket</th><th class="px-3 py-2">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @foreach ($booking->tickets as $t)
                            <tr>
                                <td class="px-3 py-2 font-bold text-primary">{{ $t->seat->label }}</td>
                                <td class="px-3 py-2">{{ $t->ticket_code }}</td>
                                <td class="px-3 py-2"><x-status-badge :status="$t->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        {{-- Middle: Timeline --}}
        <section class="lg:col-span-3 rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
            <h2 class="text-sm font-bold text-on-surface">Lini Masa Kejadian</h2>
            <ol class="space-y-3 border-l border-outline-variant pl-3 text-xs">
                <li>
                    <div class="font-semibold text-on-surface">Pesanan Dibuat</div>
                    <div class="text-on-surface-variant tabular-nums">{{ $booking->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                </li>
                @if ($booking->confirmed_at)
                    <li>
                        <div class="font-semibold text-emerald-400">Pembayaran Lunas</div>
                        <div class="text-on-surface-variant tabular-nums">{{ $booking->confirmed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                    </li>
                @endif
                @foreach ($audits as $a)
                    <li>
                        <div class="font-semibold text-on-surface">{{ $a->summary }}</div>
                        <div class="text-[11px] text-on-surface-variant tabular-nums">{{ $a->created_at->timezone('Asia/Jakarta')->format('d M H:i') }} · {{ $a->actor?->name ?? 'Sistem' }}</div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Right: Payment Summary & Controlled Override (Purple Border #6A2C91 per DESIGN-admin §4) --}}
        <div class="lg:col-span-4 space-y-4">
            <section class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2 text-xs tabular-nums">
                <h2 class="text-sm font-bold text-on-surface mb-2">Ringkasan Pembayaran</h2>
                <div class="flex justify-between text-on-surface-variant"><span>Subtotal Tiket</span><span>Rp{{ number_format($booking->ticket_subtotal, 0, ',', '.') }}</span></div>
                <div class="flex justify-between text-on-surface-variant"><span>Biaya Layanan</span><span>Rp{{ number_format($booking->service_fee_total, 0, ',', '.') }}</span></div>
                <div class="flex justify-between font-bold text-sm text-primary pt-2 border-t border-outline-variant/40"><span>Total</span><span>Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span></div>
            </section>

            <section class="rounded-xl bg-surface-container border-2 border-override-border p-5 space-y-3">
                <div class="flex items-center gap-2 text-xs font-bold text-override-text">
                    <span class="material-symbols-outlined text-base">admin_panel_settings</span>
                    <span>Tindakan Override (ADM-26)</span>
                </div>
                <p class="text-[11px] text-on-surface-variant">Alasan dan kata sandi wajib diisi; setiap tindakan override tercatat di audit log.</p>
                <form action="{{ route('admin.transactions.override', $booking->booking_code) }}" method="POST" class="space-y-2.5">
                    @csrf
                    <select name="override_action" required class="w-full h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                        <option value="manual_validate">Validasi Manual Tiket (UNUSED → USED)</option>
                        <option value="revert_ticket_used">Kembalikan Tiket Salah Pindai (USED → UNUSED)</option>
                        <option value="cancel_pending_counter">Batalkan Booking Loket Menunggu Bayar</option>
                    </select>
                    @if ($booking->tickets->isNotEmpty())
                        <select name="ticket_id" class="w-full h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                            @foreach ($booking->tickets as $t)
                                <option value="{{ $t->id }}">Kursi {{ $t->seat->label }} ({{ $t->ticket_code }} · {{ $t->status }})</option>
                            @endforeach
                        </select>
                    @endif
                    <input name="reason" required placeholder="Alasan override (wajib)" class="w-full h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                    <input name="password" type="password" required placeholder="Kata sandi Admin (re-auth)" class="w-full h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                    <button type="submit" class="w-full h-9 rounded-lg bg-override-border text-override-text text-xs font-bold hover:brightness-110">Jalankan Override</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.admin>
