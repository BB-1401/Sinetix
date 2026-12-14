<x-layouts.customer title="Profil & Keamanan — Sinetix">
    <div class="max-w-[960px] mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 md:grid-cols-12 gap-6">
        <aside class="md:col-span-4 space-y-3">
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2">
                <div class="w-12 h-12 rounded-full bg-primary-container/25 border border-primary/40 flex items-center justify-center text-primary font-bold text-lg">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <h1 class="font-bold text-on-surface">{{ $user->name }}</h1>
                <p class="text-xs text-on-surface-variant">{{ $user->email }}</p>
                <form action="{{ route('logout') }}" method="POST" class="pt-3 border-t border-outline-variant/40">
                    @csrf
                    <button type="submit" class="w-full h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm font-medium text-on-surface hover:bg-surface-container-highest flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-lg">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="md:col-span-8 space-y-6">
            {{-- Data Diri --}}
            <section class="rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
                <h2 class="text-base font-bold text-on-surface">Data Diri</h2>
                <form action="{{ route('account.profile') }}" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Nama Lengkap</label>
                        <input name="name" type="text" value="{{ old('name', $user->name) }}" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    </div>
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Nomor Telepon</label>
                        <input name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    </div>
                    <button type="submit" class="px-5 h-10 rounded-lg bg-primary-container text-on-primary-container text-sm font-semibold">Simpan Profil</button>
                </form>
            </section>

            {{-- Ubah Kata Sandi --}}
            <section class="rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
                <h2 class="text-base font-bold text-on-surface">Ubah Kata Sandi</h2>
                <form action="{{ route('account.password') }}" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Kata Sandi Saat Ini</label>
                        <input name="current_password" type="password" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        @error('current_password')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Kata Sandi Baru</label>
                        <input name="password" type="password" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        @error('password')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input name="password_confirmation" type="password" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    </div>
                    <button type="submit" class="px-5 h-10 rounded-lg bg-surface-container-high border border-outline-variant text-sm font-semibold">Perbarui Kata Sandi</button>
                </form>
            </section>

            {{-- Zona Bahaya --}}
            <section class="rounded-xl bg-error-container/25 border border-error/40 p-6 space-y-3">
                <h2 class="text-base font-bold text-error">Nonaktifkan Akun</h2>
                <p class="text-xs text-on-surface-variant">Akun yang dinonaktifkan tidak dapat digunakan untuk masuk kembali. Pesanan menunggu pembayaran akan dibatalkan otomatis.</p>
                <form action="{{ route('account.deactivate') }}" method="POST" class="flex flex-col sm:flex-row gap-3" onsubmit="return confirm('Yakin ingin menonaktifkan akun Anda?')">
                    @csrf
                    <input name="password" type="password" required placeholder="Konfirmasi kata sandi" class="flex-1 h-10 px-3 rounded-lg bg-surface-container-lowest border border-error/40 text-sm text-on-surface">
                    <button type="submit" class="px-4 h-10 rounded-lg bg-error-container text-on-error-container text-sm font-semibold">Nonaktifkan Akun</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.customer>
