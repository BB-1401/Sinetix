<x-layouts.customer title="Batalkan & Refund — {{ $booking->booking_code }}">
    <div class="max-w-[900px] mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div>
            <a href="{{ route('orders.show', $booking->booking_code) }}" class="text-xs text-primary hover:underline inline-flex items-center gap-1 mb-1">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Kembali ke Detail Pesanan
            </a>
            <h1 class="text-2xl font-bold text-on-surface">Batalkan Kursi &amp; Pengembalian Dana</h1>
            <p class="text-sm text-on-surface-variant mt-1">
                {{ $booking->showtime->film->title }} • {{ $booking->showtime->studio->name }} • {{ $booking->showtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('D, d M Y · H:i') }} WIB
            </p>
        </div>

        {{-- Refund Tier Bar --}}
        <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-on-surface">Jenjang Pengembalian Dana (berdasarkan jam server WIB)</span>
                <button type="button" @click="termsOpen = true" class="text-primary underline">Lihat S&amp;K Lengkap</button>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs tabular-nums">
                @php
                    $h = $preview['hours_until_show'] ?? 0;
                    $tiers = $preview['tiers'] ?? ['gt_24h' => 75, 'between_3_24h' => 50, 'lt_3h' => 25];
                @endphp
                <div class="p-3 rounded-lg border {{ $h > 24 ? 'bg-primary-container/20 border-primary text-primary font-bold' : 'bg-surface-container-low border-outline-variant/40 text-on-surface-variant' }}">
                    <div>&gt; 24 jam</div>
                    <div class="text-lg font-bold mt-0.5">{{ $tiers['gt_24h'] }}%</div>
                </div>
                <div class="p-3 rounded-lg border {{ $h >= 3 && $h <= 24 ? 'bg-primary-container/20 border-primary text-primary font-bold' : 'bg-surface-container-low border-outline-variant/40 text-on-surface-variant' }}">
                    <div>3–24 jam</div>
                    <div class="text-lg font-bold mt-0.5">{{ $tiers['between_3_24h'] }}%</div>
                </div>
                <div class="p-3 rounded-lg border {{ $h > 0 && $h < 3 ? 'bg-secondary/20 border-secondary text-secondary font-bold' : 'bg-surface-container-low border-outline-variant/40 text-on-surface-variant' }}">
                    <div>&lt; 3 jam</div>
                    <div class="text-lg font-bold mt-0.5">{{ $tiers['lt_3h'] }}%</div>
                </div>
            </div>
        </div>

        @if (!$preview['eligible'])
            <div class="rounded-xl bg-error-container/50 border border-error/50 p-5 text-sm text-on-error-container">
                {{ $preview['reason'] ?? 'Tidak ada tiket yang dapat dibatalkan.' }}
            </div>
        @else
            <form action="{{ route('orders.cancel.submit', $booking->booking_code) }}" method="POST" class="space-y-5" onsubmit="return confirm('Konfirmasi pembatalan kursi terpilih? QR kursi yang dibatalkan akan langsung hangus.')">
                @csrf

                {{-- Select Seats --}}
                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
                    <h2 class="text-sm font-bold text-on-surface">1. Pilih Kursi yang Akan Dibatalkan</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach ($unusedTickets as $t)
                            <label class="flex items-center gap-2.5 p-3 rounded-lg bg-surface-container-high border border-outline-variant cursor-pointer hover:border-primary">
                                <input type="checkbox" name="ticket_ids[]" value="{{ $t->id }}" checked class="rounded border-outline-variant bg-surface-container-lowest">
                                <div>
                                    <div class="font-bold text-on-surface tabular-nums">Kursi {{ $t->seat->label }}</div>
                                    <div class="text-[11px] text-on-surface-variant tabular-nums">{{ $t->ticket_code }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Calculation Preview Table --}}
                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
                    <h2 class="text-sm font-bold text-on-surface">2. Pratinjau Hitungan Refund ({{ $preview['percentage'] }}% — {{ $preview['tier_label'] }})</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left tabular-nums">
                            <thead class="bg-surface-container-high text-xs text-on-surface-variant">
                                <tr>
                                    <th class="px-3 py-2">Kursi</th>
                                    <th class="px-3 py-2 text-right">Harga Tiket</th>
                                    <th class="px-3 py-2 text-right">Dana Kembali</th>
                                    <th class="px-3 py-2 text-right">Biaya Batal</th>
                                    <th class="px-3 py-2 text-right">Biaya Layanan Ditahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/40">
                                @foreach ($preview['items'] as $item)
                                    <tr>
                                        <td class="px-3 py-2.5 font-semibold text-on-surface">{{ $item['seat_label'] }}</td>
                                        <td class="px-3 py-2.5 text-right">Rp{{ number_format($item['ticket_price'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right text-emerald-400 font-semibold">Rp{{ number_format($item['refund_amount'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right text-on-surface-variant">Rp{{ number_format($item['cancellation_fee'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right text-on-surface-variant">Rp{{ number_format($item['service_fee_retained'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-outline-variant font-bold">
                                <tr>
                                    <td colspan="2" class="px-3 py-3 text-on-surface">Estimasi Total Dana Kembali (semua kursi di atas)</td>
                                    <td class="px-3 py-3 text-right text-primary text-base">Rp{{ number_format($preview['total_refund'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right text-on-surface-variant">Rp{{ number_format($preview['total_cancellation_fee'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right text-on-surface-variant">Rp{{ number_format($preview['total_service_fee_retained'], 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- Reason & Submit --}}
                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
                    <div>
                        <label for="reason" class="block text-xs font-medium text-on-surface-variant mb-1.5">Alasan Pembatalan</label>
                        <select id="reason" name="reason" required class="w-full h-11 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                            <option value="Perubahan jadwal pribadi">Perubahan jadwal pribadi</option>
                            <option value="Salah memilih kursi atau jam tayang">Salah memilih kursi atau jam tayang</option>
                            <option value="Berhalangan hadir">Berhalangan hadir</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full sm:w-auto px-6 h-12 rounded-lg bg-error-container text-on-error-container border border-error/50 font-semibold hover:brightness-110">
                        Konfirmasi Pembatalan Kursi
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-layouts.customer>
