<x-layouts.admin title="Daftar Film">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Cari judul film..." class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
            <select name="status" onchange="this.form.submit()" class="h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                <option value="">Semua Status</option>
                <option value="NOW_SHOWING" @selected(request('status') === 'NOW_SHOWING')>Sedang Tayang</option>
                <option value="COMING_SOON" @selected(request('status') === 'COMING_SOON')>Akan Tayang</option>
                <option value="ARCHIVED" @selected(request('status') === 'ARCHIVED')>Diarsipkan</option>
            </select>
            <button type="submit" class="h-9 px-3.5 rounded-lg bg-surface-container-high border border-outline-variant text-xs font-semibold">Filter</button>
        </form>
        <a href="{{ route('admin.films.create') }}" class="h-9 px-4 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-lg">add</span>
            <span>Tambah Film</span>
        </a>
    </div>

    <div class="rounded-xl bg-surface-container border border-white/10 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-surface-container-high text-xs text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Film</th>
                    <th class="px-4 py-3">Durasi &amp; Rating</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Jadwal Mendatang</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @foreach ($films as $f)
                    <tr class="hover:bg-surface-container-highest/30">
                        <td class="px-4 py-3 flex items-center gap-3">
                            <img src="{{ $f->posterUrl() }}" alt="" class="w-9 h-13 rounded object-cover bg-surface-container-lowest shrink-0">
                            <div>
                                <div class="font-semibold text-on-surface">{{ $f->title }}</div>
                                <div class="text-xs text-on-surface-variant">{{ $f->genre }}</div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs tabular-nums">
                            {{ $f->duration_minutes }} mnt • <span class="text-secondary font-bold">{{ $f->age_rating }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs font-semibold">{{ $f->status }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $f->upcoming_showtimes_count }}</td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('admin.films.edit', $f) }}" class="text-xs text-primary hover:underline font-semibold">Ubah</a>
                            @if ($f->status !== 'ARCHIVED')
                                <form action="{{ route('admin.films.archive', $f) }}" method="POST" class="inline" onsubmit="return confirm('Arsipkan film ini?')">
                                    @csrf
                                    <button type="submit" class="text-xs text-error hover:underline">Arsipkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $films->links() }}
</x-layouts.admin>
