<x-layouts.admin title="Akun Staf & Izin Fungsi">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 rounded-xl bg-surface-container border border-white/10 overflow-hidden">
            <table class="w-full text-xs text-left">
                <thead class="bg-surface-container-high text-on-surface-variant">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; Email</th>
                        <th class="px-4 py-3">Peran &amp; Izin Fungsi</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @foreach ($staffMembers as $m)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-on-surface">{{ $m->name }}</div>
                                <div class="text-on-surface-variant">{{ $m->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($m->role === 'ADMIN')
                                    <span class="px-2 py-0.5 rounded bg-primary-container/25 text-primary font-semibold">ADMIN</span>
                                @else
                                    <form action="{{ route('admin.staff.update', $m) }}" method="POST" class="flex items-center gap-3">
                                        @csrf @method('PUT')
                                        <label class="flex items-center gap-1 cursor-pointer">
                                            <input type="checkbox" name="can_validate" value="1" @checked($m->staffProfile?->can_validate) onchange="this.form.submit()">
                                            <span>Validator</span>
                                        </label>
                                        <label class="flex items-center gap-1 cursor-pointer">
                                            <input type="checkbox" name="can_cashier" value="1" @checked($m->staffProfile?->can_cashier) onchange="this.form.submit()">
                                            <span>Kasir</span>
                                        </label>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3"><x-status-badge :status="$m->status" /></td>
                            <td class="px-4 py-3 text-right">
                                @if ($m->id !== auth()->id())
                                    <form action="{{ route('admin.staff.toggle', $m) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="{{ $m->status === 'INACTIVE' ? 'text-emerald-400' : 'text-error' }} hover:underline">
                                            {{ $m->status === 'INACTIVE' ? 'Aktifkan' : 'Nonaktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <aside class="lg:col-span-4 rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
            <h2 class="text-base font-bold text-on-surface">Tambah Akun Petugas (ADM-28)</h2>
            <form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-3">
                @csrf
                <input name="name" required placeholder="Nama lengkap" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                <input name="email" type="email" required placeholder="Email petugas" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                <input name="phone" placeholder="Telepon (opsional)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                <input name="password" type="password" required minlength="8" placeholder="Kata sandi awal (min 8 karakter)" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs">
                <div class="space-y-2 pt-1 text-xs">
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="can_validate" value="1" checked> <span>Izin Validator (Pintu Studio)</span></label>
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="can_cashier" value="1" checked> <span>Izin Kasir (Loket &amp; Shift)</span></label>
                </div>
                <button type="submit" class="w-full h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Buat Akun Petugas</button>
            </form>
        </aside>
    </div>
</x-layouts.admin>
