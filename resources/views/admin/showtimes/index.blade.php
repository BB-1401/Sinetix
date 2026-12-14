<x-layouts.admin title="Jadwal Tayang">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="tanggal" type="date" value="{{ request('tanggal') }}" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
            <select name="studio_id" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                <option value="">Semua Studio</option>
                @foreach ($studios as $s)
                    <option value="{{ $s->id }}" @selected(request('studio_id') == $s->id)>{{ $s->name }} ({{ $s->typeLabel() }})</option>
                @endforeach
            </select>
            <select name="status" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                <option value="">Semua Status</option>
                <option value="ACTIVE" @selected(request('status') === 'ACTIVE')>Aktif</option>
                <option value="CANCELLED" @selected(request('status') === 'CANCELLED')>Dibatalkan</option>
                <option value="FINISHED" @selected(request('status') === 'FINISHED')>Selesai</option>
            </select>
            <button type="submit" class="h-9 px-3.5 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-semibold">Filter</button>
        </form>
        <a href="{{ route('admin.showtimes.create') }}" class="h-9 px-4 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-lg">add</span>
            <span>Buat Jadwal</span>
        </a>
    </div>

    <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <table class="w-full text-sm text-left tabular-nums">
            <thead class="bg-surface-container-high text-xs text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Tanggal &amp; Jam (WIB)</th>
                    <th class="px-4 py-3">Film</th>
                    <th class="px-4 py-3">Studio</th>
                    <th class="px-4 py-3 text-right">Harga</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @foreach ($showtimes as $st)
                    <tr class="hover:bg-surface-container-highest/30">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-on-surface">{{ $st->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }}</div>
                            <div class="text-[11px] text-on-surface-variant">s/d {{ $st->ends_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</div>
                        </td>
                        <td class="px-4 py-3 font-medium text-on-surface">{{ $st->film->title }}</td>
                        <td class="px-4 py-3 text-xs">{{ $st->studio->name }} ({{ $st->studio->typeLabel() }})</td>
                        <td class="px-4 py-3 text-right font-semibold text-primary">Rp{{ number_format($st->base_price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$st->status" /></td>
                        <td class="px-4 py-3 text-right space-x-3 text-xs">
                            <a href="{{ route('admin.showtimes.seatmap', $st) }}" class="text-primary hover:underline font-semibold">Denah Real-Time</a>
                            @if ($st->status === 'ACTIVE')
                                <a href="{{ route('admin.cancellations.index', ['showtime_id' => $st->id]) }}" class="text-error hover:underline">Batalkan</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $showtimes->links() }}
</x-layouts.admin>
