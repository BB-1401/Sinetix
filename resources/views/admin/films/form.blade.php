<x-layouts.admin title="{{ $film->exists ? 'Ubah Film' : 'Tambah Film' }}">
    <form action="{{ $film->exists ? route('admin.films.update', $film) : route('admin.films.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @if ($film->exists) @method('PUT') @endif

        <div class="lg:col-span-8 rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Judul Film</label>
                <input name="title" value="{{ old('title', $film->title) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
            </div>
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Sinopsis</label>
                <textarea name="synopsis" rows="4" required class="w-full p-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">{{ old('synopsis', $film->synopsis) }}</textarea>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Durasi (menit)</label>
                    <input name="duration_minutes" type="number" min="30" max="360" value="{{ old('duration_minutes', $film->duration_minutes ?? 120) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
                </div>
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Rating Usia</label>
                    <select name="age_rating" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        @foreach (['SU', 'R13+', 'D17+', 'D21+'] as $r)
                            <option value="{{ $r }}" @selected(old('age_rating', $film->age_rating) === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Skor Rating</label>
                    <input name="rating_score" type="number" step="0.1" min="1" max="10" value="{{ old('rating_score', $film->rating_score ?? 8.5) }}" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Genre (pisahkan koma)</label>
                    <input name="genre" value="{{ old('genre', $film->genre) }}" required placeholder="Drama, Aksi" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                </div>
                <div>
                    <label class="block text-xs text-on-surface-variant mb-1">Bahasa / Subtitle</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input name="language" value="{{ old('language', $film->language) }}" required placeholder="Bahasa" class="h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <input name="subtitle" value="{{ old('subtitle', $film->subtitle) }}" placeholder="Subtitle" class="h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">URL Trailer (opsional)</label>
                <input name="trailer_url" type="url" value="{{ old('trailer_url', $film->trailer_url) }}" placeholder="https://www.youtube.com/embed/..." class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
            </div>
        </div>

        <aside class="lg:col-span-4 rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Status Film</label>
                <select name="status" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    <option value="NOW_SHOWING" @selected(old('status', $film->status) === 'NOW_SHOWING')>Sedang Tayang</option>
                    <option value="COMING_SOON" @selected(old('status', $film->status) === 'COMING_SOON')>Akan Tayang</option>
                    <option value="ARCHIVED" @selected(old('status', $film->status) === 'ARCHIVED')>Diarsipkan</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-xs text-on-surface cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $film->is_featured)) class="rounded border-outline-variant bg-surface-container-lowest">
                <span>Tampilkan sebagai Hero Unggulan Beranda</span>
            </label>
            <div>
                <label class="block text-xs text-on-surface-variant mb-1.5">Poster (JPG/PNG/WebP, maks 2 MB)</label>
                @if ($film->poster_path)
                    <img src="{{ $film->posterUrl() }}" alt="" class="w-32 aspect-[2/3] rounded-lg object-cover mb-2 border border-outline-variant">
                @endif
                <input name="poster" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-on-surface-variant">
                @error('poster')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="pt-3 border-t border-outline-variant/40 flex gap-2">
                <button type="submit" class="flex-1 h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Simpan Film</button>
                <a href="{{ route('admin.films.index') }}" class="px-4 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm flex items-center">Batal</a>
            </div>
        </aside>
    </form>
</x-layouts.admin>
