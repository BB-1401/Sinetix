<x-layouts.admin title="Editor Denah — {{ $studio->name }}">
    @push('head')
        @vite(['resources/js/seatmap.js', 'resources/js/seat-editor.js'])
    @endpush

    <div class="flex flex-wrap items-center justify-between gap-3 bg-surface-container rounded-xl border border-white/10 px-5 py-3.5">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.studios.index') }}" class="text-on-surface-variant hover:text-on-surface">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-bold text-on-surface">{{ $studio->name }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full bg-primary-container/25 border border-primary/40 text-primary text-xs font-semibold whitespace-nowrap">{{ $studio->typeLabel() }}</span>
                    <span class="text-xs text-on-surface-variant tabular-nums">v{{ $studio->layout_version }}</span>
                </div>
                <p id="seat-editor-summary" class="text-xs text-on-surface-variant tabular-nums">Memuat kapasitas...</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg overflow-hidden border border-outline-variant text-xs font-semibold">
                <button type="button" data-editor-mode="edit" class="px-3 h-9 bg-primary-container text-on-primary-container">Edit</button>
                <button type="button" data-editor-mode="preview-desktop" class="px-3 h-9 bg-surface-container-high text-on-surface-variant">Pratinjau Desktop</button>
                <button type="button" data-editor-mode="preview-mobile" class="px-3 h-9 bg-surface-container-high text-on-surface-variant">Mobile 390</button>
            </div>
            <button type="button" id="btn-reset-template" {{ $isLocked ? 'disabled' : '' }} class="px-3 h-9 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-semibold disabled:opacity-40">
                Reset ke Template {{ $studio->typeLabel() }}
            </button>
            <button type="button" id="btn-save-layout" {{ $isLocked ? 'disabled' : '' }} class="px-4 h-9 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold hover:brightness-110 disabled:opacity-40">
                Simpan Denah
            </button>
        </div>
    </div>

    @if ($isLocked)
        <div class="rounded-xl bg-secondary/15 border border-secondary/50 px-4 py-3 text-sm text-secondary flex items-center gap-2">
            <span class="material-symbols-outlined">lock</span>
            <span><strong>Layout dan tipe terkunci (hanya-baca):</strong> ada booking aktif pada jadwal mendatang di studio ini (ADM-09).</span>
        </div>
    @endif

    <div id="seat-editor-errors" class="hidden rounded-xl bg-error-container/60 border border-error/50 px-4 py-3 text-sm text-on-error-container space-y-1"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8">
            <div id="seat-editor-canvas"></div>
            <p class="text-xs text-on-surface-variant mt-2">
                Tip: Klik kursi mana saja pada mode Edit untuk menandainya sebagai <strong>Tidak tersedia (rusak/nonaktif)</strong> (ADM-08).
            </p>
        </div>

        <aside class="lg:col-span-4 space-y-5">
            {{-- Properti Layout --}}
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
                <h2 class="text-sm font-bold text-on-surface">Properti Template {{ $studio->typeLabel() }}</h2>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Baris ({{ $ranges['min_rows'] }}–{{ $ranges['max_rows'] }})</label>
                        <input id="prop-rows" type="number" value="{{ count($layout['rows']) }}" {{ $isLocked ? 'disabled' : '' }} class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Kursi/Baris ({{ $ranges['min_cols'] }}–{{ $ranges['max_cols'] }})</label>
                        <input id="prop-cols" type="number" value="{{ $layout['gridCols'] }}" {{ $isLocked ? 'disabled' : '' }} class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Lorong Vertikal (setelah kolom ke-)</label>
                    <input id="prop-aisles-v" type="text" value="{{ implode(', ', $layout['aislesV'] ?? []) }}" {{ $isLocked ? 'disabled' : '' }} placeholder="Mis. 6 atau 5, 17" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
                </div>

                @if ($studio->studio_type === 'IMAX')
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Lorong Silang Horizontal (setelah baris ke-)</label>
                        <input id="prop-aisles-h" type="text" value="{{ implode(', ', $layout['aislesH'] ?? []) }}" {{ $isLocked ? 'disabled' : '' }} placeholder="Mis. 7 (setelah baris G)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
                    </div>
                @endif
            </div>

            {{-- Ganti Tipe Studio (ADM-07C dengan re-auth) --}}
            <div class="rounded-xl bg-surface-container border border-secondary/40 p-5 space-y-3">
                <h2 class="text-sm font-bold text-secondary">Ganti Tipe Studio (ADM-07C)</h2>
                <p class="text-xs text-on-surface-variant">Mengganti tipe akan mereset denah ke template standar tipe baru. Kursi nonaktif tidak dibawa.</p>
                <form action="{{ route('admin.api.studios.type', $studio) }}" method="POST" class="space-y-3">
                    @csrf
                    <select name="studio_type" {{ $isLocked ? 'disabled' : '' }} class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <option value="REGULAR" @selected($studio->studio_type === 'REGULAR')>Reguler (10×12 · 120 kursi)</option>
                        <option value="PREMIERE" @selected($studio->studio_type === 'PREMIERE')>Premiere (6×8 Recliner · 48 kursi)</option>
                        <option value="IMAX" @selected($studio->studio_type === 'IMAX')>IMAX (14 baris + Prime · 282 kursi)</option>
                    </select>
                    <input name="reason" required {{ $isLocked ? 'disabled' : '' }} placeholder="Alasan penggantian tipe" class="w-full h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
                    <input name="password" type="password" required {{ $isLocked ? 'disabled' : '' }} placeholder="Konfirmasi kata sandi Admin" class="w-full h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
                    <button type="submit" {{ $isLocked ? 'disabled' : '' }} class="w-full h-9 rounded-lg bg-secondary/20 border border-secondary text-secondary text-xs font-bold disabled:opacity-40">
                        Ganti Tipe &amp; Reset Denah
                    </button>
                </form>
            </div>
        </aside>
    </div>

    @push('scripts')
        <script type="module">
            window.initSeatEditor({
                layout: @json($layout),
                defaultTemplate: @json($defaultTemplate),
                inactiveLabels: @json($inactiveLabels),
                ranges: @json($ranges),
                isLocked: @json($isLocked),
                saveUrl: @json(route('admin.api.studios.layout.put', $studio)),
                csrfToken: document.querySelector('meta[name="csrf-token"]').content,
            });
        </script>
    @endpush
</x-layouts.admin>
