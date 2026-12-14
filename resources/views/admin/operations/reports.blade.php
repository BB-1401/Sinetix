<x-layouts.admin title="Laporan & Ekspor">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="jenis" value="{{ $type }}">
            <input name="dari" type="date" value="{{ $from }}" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs tabular-nums">
            <span class="text-xs text-on-surface-variant">s/d</span>
            <input name="sampai" type="date" value="{{ $to }}" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs tabular-nums">
            <button type="submit" class="h-9 px-4 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold">Terapkan</button>
        </form>
        <a href="{{ route('admin.reports.export', ['dari' => $from, 'sampai' => $to]) }}" class="h-9 px-4 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-semibold inline-flex items-center gap-1.5 hover:bg-surface-container-highest">
            <span class="material-symbols-outlined text-base">download</span>
            <span>Ekspor CSV (Aman Formula)</span>
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 tabular-nums">
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Pendapatan Tiket</div>
            <div class="text-xl font-bold text-primary mt-1">Rp{{ number_format($summary['gross_ticket'], 0, ',', '.') }}</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Biaya Layanan</div>
            <div class="text-xl font-bold text-on-surface mt-1">Rp{{ number_format($summary['service_fee'], 0, ',', '.') }}</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Total Refund Diproses</div>
            <div class="text-xl font-bold text-tertiary mt-1">Rp{{ number_format($summary['total_refund'], 0, ',', '.') }}</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-4">
            <div class="text-xs text-on-surface-variant">Validasi Pintu (Valid / Tolak)</div>
            <div class="text-xl font-bold text-emerald-400 mt-1">{{ $summary['valid_count'] }} / <span class="text-error">{{ $summary['rejected_count'] }}</span></div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 tabular-nums">
        <div class="rounded-xl bg-surface-container border border-white/10 p-5">
            <div class="text-xs text-on-surface-variant">Kanal ONLINE</div>
            <div class="text-lg font-bold text-primary mt-1">Rp{{ number_format($summary['by_channel']['ONLINE'], 0, ',', '.') }}</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-5">
            <div class="text-xs text-on-surface-variant">Kanal LOKET (COUNTER)</div>
            <div class="text-lg font-bold text-tertiary mt-1">Rp{{ number_format($summary['by_channel']['COUNTER'], 0, ',', '.') }}</div>
        </div>
        <div class="rounded-xl bg-surface-container border border-white/10 p-5">
            <div class="text-xs text-on-surface-variant">Kanal WALK-IN</div>
            <div class="text-lg font-bold text-secondary mt-1">Rp{{ number_format($summary['by_channel']['WALKIN'], 0, ',', '.') }}</div>
        </div>
    </div>
</x-layouts.admin>
