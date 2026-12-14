<x-layouts.admin title="Daftar Pelanggan">
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau telepon..." class="h-9 w-72 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm">
        <button type="submit" class="h-9 px-4 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold">Cari</button>
    </form>

    <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <table class="w-full text-xs text-left">
            <thead class="bg-surface-container-high text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email &amp; Telepon (Masked)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Pesanan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @foreach ($customers as $c)
                    @php $revealed = in_array($c->id, $revealedIds, true); @endphp
                    <tr>
                        <td class="px-4 py-3 font-semibold text-on-surface">{{ $c->name }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            <div>{{ $revealed ? $c->email : $c->maskedEmail() }}</div>
                            <div class="text-on-surface-variant">{{ $revealed ? $c->phone : $c->maskedPhone() }}</div>
                        </td>
                        <td class="px-4 py-3"><x-status-badge :status="$c->status" /></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $c->bookings_count }}</td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @if (!$revealed)
                                <form action="{{ route('admin.customers.reveal', $c) }}" method="POST" class="inline" onsubmit="return confirm('Pembukaan data pribadi pelanggan dicatat di audit log. Lanjutkan?')">
                                    @csrf
                                    <button type="submit" class="text-primary hover:underline font-semibold">Tampilkan PII</button>
                                </form>
                            @endif
                            <form action="{{ route('admin.customers.toggle', $c) }}" method="POST" class="inline" onsubmit="const r = prompt('Masukkan alasan ubah status akun:'); if (!r) return false; this.reason.value = r;">
                                @csrf
                                <input type="hidden" name="reason" value="">
                                <button type="submit" class="{{ $c->status === 'INACTIVE' ? 'text-emerald-400' : 'text-error' }} hover:underline">
                                    {{ $c->status === 'INACTIVE' ? 'Aktifkan' : 'Nonaktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</x-layouts.admin>
