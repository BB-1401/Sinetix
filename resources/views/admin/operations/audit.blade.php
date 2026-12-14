<x-layouts.admin title="Audit Log">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex gap-2">
            <input name="action" value="{{ request('action') }}" placeholder="Filter aksi (mis. OVERRIDE, PRICING)" class="h-9 w-64 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
            <button type="submit" class="h-9 px-4 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold">Filter</button>
        </form>
        <span class="text-xs text-on-surface-variant">Catatan bersifat baca-saja (tidak dapat diubah/dihapus). Retensi 12 bulan (ADM-34).</span>
    </div>

    <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <table class="w-full text-xs text-left tabular-nums">
            <thead class="bg-surface-container-high text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Waktu (WIB)</th>
                    <th class="px-4 py-3">Aktor</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Ringkasan &amp; Diff</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-on-surface">{{ $log->actor?->name ?? 'Sistem' }}</div>
                            <div class="text-[11px] text-on-surface-variant">{{ $log->actor_role ?? 'SYSTEM' }}</div>
                        </td>
                        <td class="px-4 py-3 font-semibold text-primary">{{ $log->action }}</td>
                        <td class="px-4 py-3 space-y-1">
                            <div class="text-on-surface">{{ $log->summary }}</div>
                            @if ($log->reason)<div class="text-[11px] text-secondary">Alasan: {{ $log->reason }}</div>@endif
                            @if ($log->old_values || $log->new_values)
                                <div class="grid grid-cols-2 gap-2 pt-1 text-[11px] text-on-surface-variant">
                                    @if ($log->old_values)<div class="p-1.5 rounded bg-surface-container-lowest"><strong>Sebelum:</strong> {{ json_encode($log->old_values) }}</div>@endif
                                    @if ($log->new_values)<div class="p-1.5 rounded bg-surface-container-lowest"><strong>Sesudah:</strong> {{ json_encode($log->new_values) }}</div>@endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-on-surface-variant">Belum ada catatan audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layouts.admin>
