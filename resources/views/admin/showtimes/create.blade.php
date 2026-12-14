<x-layouts.admin title="Buat Jadwal Tayang">
    @if (session('conflicts'))
        <div class="rounded-xl bg-error-container/70 border border-error p-4 text-sm text-on-error-container space-y-1.5">
            <div class="font-bold flex items-center gap-1.5">
                <span class="material-symbols-outlined">warning</span>
                <span>Seluruh batch ditolak karena bentrok jadwal (durasi + jeda 20 menit):</span>
            </div>
            <ul class="list-disc pl-5 text-xs space-y-0.5">
                @foreach (session('conflicts') as $c)
                    <li>{{ $c }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.showtimes.store') }}" method="POST" class="max-w-2xl rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-xs text-on-surface-variant mb-1">Film</label>
            <select name="film_id" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                @foreach ($films as $f)
                    <option value="{{ $f->id }}" @selected(old('film_id') == $f->id)>{{ $f->title }} ({{ $f->duration_minutes }} mnt)</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs text-on-surface-variant mb-1">Studio (menampilkan tipe &amp; kapasitas)</label>
            <select name="studio_id" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                @foreach ($studios as $s)
                    <option value="{{ $s->id }}" @selected(old('studio_id') == $s->id)>{{ $s->name }} · {{ $s->typeLabel() }} · {{ $s->current_seats_count }} kursi</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Tanggal Mulai</label>
                <input name="date_from" type="date" value="{{ old('date_from', now('Asia/Jakarta')->toDateString()) }}" required class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
            </div>
            <div>
                <label class="block text-xs text-on-surface-variant mb-1">Tanggal Akhir (kosongkan untuk 1 hari)</label>
                <input name="date_to" type="date" value="{{ old('date_to') }}" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
            </div>
        </div>

        <div>
            <label class="block text-xs text-on-surface-variant mb-1">Daftar Jam Tayang WIB (pisahkan dengan koma)</label>
            <input name="times" value="{{ old('times', '13:00, 16:30, 19:45') }}" required placeholder="13:00, 16:30, 19:45" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
            <p class="text-[11px] text-on-surface-variant mt-1">Validasi bentrok otomatis menghitung durasi film + jeda pembersihan 20 menit (ADM-10).</p>
        </div>

        <div>
            <label class="block text-xs text-on-surface-variant mb-1">Override Harga Khusus (opsional, kosongkan untuk tarif otomatis)</label>
            <input name="custom_price" type="number" min="10000" step="1000" value="{{ old('custom_price') }}" placeholder="Otomatis dari Matriks Tarif" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface tabular-nums">
        </div>

        <div class="pt-3 border-t border-outline-variant/40 flex gap-3">
            <button type="submit" class="px-5 h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Simpan Jadwal</button>
            <a href="{{ route('admin.showtimes.index') }}" class="px-4 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm flex items-center">Batal</a>
        </div>
    </form>
</x-layouts.admin>
