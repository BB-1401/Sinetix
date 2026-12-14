<x-layouts.staff title="Pilih Pos Pintu">
    <div class="space-y-4">
        <h1 class="text-2xl font-bold text-on-surface">Pilih Pos Pintu Studio (PT-04)</h1>
        <p class="text-sm text-on-surface-variant">Pilih studio tempat Anda bertugas memindai tiket masuk penonton.</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach ($studios as $studio)
                <div class="rounded-xl bg-surface-container border {{ $currentStudioId == $studio->id ? 'border-primary' : 'border-white/10' }} p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-on-surface">{{ $studio->name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-primary-container/25 text-primary text-xs font-bold">{{ $studio->typeLabel() }}</span>
                    </div>

                    <form action="{{ route('staff.post.set') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="studio_id" value="{{ $studio->id }}">
                        @php $sts = $showtimesByStudio[$studio->id] ?? collect(); @endphp
                        @if ($sts->isNotEmpty())
                            <select name="showtime_id" class="w-full h-11 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                                @foreach ($sts as $st)
                                    <option value="{{ $st->id }}">{{ $st->starts_at->timezone('Asia/Jakarta')->format('H:i') }} — {{ $st->film->title }}</option>
                                @endforeach
                            </select>
                        @else
                            <p class="text-xs text-on-surface-variant">Belum ada jadwal aktif hari ini.</p>
                        @endif
                        <button type="submit" class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-bold hover:brightness-110">
                            Jaga Pos {{ $studio->name }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.staff>
