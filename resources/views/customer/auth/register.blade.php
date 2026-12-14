<x-layouts.customer title="Daftar Akun — Sinetix">
    <div class="max-w-[1000px] mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
        <div class="hidden md:flex md:col-span-5 flex-col justify-between rounded-xl bg-surface-container border border-white/10 p-8 min-h-[520px] relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full bg-primary-container/25 blur-3xl"></div>
            <div class="relative space-y-4">
                <div class="inline-flex items-center gap-2 text-primary font-bold text-lg">
                    <span class="material-symbols-outlined">local_movies</span>
                    <span>Sinetix</span>
                </div>
                <h1 class="text-3xl font-bold text-on-surface leading-tight">Pesan kursi favoritmu dalam hitungan detik.</h1>
                <p class="text-sm text-on-surface-variant leading-relaxed">
                    Nikmati denah kursi real-time untuk Reguler, Premiere, dan IMAX, e-ticket 1 QR per kursi, serta refund transparan.
                </p>
            </div>
            <div class="relative text-xs text-on-surface-variant border-t border-outline-variant/40 pt-4">
                Mode simulasi lokal • Keamanan akun standar OWASP ASVS L2
            </div>
        </div>

        <div class="md:col-span-7 rounded-xl bg-surface-container border border-white/10 p-6 sm:p-8" x-data="{ pwd: '', showPwd: false }">
            <h2 class="text-2xl font-bold text-on-surface">Buat Akun Pelanggan</h2>
            <p class="text-sm text-on-surface-variant mt-1">Isi data diri untuk mulai memesan tiket.</p>

            <form action="{{ route('register') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-medium text-on-surface-variant mb-1.5">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    @error('name')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-xs font-medium text-on-surface-variant mb-1.5">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        @error('email')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-medium text-on-surface-variant mb-1.5">Nomor Telepon (+62)</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx" class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        @error('phone')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-on-surface-variant mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input id="password" name="password" :type="showPwd ? 'text' : 'password'" x-model="pwd" required class="w-full h-11 px-3.5 pr-11 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <button type="button" @click="showPwd = !showPwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface">
                            <span class="material-symbols-outlined text-lg" x-text="showPwd ? 'visibility_off' : 'visibility'"></span>
                        </button>
                    </div>
                    <div class="mt-2 flex gap-3 text-[11px]">
                        <span :class="pwd.length >= 8 ? 'text-emerald-400' : 'text-outline'">✓ Min. 8 karakter</span>
                        <span :class="/[A-Za-z]/.test(pwd) && /[0-9]/.test(pwd) ? 'text-emerald-400' : 'text-outline'">✓ Huruf &amp; angka</span>
                    </div>
                    @error('password')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-on-surface-variant mb-1.5">Konfirmasi Kata Sandi</label>
                    <input id="password_confirmation" name="password_confirmation" :type="showPwd ? 'text' : 'password'" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                </div>

                <label class="flex items-start gap-2.5 text-xs text-on-surface-variant cursor-pointer pt-1">
                    <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-outline-variant bg-surface-container-lowest text-primary-container">
                    <span>Saya menyetujui pemrosesan data pribadi untuk keperluan reservasi tiket dan verifikasi sesuai kebijakan privasi Sinetix.</span>
                </label>
                @error('consent')<p class="text-xs text-error">{{ $message }}</p>@enderror

                <button type="submit" class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110 transition">
                    Daftar
                </button>
            </form>

            <p class="text-center text-sm text-on-surface-variant mt-5">
                Sudah punya akun? <a href="{{ route('login') }}" class="text-primary font-semibold hover:underline">Masuk</a>
            </p>
        </div>
    </div>
</x-layouts.customer>
