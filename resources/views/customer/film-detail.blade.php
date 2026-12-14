<x-layouts.customer title="{{ $film->title }} — Sinetix">
    <div class="relative bg-surface-container-low border-b border-white/10 overflow-hidden">
        <img src="{{ $film->posterUrl() }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-20 blur-md scale-105">
        <div class="absolute inset-0 bg-gradient-to-t from-background via-background/85 to-background/60"></div>

        <div class="relative max-w-[1200px] mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row gap-6">
            <div class="w-36 sm:w-48 shrink-0 aspect-[2/3] rounded-xl overflow-hidden border border-white/15 bg-surface-container-lowest">
                <img src="{{ $film->posterUrl() }}" alt="{{ $film->title }}" class="w-full h-full object-cover">
            </div>
            <div class="flex-1 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-secondary/15 border border-secondary/40 text-secondary text-xs font-bold">{{ $film->age_rating }}</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container-high text-secondary text-xs font-semibold tabular-nums">
                        <span class="material-symbols-outlined text-sm filled">star</span>
                        {{ number_format($film->rating_score, 1) }}
                    </span>
                    <span class="text-xs text-on-surface-variant">{{ $film->duration_minutes }} menit • {{ $film->genre }}</span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-bold text-on-surface">{{ $film->title }}</h1>
                <p class="text-xs sm:text-sm text-on-surface-variant">
                    Bahasa: <span class="text-on-surface">{{ $film->language }}</span>
                    @if ($film->subtitle)
                        • Subtitle: <span class="text-on-surface">{{ $film->subtitle }}</span>
                    @endif
                </p>
                <p class="text-sm text-on-surface-variant leading-relaxed max-w-[68ch]">{{ $film->synopsis }}</p>
                @if ($film->trailer_url)
                    <div class="pt-1">
                        <a href="{{ $film->trailer_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm font-medium text-on-surface hover:bg-surface-container-highest">
                            <span class="material-symbols-outlined text-primary">play_circle</span>
                            <span>Putar trailer</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="text-xl font-bold text-on-surface">Jadwal Tayang</h2>
            <span class="text-xs text-on-surface-variant">Semua waktu dalam WIB (Asia/Jakarta)</span>
        </div>

        {{-- Date Tabs --}}
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            @foreach ($dates as $d)
                @php $active = $selectedDate === $d['value']; @endphp
                <a
                    href="{{ route('film.show', ['film' => $film->id, 'tanggal' => $d['value']]) }}"
                    class="shrink-0 px-4 py-2 rounded-lg border text-center transition {{ $active ? 'bg-primary-container border-primary text-on-primary-container font-semibold' : 'bg-surface-container-high border-outline-variant text-on-surface-variant hover:text-on-surface' }}"
                >
                    <div class="text-[11px] opacity-85">{{ $d['day'] }}</div>
                    <div class="text-xs font-semibold tabular-nums">{{ $d['date'] }}</div>
                </a>
            @endforeach
        </div>

        @if ($groupedShowtimes->isEmpty())
            <div class="rounded-xl bg-surface-container border border-outline-variant/60 p-8 text-center space-y-2">
                <span class="material-symbols-outlined text-3xl text-outline">event_busy</span>
                <p class="text-on-surface font-medium">Belum ada jadwal tayang pada tanggal ini.</p>
                <p class="text-xs text-on-surface-variant">Silakan pilih tanggal lain di atas.</p>
            </div>
        @else
            <div class="space-y-5">
                @foreach (['REGULAR' => ['label' => 'Reguler', 'icon' => 'chair'], 'PREMIERE' => ['label' => 'Premiere', 'icon' => 'weekend'], 'IMAX' => ['label' => 'IMAX', 'icon' => 'stadium']] as $typeKey => $meta)
                    @if ($groupedShowtimes->has($typeKey))
                        <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
                            <div class="flex items-center justify-between border-b border-outline-variant/40 pb-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-lg bg-surface-container-high border border-outline-variant flex items-center justify-center text-primary">
                                        <span class="material-symbols-outlined">{{ $meta['icon'] }}</span>
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-on-surface">{{ $meta['label'] }}</h3>
                                        <p class="text-xs text-on-surface-variant">
                                            {{ $typeKey === 'PREMIERE' ? 'Kursi Recliner Tunggal Lega (6×8)' : ($typeKey === 'IMAX' ? 'Layar Raksasa & Zona Prime (14 baris)' : 'Auditorium Standar (10×12)') }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                                @foreach ($groupedShowtimes[$typeKey] as $st)
                                    @php
                                        $disabled = $st->is_past || $st->remaining_seats <= 0;
                                        $limited = !$disabled && $st->remaining_seats <= max(10, (int) ($st->capacity * 0.15));
                                    @endphp
                                    @if ($disabled)
                                        <div class="p-3.5 rounded-xl bg-surface-container-lowest border border-outline-variant/40 opacity-60 cursor-not-allowed">
                                            <div class="text-lg font-bold tabular-nums text-on-surface-variant">{{ $st->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</div>
                                            <div class="text-xs text-outline mt-0.5">{{ $st->studio->name }} • Rp{{ number_format($st->base_price, 0, ',', '.') }}</div>
                                            <div class="text-[11px] text-error mt-1.5 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-xs">block</span>
                                                <span>{{ $st->is_past ? 'Sudah mulai' : 'Penuh' }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <a href="{{ route('seats.select', $st) }}" class="p-3.5 rounded-xl bg-surface-container-high border border-outline-variant hover:border-primary hover:bg-surface-container-highest transition block">
                                            <div class="flex items-center justify-between">
                                                <span class="text-lg font-bold tabular-nums text-on-surface">{{ $st->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</span>
                                                <span class="text-[11px] text-on-surface-variant">{{ $st->studio->name }}</span>
                                            </div>
                                            <div class="text-xs font-semibold text-primary tabular-nums mt-0.5">Rp{{ number_format($st->base_price, 0, ',', '.') }}</div>
                                            <div class="text-[11px] mt-1.5 flex items-center gap-1 {{ $limited ? 'text-secondary font-medium' : 'text-on-surface-variant' }}">
                                                <span class="material-symbols-outlined text-xs">{{ $limited ? 'warning' : 'event_seat' }}</span>
                                                <span class="tabular-nums">{{ $limited ? "Terbatas ({$st->remaining_seats})" : "Sisa {$st->remaining_seats} kursi" }}</span>
                                            </div>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.customer>
