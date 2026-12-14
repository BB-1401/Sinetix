<x-layouts.admin title="Dasbor">
    {{-- 6 Metric Cards (ADM-01) --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
        @php
            $cards = [
                ['label' => 'Tiket Terjual Bersih', 'val' => number_format($ticketsSoldNet), 'sub' => 'Hari ini', 'accent' => 'text-on-surface'],
                ['label' => 'Pendapatan Tiket', 'val' => 'Rp' . number_format($ticketRevenue, 0, ',', '.'), 'sub' => 'Hari ini', 'accent' => 'text-primary'],
                ['label' => 'Biaya Layanan', 'val' => 'Rp' . number_format($serviceFeeRevenue, 0, ',', '.'), 'sub' => 'Hari ini', 'accent' => 'text-primary'],
                ['label' => 'Refund / Biaya Batal', 'val' => 'Rp' . number_format($refundTotal, 0, ',', '.'), 'sub' => 'Batal: Rp' . number_format($cancellationFeeTotal, 0, ',', '.'), 'accent' => 'text-tertiary'],
                ['label' => 'Okupansi Rata-rata', 'val' => $avgOccupancy . '%', 'sub' => $todayShowtimes->count() . ' jadwal', 'accent' => 'text-secondary'],
                ['label' => 'Rasio Masuk/Terjual', 'val' => $checkInRatio . '%', 'sub' => 'Validasi pintu', 'accent' => 'text-emerald-400'],
            ];
        @endphp
        @foreach ($cards as $c)
            <div class="rounded-xl bg-surface-container border border-white/10 p-4 space-y-1">
                <div class="text-xs text-on-surface-variant">{{ $c['label'] }}</div>
                <div class="text-xl font-bold tabular-nums {{ $c['accent'] }}">{{ $c['val'] }}</div>
                <div class="text-[11px] text-outline">{{ $c['sub'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Row 2: 7-day Trend + Perlu Perhatian Panel (ADM-02, ADM-03) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <section class="lg:col-span-8 rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-on-surface">Tren Pendapatan 7 Hari Terakhir</h2>
                <a href="{{ route('admin.reports.index') }}" class="text-xs text-primary hover:underline">Buka Laporan →</a>
            </div>
            @php $maxRev = max(1, collect($trend)->max('revenue')); @endphp
            <div class="grid grid-cols-7 gap-3 items-end h-44 pt-4">
                @foreach ($trend as $t)
                    @php $pct = max(6, round(($t['revenue'] / $maxRev) * 100)); @endphp
                    <div class="flex flex-col items-center gap-1.5 h-full justify-end">
                        <span class="text-[10px] text-on-surface-variant tabular-nums">{{ $t['revenue'] > 0 ? number_format($t['revenue'] / 1000, 0) . 'k' : '0' }}</span>
                        <div class="w-full rounded-t-lg bg-primary-container/85 hover:bg-primary-container transition" style="height: {{ $pct }}%;"></div>
                        <span class="text-[11px] text-on-surface-variant">{{ $t['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="lg:col-span-4 rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
            <h2 class="text-base font-bold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary">notifications_active</span>
                <span>Perlu Perhatian</span>
            </h2>
            <ul class="space-y-2 text-xs">
                <li class="flex items-center justify-between p-2.5 rounded-lg bg-surface-container-low">
                    <span>Refund tunai menunggu &gt; 30 mnt</span>
                    <span class="px-2 py-0.5 rounded-full font-bold tabular-nums {{ $alerts['pending_cash_refunds'] > 0 ? 'bg-secondary/20 text-secondary' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $alerts['pending_cash_refunds'] }}</span>
                </li>
                <li class="flex items-center justify-between p-2.5 rounded-lg bg-surface-container-low">
                    <span>Booking loket mendekati batas lunas</span>
                    <span class="px-2 py-0.5 rounded-full font-bold tabular-nums {{ $alerts['counter_near_deadline'] > 0 ? 'bg-secondary/20 text-secondary' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $alerts['counter_near_deadline'] }}</span>
                </li>
                <li class="flex items-center justify-between p-2.5 rounded-lg bg-surface-container-low">
                    <span>Shift belum ditutup &gt; 12 jam</span>
                    <span class="px-2 py-0.5 rounded-full font-bold tabular-nums {{ $alerts['overdue_shifts'] > 0 ? 'bg-error-container text-on-error-container' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $alerts['overdue_shifts'] }}</span>
                </li>
                <li class="flex items-center justify-between p-2.5 rounded-lg bg-surface-container-low">
                    <span>Selisih kas perlu verifikasi</span>
                    <a href="{{ route('admin.shifts.index') }}" class="px-2 py-0.5 rounded-full font-bold tabular-nums {{ $alerts['variance_shifts'] > 0 ? 'bg-error-container text-on-error-container' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $alerts['variance_shifts'] }}</a>
                </li>
                <li class="flex items-center justify-between p-2.5 rounded-lg bg-surface-container-low">
                    <span>Jadwal okupansi &ge; 90%</span>
                    <span class="px-2 py-0.5 rounded-full font-bold tabular-nums {{ $alerts['high_occupancy'] > 0 ? 'bg-primary-container/30 text-primary' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $alerts['high_occupancy'] }}</span>
                </li>
            </ul>
        </section>
    </div>

    {{-- Row 3: Today Showtimes & Recent Transactions --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <section class="lg:col-span-7 rounded-xl bg-surface-container border border-white/10 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-outline-variant/40 flex items-center justify-between">
                <h2 class="text-sm font-bold text-on-surface">Jadwal Hari Ini</h2>
                <a href="{{ route('admin.showtimes.index') }}" class="text-xs text-primary hover:underline">Kelola jadwal</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left tabular-nums">
                    <thead class="bg-surface-container-high text-on-surface-variant">
                        <tr>
                            <th class="px-4 py-2.5">Jam</th>
                            <th class="px-4 py-2.5">Film &amp; Studio</th>
                            <th class="px-4 py-2.5 text-right">Terjual/Kap</th>
                            <th class="px-4 py-2.5 text-right">Masuk</th>
                            <th class="px-4 py-2.5">Denah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @forelse ($todayShowtimes as $st)
                            <tr class="hover:bg-surface-container-highest/40">
                                <td class="px-4 py-2.5 font-semibold">{{ $st->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-on-surface">{{ $st->film->title }}</div>
                                    <div class="text-[11px] text-on-surface-variant">{{ $st->studio->name }} ({{ $st->studio->typeLabel() }})</div>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ $st->sold }} / {{ $st->capacity }}</td>
                                <td class="px-4 py-2.5 text-right text-emerald-400">{{ $st->checked_in }}</td>
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('admin.showtimes.seatmap', $st) }}" class="text-primary hover:underline">Pantau</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-on-surface-variant">Tidak ada jadwal hari ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lg:col-span-5 rounded-xl bg-surface-container border border-white/10 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-outline-variant/40 flex items-center justify-between">
                <h2 class="text-sm font-bold text-on-surface">Transaksi Terbaru</h2>
                <a href="{{ route('admin.transactions.index') }}" class="text-xs text-primary hover:underline">Semua transaksi</a>
            </div>
            <div class="divide-y divide-outline-variant/40">
                @forelse ($recentBookings as $b)
                    <a href="{{ route('admin.transactions.show', $b->booking_code) }}" class="flex items-center justify-between px-4 py-3 hover:bg-surface-container-highest/40 text-xs">
                        <div>
                            <div class="font-bold text-primary tabular-nums">{{ $b->booking_code }} <span class="text-on-surface-variant font-normal">({{ $b->channel }})</span></div>
                            <div class="text-on-surface">{{ $b->showtime->film->title }}</div>
                        </div>
                        <div class="text-right space-y-1">
                            <div class="font-bold tabular-nums">Rp{{ number_format($b->total_amount, 0, ',', '.') }}</div>
                            <x-status-badge :status="$b->status" />
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-center text-xs text-on-surface-variant">Belum ada transaksi.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.admin>
