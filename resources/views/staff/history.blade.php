<x-layouts.staff title="Riwayat Transaksi Kasir">
    <h1 class="text-2xl font-bold text-on-surface">Riwayat Transaksi Kasir Hari Ini (PT-12)</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <section class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
            <div class="px-5 py-3 border-b border-outline-variant/40 font-bold text-sm text-emerald-400">Pembayaran Tunai Diterima ({{ $payments->count() }})</div>
            <table class="w-full text-xs text-left tabular-nums">
                <thead class="bg-surface-container-high text-on-surface-variant">
                    <tr><th class="px-4 py-2.5">Jam</th><th class="px-4 py-2.5">Booking</th><th class="px-4 py-2.5 text-right">Jumlah</th><th class="px-4 py-2.5">Cetak</th></tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @forelse ($payments as $p)
                        <tr>
                            <td class="px-4 py-2.5">{{ $p->paid_at?->timezone('Asia/Jakarta')->format('H:i') }}</td>
                            <td class="px-4 py-2.5 font-bold">{{ $p->booking->booking_code }} ({{ $p->booking->channel }})</td>
                            <td class="px-4 py-2.5 text-right text-emerald-400 font-semibold">Rp{{ number_format($p->amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5"><a href="{{ route('staff.tickets.print', $p->booking->booking_code) }}" class="text-primary underline">Tiket</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-on-surface-variant">Belum ada transaksi hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
            <div class="px-5 py-3 border-b border-outline-variant/40 font-bold text-sm text-tertiary">Refund Tunai Diserahkan ({{ $refunds->count() }})</div>
            <table class="w-full text-xs text-left tabular-nums">
                <thead class="bg-surface-container-high text-on-surface-variant">
                    <tr><th class="px-4 py-2.5">Jam</th><th class="px-4 py-2.5">Booking</th><th class="px-4 py-2.5 text-right">Jumlah</th></tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @forelse ($refunds as $r)
                        <tr>
                            <td class="px-4 py-2.5">{{ $r->processed_at?->timezone('Asia/Jakarta')->format('H:i') }}</td>
                            <td class="px-4 py-2.5 font-bold">{{ $r->booking->booking_code }}</td>
                            <td class="px-4 py-2.5 text-right text-tertiary font-semibold">Rp{{ number_format($r->refund_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-on-surface-variant">Belum ada refund tunai hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-layouts.staff>
