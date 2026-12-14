<x-layouts.admin title="Daftar Transaksi">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Cari kode booking (SNX-...)" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm tabular-nums">
        <select name="channel" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm">
            <option value="">Semua Kanal</option>
            <option value="ONLINE" @selected(request('channel') === 'ONLINE')>Online</option>
            <option value="COUNTER" @selected(request('channel') === 'COUNTER')>Loket (Counter)</option>
            <option value="WALKIN" @selected(request('channel') === 'WALKIN')>Walk-in</option>
        </select>
        <select name="status" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm">
            <option value="">Semua Status</option>
            @foreach (['PENDING', 'CONFIRMED', 'PARTIALLY_REFUNDED', 'USED', 'EXPIRED', 'CANCELLED', 'REFUNDED'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-9 px-4 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold">Filter</button>
    </form>

    <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <table class="w-full text-xs text-left tabular-nums">
            <thead class="bg-surface-container-high text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Kode Booking</th>
                    <th class="px-4 py-3">Pemesan</th>
                    <th class="px-4 py-3">Film &amp; Jadwal</th>
                    <th class="px-4 py-3">Kursi</th>
                    <th class="px-4 py-3">Kanal</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse ($bookings as $b)
                    <tr class="hover:bg-surface-container-highest/30">
                        <td class="px-4 py-3 font-bold"><a href="{{ route('admin.transactions.show', $b->booking_code) }}" class="text-primary hover:underline">{{ $b->booking_code }}</a></td>
                        <td class="px-4 py-3">{{ $b->customerDisplayName(true) }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-on-surface">{{ $b->showtime->film->title }}</div>
                            <div class="text-on-surface-variant">{{ $b->showtime->studio->name }} · {{ $b->showtime->starts_at->timezone('Asia/Jakarta')->format('d M H:i') }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $b->bookingSeats->pluck('seat.label')->join(', ') }}</td>
                        <td class="px-4 py-3">{{ $b->channel }}</td>
                        <td class="px-4 py-3 text-right font-semibold">Rp{{ number_format($b->total_amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$b->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-on-surface-variant">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $bookings->links() }}
</x-layouts.admin>
