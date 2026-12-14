<x-layouts.admin title="Studio dan Kursi">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($studios as $s)
                <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-on-surface">{{ $s->name }}</h2>
                            <span class="inline-flex items-center gap-1 mt-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-container/25 border border-primary/40 text-primary">
                                {{ $s->typeLabel() }}
                            </span>
                        </div>
                        @if ($s->locked)
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-secondary/15 border border-secondary/40 text-secondary text-[11px] font-semibold" title="Layout dan tipe terkunci: ada booking aktif pada jadwal mendatang">
                                <span class="material-symbols-outlined text-sm">lock</span> Terkunci
                            </span>
                        @endif
                    </div>

                    {{-- Miniature layout indicator --}}
                    <div class="rounded-lg bg-surface-container-lowest border border-outline-variant/40 p-3 text-center space-y-1.5">
                        <div class="h-1 mx-auto rounded-full bg-primary/60 {{ $s->studio_type === 'IMAX' ? 'w-11/12' : ($s->studio_type === 'PREMIERE' ? 'w-3/5' : 'w-4/5') }}"></div>
                        <div class="text-[11px] text-on-surface-variant tabular-nums">
                            @if ($s->studio_type === 'REGULAR')
                                10×12 · 1 lorong tengah · Kursi kotak
                            @elseif ($s->studio_type === 'PREMIERE')
                                6×8 · 1 lorong · Recliner 1,4×
                            @else
                                14 baris kipas · 2 lorong + silang · Zona Prime
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center text-xs tabular-nums">
                        <div class="rounded-lg bg-surface-container-low p-2">
                            <div class="text-on-surface-variant">Kapasitas</div>
                            <div class="font-bold text-on-surface">{{ $s->total_seats }}</div>
                        </div>
                        <div class="rounded-lg bg-surface-container-low p-2">
                            <div class="text-on-surface-variant">Nonaktif</div>
                            <div class="font-bold {{ $s->inactive_seats > 0 ? 'text-error' : 'text-on-surface' }}">{{ $s->inactive_seats }}</div>
                        </div>
                        <div class="rounded-lg bg-surface-container-low p-2">
                            <div class="text-on-surface-variant">Jadwal</div>
                            <div class="font-bold text-primary">{{ $s->upcoming_count }}</div>
                        </div>
                    </div>

                    <a href="{{ route('admin.studios.layout', $s) }}" class="w-full h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold flex items-center justify-center gap-1.5 hover:brightness-110">
                        <span class="material-symbols-outlined text-lg">grid_view</span>
                        <span>Buka Editor Denah (v{{ $s->layout_version }})</span>
                    </a>
                </div>
            @endforeach
        </div>

        <aside class="lg:col-span-4 rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
            <h2 class="text-base font-bold text-on-surface">Tambah Studio Baru</h2>
            <p class="text-xs text-on-surface-variant">Pilih tipe studio terlebih dahulu. Editor akan memuat template standar bioskop tipe tersebut.</p>
            <form action="{{ route('admin.studios.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Nama Studio</label>
                    <input name="name" required placeholder="Mis. Studio 4" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    @error('name')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Tipe Studio</label>
                    <select name="studio_type" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <option value="REGULAR">Reguler (10×12 · 120 kursi)</option>
                        <option value="PREMIERE">Premiere (6×8 Recliner · 48 kursi)</option>
                        <option value="IMAX">IMAX (14 baris Kipas + Prime · 282 kursi)</option>
                    </select>
                </div>
                <button type="submit" class="w-full h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Buat Studio &amp; Buka Editor</button>
            </form>
        </aside>
    </div>
</x-layouts.admin>
