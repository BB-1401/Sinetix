<x-layouts.customer title="Sinetix — Pesan Tiket Bioskop Online">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 pt-5 pb-12 space-y-8">
        {{-- Featured Hero Banner (PL-01) --}}
        @if ($featured)
            <section class="relative rounded-xl overflow-hidden bg-surface-container border border-white/10 min-h-[260px] md:min-h-[360px] flex items-end">
                <img src="{{ $featured->posterUrl() }}" alt="{{ $featured->title }}" class="absolute inset-0 w-full h-full object-cover opacity-55">
                <div class="absolute inset-0 bg-gradient-to-t from-background via-background/75 to-transparent"></div>

                <div class="relative z-10 w-full p-5 sm:p-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="space-y-2 max-w-2xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold">TAYANG PERDANA</span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container-lowest/85 backdrop-blur-sm text-secondary text-xs font-semibold tabular-nums">
                                <span class="material-symbols-outlined text-sm filled">star</span>
                                {{ number_format($featured->rating_score, 1) }}
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-secondary/15 border border-secondary/40 text-secondary text-xs font-semibold">{{ $featured->age_rating }}</span>
                        </div>
                        <h1 class="text-2xl sm:text-4xl font-bold text-on-surface tracking-tight">{{ $featured->title }}</h1>
                        <p class="text-xs sm:text-sm text-on-surface-variant">
                            {{ $featured->duration_minutes }} mnt • {{ $featured->genre }} • {{ $featured->language }}
                        </p>
                        <p class="hidden sm:block text-sm text-on-surface-variant/90 line-clamp-2">{{ $featured->synopsis }}</p>
                    </div>
                    <div class="shrink-0">
                        <a href="{{ route('film.show', ['film' => $featured->id, 'tanggal' => $selectedDate]) }}" class="inline-flex items-center justify-center gap-2 px-6 h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110 transition">
                            <span>Lihat jadwal</span>
                            <span class="material-symbols-outlined text-lg">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </section>
        @endif

        {{-- Sticky Filter Bar (Tanggal, Genre, Tipe Studio, Cari) --}}
        <section id="filter-bar" class="bg-surface-container-low/95 backdrop-blur-md border border-white/10 rounded-xl p-4 space-y-3">
            {{-- 7-day horizontal date chips --}}
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                @foreach ($dates as $d)
                    @php $active = $selectedDate === $d['value']; @endphp
                    <a
                        href="{{ route('home', array_filter(['tanggal' => $d['value'], 'genre' => $selectedGenre, 'tipe' => $selectedStudioType, 'q' => $search])) }}"
                        class="shrink-0 px-3.5 py-2 rounded-lg border text-center transition {{ $active ? 'bg-primary-container border-primary text-on-primary-container font-semibold' : 'bg-surface-container-high border-outline-variant text-on-surface-variant hover:text-on-surface' }}"
                    >
                        <div class="text-[11px] opacity-85">{{ $d['day'] }}</div>
                        <div class="text-xs font-semibold tabular-nums">{{ $d['date'] }}</div>
                    </a>
                @endforeach
            </div>

            <form action="{{ route('home') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                <input type="hidden" name="tanggal" value="{{ $selectedDate }}">
                <div class="sm:col-span-5 relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-lg">search</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari judul film..."
                        class="w-full h-10 pl-10 pr-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface placeholder:text-outline"
                    >
                </div>
                <div class="sm:col-span-3">
                    <select name="genre" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <option value="">Semua Genre</option>
                        @foreach ($genres as $g)
                            <option value="{{ $g }}" @selected($selectedGenre === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <select name="tipe" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <option value="">Semua Tipe Studio</option>
                        <option value="REGULAR" @selected($selectedStudioType === 'REGULAR')>Reguler</option>
                        <option value="PREMIERE" @selected($selectedStudioType === 'PREMIERE')>Premiere</option>
                        <option value="IMAX" @selected($selectedStudioType === 'IMAX')>IMAX</option>
                    </select>
                </div>
                <div class="sm:col-span-1">
                    <button type="submit" class="w-full h-10 rounded-lg bg-primary-container text-on-primary-container font-semibold text-sm hover:brightness-110">
                        Cari
                    </button>
                </div>
            </form>
        </section>

        {{-- Sedang Tayang Grid --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xl sm:text-2xl font-bold text-on-surface">Sedang Tayang</h2>
                @if ($selectedGenre || $selectedStudioType || $search)
                    <a href="{{ route('home', ['tanggal' => $selectedDate]) }}" class="text-xs text-primary hover:underline">Reset filter</a>
                @endif
            </div>

            @if ($nowShowing->isEmpty())
                <div class="rounded-xl bg-surface-container border border-outline-variant/60 p-10 text-center space-y-3">
                    <span class="material-symbols-outlined text-4xl text-outline">movie_off</span>
                    <p class="text-on-surface font-medium">Tidak ada jadwal film yang cocok pada tanggal ini.</p>
                    <p class="text-sm text-on-surface-variant">Pilih tanggal lain atau ubah filter pencarian Anda.</p>
                    <a href="{{ route('home') }}" class="inline-flex items-center px-4 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm font-medium hover:bg-surface-container-highest">
                        Lihat semua film
                    </a>
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                    @foreach ($nowShowing as $film)
                        <article class="group rounded-xl bg-surface-container border border-white/10 overflow-hidden flex flex-col hover:border-primary/50 transition">
                            <a href="{{ route('film.show', ['film' => $film->id, 'tanggal' => $selectedDate]) }}" class="relative aspect-[2/3] bg-surface-container-lowest overflow-hidden block">
                                <img src="{{ $film->posterUrl() }}" alt="{{ $film->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded bg-surface-container-lowest/90 border border-secondary/50 text-secondary text-[11px] font-bold">
                                    {{ $film->age_rating }}
                                </span>
                                <span class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-surface-container-lowest/85 text-secondary text-xs font-semibold tabular-nums">
                                    <span class="material-symbols-outlined text-[13px] filled">star</span>
                                    {{ number_format($film->rating_score, 1) }}
                                </span>
                            </a>
                            <div class="p-3.5 flex-1 flex flex-col justify-between gap-3">
                                <div>
                                    <a href="{{ route('film.show', ['film' => $film->id, 'tanggal' => $selectedDate]) }}" class="font-semibold text-on-surface line-clamp-2 group-hover:text-primary leading-snug">
                                        {{ $film->title }}
                                    </a>
                                    <p class="text-xs text-on-surface-variant mt-1">{{ $film->duration_minutes }} mnt • {{ $film->genre }}</p>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($film->showtimes->take(3) as $st)
                                        <a href="{{ route('seats.select', $st) }}" class="px-2 py-1 rounded bg-surface-container-high border border-outline-variant text-[11px] font-semibold tabular-nums text-on-surface hover:border-primary hover:text-primary">
                                            {{ $st->starts_at->timezone('Asia/Jakarta')->format('H:i') }}
                                        </a>
                                    @empty
                                        <span class="text-[11px] text-outline">Jadwal di tanggal lain</span>
                                    @endforelse
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Akan Tayang Horizontal Row --}}
        @if ($comingSoon->isNotEmpty())
            <section class="space-y-4 pt-2">
                <h2 class="text-xl sm:text-2xl font-bold text-on-surface">Akan Tayang</h2>
                <div class="flex gap-4 overflow-x-auto pb-2">
                    @foreach ($comingSoon as $film)
                        <a href="{{ route('film.show', $film) }}" class="shrink-0 w-44 sm:w-48 rounded-xl bg-surface-container border border-white/10 overflow-hidden hover:border-primary/50 transition">
                            <div class="relative aspect-[2/3] bg-surface-container-lowest">
                                <img src="{{ $film->posterUrl() }}" alt="{{ $film->title }}" class="w-full h-full object-cover">
                                <span class="absolute top-2 right-2 px-2 py-0.5 rounded bg-surface-container-lowest/90 text-secondary text-[11px] font-bold">{{ $film->age_rating }}</span>
                            </div>
                            <div class="p-3">
                                <h3 class="text-sm font-semibold text-on-surface line-clamp-1">{{ $film->title }}</h3>
                                <p class="text-xs text-on-surface-variant mt-0.5">{{ $film->duration_minutes }} mnt • {{ $film->genre }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.customer>
