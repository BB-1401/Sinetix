<x-layouts.admin title="Tarif dan Kalender Libur">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form action="{{ route('admin.pricing.update') }}" method="POST" class="lg:col-span-7 rounded-xl bg-surface-container border border-white/10 p-6 space-y-5">
            @csrf @method('PUT')
            <div>
                <h2 class="text-base font-bold text-on-surface">Matriks Tarif Tiket (ADM-15)</h2>
                <p class="text-xs text-on-surface-variant">Digunakan otomatis saat membuat jadwal baru. Perubahan memerlukan re-auth dan tercatat di audit log.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left tabular-nums">
                    <thead class="bg-surface-container-high text-xs text-on-surface-variant">
                        <tr>
                            <th class="px-3 py-2.5">Tipe Studio</th>
                            <th class="px-3 py-2.5">Senin–Kamis</th>
                            <th class="px-3 py-2.5">Jumat</th>
                            <th class="px-3 py-2.5">Sabtu–Minggu / Libur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @foreach (['REGULAR' => 'Reguler', 'PREMIERE' => 'Premiere', 'IMAX' => 'IMAX'] as $type => $label)
                            <tr>
                                <td class="px-3 py-3 font-semibold text-on-surface">{{ $label }}</td>
                                @foreach (['WEEKDAY', 'FRIDAY', 'WEEKEND_HOLIDAY'] as $cat)
                                    @php $val = $rules[$type][$cat]->price ?? 50000; @endphp
                                    <td class="px-3 py-2">
                                        <input type="number" name="prices[{{ $type }}][{{ $cat }}]" value="{{ $val }}" min="10000" step="1000" required class="w-full h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-right text-on-surface">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-outline-variant/40">
                <input name="reason" required placeholder="Alasan perubahan tarif" class="h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
                <input name="password" type="password" required placeholder="Konfirmasi kata sandi Admin" class="h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
            </div>
            <button type="submit" class="px-5 h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Simpan Tarif</button>
        </form>

        <section class="lg:col-span-5 rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
            <h2 class="text-base font-bold text-on-surface">Kalender Hari Libur (ADM-16)</h2>
            <p class="text-xs text-on-surface-variant">Tanggal libur nasional otomatis memakai tarif kategori Sabtu–Minggu.</p>

            <form action="{{ route('admin.holidays.store') }}" method="POST" class="flex gap-2">
                @csrf
                <input name="date" type="date" required class="h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
                <input name="name" required placeholder="Nama hari libur" class="flex-1 h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
                <button type="submit" class="px-3 h-9 rounded-lg bg-primary-container text-on-primary-container text-xs font-semibold">Tambah</button>
            </form>

            <ul class="divide-y divide-outline-variant/40 text-xs">
                @foreach ($holidays as $h)
                    <li class="py-2.5 flex items-center justify-between">
                        <div>
                            <div class="font-semibold text-on-surface">{{ $h->name }}</div>
                            <div class="text-on-surface-variant tabular-nums">{{ $h->date->translatedFormat('d M Y') }}</div>
                        </div>
                        <form action="{{ route('admin.holidays.destroy', $h) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-error hover:underline">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.admin>
