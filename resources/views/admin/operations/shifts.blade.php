<x-layouts.admin title="Verifikasi Shift Kasir">
    <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <table class="w-full text-xs text-left tabular-nums">
            <thead class="bg-surface-container-high text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Shift &amp; Petugas</th>
                    <th class="px-4 py-3 text-right">Modal Awal</th>
                    <th class="px-4 py-3 text-right">Kas Diharapkan</th>
                    <th class="px-4 py-3 text-right">Kas Fisik</th>
                    <th class="px-4 py-3 text-right">Selisih</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Verifikasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse ($shifts as $sh)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-bold text-on-surface">#{{ $sh->id }} · {{ $sh->staff->name }}</div>
                            <div class="text-on-surface-variant">{{ $sh->opened_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                            @if ($sh->note)<div class="text-[11px] text-secondary mt-0.5">Catatan: {{ $sh->note }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-right">Rp{{ number_format($sh->opening_cash, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-tertiary font-semibold">Rp{{ number_format($sh->expected_cash, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">{{ $sh->closing_cash !== null ? 'Rp' . number_format($sh->closing_cash, 0, ',', '.') : '—' }}</td>
                        <td class="px-4 py-3 text-right font-bold {{ ($sh->variance ?? 0) !== 0 ? 'text-error' : 'text-emerald-400' }}">
                            {{ $sh->variance !== null ? 'Rp' . number_format($sh->variance, 0, ',', '.') : '—' }}
                        </td>
                        <td class="px-4 py-3"><x-status-badge :status="$sh->status" /></td>
                        <td class="px-4 py-3 text-right">
                            @if (in_array($sh->status, ['CLOSED', 'FOLLOW_UP'], true))
                                <form action="{{ route('admin.shifts.verify', $sh) }}" method="POST" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <input name="verify_note" placeholder="Catatan" class="h-8 w-28 px-2 rounded bg-surface-container-lowest border border-outline-variant text-[11px]">
                                    <button type="submit" name="status" value="VERIFIED" class="px-2.5 h-8 rounded bg-success text-white font-semibold">Verifikasi</button>
                                    <button type="submit" name="status" value="FOLLOW_UP" class="px-2.5 h-8 rounded bg-error-container text-on-error-container font-semibold">Tindak Lanjut</button>
                                </form>
                            @else
                                <span class="text-on-surface-variant">{{ $sh->verifier?->name ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-on-surface-variant">Belum ada shift kasir tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $shifts->links() }}
</x-layouts.admin>
