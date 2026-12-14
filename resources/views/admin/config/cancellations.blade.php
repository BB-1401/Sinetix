<x-layouts.admin title="Pembatalan Jadwal oleh Bioskop">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-5 rounded-xl bg-surface-container border border-white/10 p-5 space-y-3">
            <h2 class="text-sm font-bold text-on-surface">Langkah 1: Pilih Jadwal Aktif</h2>
            <div class="divide-y divide-outline-variant/40 max-h-[480px] overflow-y-auto">
                @forelse ($activeShowtimes as $st)
                    <a href="{{ route('admin.cancellations.index', ['showtime_id' => $st->id]) }}" class="block py-3 px-2 rounded-lg hover:bg-surface-container-highest/40 {{ $selectedShowtime?->id === $st->id ? 'bg-primary-container/20 border border-primary/40' : '' }}">
                        <div class="font-semibold text-sm text-on-surface">{{ $st->film->title }}</div>
                        <div class="text-xs text-on-surface-variant tabular-nums">
                            {{ $st->studio->name }} ({{ $st->studio->typeLabel() }}) • {{ $st->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB
                        </div>
                    </a>
                @empty
                    <p class="py-6 text-center text-xs text-on-surface-variant">Tidak ada jadwal aktif.</p>
                @endforelse
            </div>
        </section>

        <section class="lg:col-span-7 space-y-4">
            @if ($selectedShowtime && $impact)
                <div class="rounded-xl bg-surface-container border border-error/50 p-6 space-y-5">
                    <div>
                        <h2 class="text-base font-bold text-on-surface">Langkah 2 &amp; 3: Tinjau Dampak &amp; Konfirmasi Pembatalan</h2>
                        <p class="text-xs text-on-surface-variant">{{ $selectedShowtime->film->title }} • {{ $selectedShowtime->studio->name }} • {{ $selectedShowtime->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center tabular-nums">
                        <div class="p-3 rounded-lg bg-surface-container-low"><div class="text-[11px] text-on-surface-variant">Booking</div><div class="text-xl font-bold">{{ $impact['total_bookings'] }}</div></div>
                        <div class="p-3 rounded-lg bg-surface-container-low"><div class="text-[11px] text-on-surface-variant">Kursi</div><div class="text-xl font-bold">{{ $impact['total_seats'] }}</div></div>
                        <div class="p-3 rounded-lg bg-surface-container-low"><div class="text-[11px] text-on-surface-variant">Online / Loket</div><div class="text-sm font-bold mt-1">{{ $impact['online_count'] }} / {{ $impact['counter_count'] }}</div></div>
                        <div class="p-3 rounded-lg bg-surface-container-low"><div class="text-[11px] text-on-surface-variant">Estimasi Refund 100%</div><div class="text-sm font-bold text-error mt-1">Rp{{ number_format($impact['estimated_refund'], 0, ',', '.') }}</div></div>
                    </div>

                    <form action="{{ route('admin.cancellations.execute', $selectedShowtime) }}" method="POST" class="space-y-3 pt-3 border-t border-outline-variant/40">
                        @csrf
                        <div>
                            <label class="block text-xs text-on-surface-variant mb-1">Alasan Pembatalan</label>
                            <select name="reason" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm">
                                <option value="Gangguan teknis proyektor / audio">Gangguan teknis proyektor / audio</option>
                                <option value="Keadaan darurat operasional">Keadaan darurat operasional</option>
                                <option value="Perubahan jadwal distribusi film">Perubahan jadwal distribusi film</option>
                            </select>
                        </div>
                        <input name="note" placeholder="Catatan tambahan (opsional)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                        <label class="flex items-center gap-2 text-xs text-on-surface cursor-pointer">
                            <input type="checkbox" name="confirm_irreversible" value="1" required class="rounded border-outline-variant bg-surface-container-lowest">
                            <span>Saya memahami pembatalan jadwal tidak dapat dibatalkan dan akan memproses refund 100% tiket + 100% biaya layanan.</span>
                        </label>
                        <input name="password" type="password" required placeholder="Konfirmasi kata sandi Admin (re-auth)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                        <button type="submit" class="w-full h-11 rounded-lg bg-error-container text-on-error-container border border-error font-bold hover:brightness-110">
                            Batalkan Jadwal dan Proses Refund 100%
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-xl bg-surface-container border border-white/10 p-10 text-center text-sm text-on-surface-variant">
                    Pilih salah satu jadwal aktif di sebelah kiri untuk meninjau dampak pembatalan.
                </div>
            @endif

            @if ($history->isNotEmpty())
                <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
                    <div class="px-5 py-3 border-b border-outline-variant/40 text-sm font-bold text-on-surface">Riwayat Job Pembatalan Jadwal</div>
                    <table class="w-full text-xs text-left tabular-nums">
                        <thead class="bg-surface-container-high text-on-surface-variant">
                            <tr>
                                <th class="px-4 py-2.5">Batch</th>
                                <th class="px-4 py-2.5">Jadwal</th>
                                <th class="px-4 py-2.5 text-right">Booking</th>
                                <th class="px-4 py-2.5 text-right">Total Refund</th>
                                <th class="px-4 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/40">
                            @foreach ($history as $h)
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-primary">{{ $h->batch_id }}</td>
                                    <td class="px-4 py-2.5">{{ $h->showtime?->film?->title }} ({{ $h->showtime?->studio?->name }})</td>
                                    <td class="px-4 py-2.5 text-right">{{ $h->affected_bookings }}</td>
                                    <td class="px-4 py-2.5 text-right">Rp{{ number_format($h->total_refund, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-emerald-400">{{ $h->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.admin>
