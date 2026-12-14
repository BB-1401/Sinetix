<x-layouts.customer title="Masuk — Sinetix">
    <div class="max-w-md mx-auto px-4 py-12">
        <div class="rounded-xl bg-surface-container border border-white/10 p-6 sm:p-8 space-y-6" x-data="{ showPwd: false }">
            <div class="text-center space-y-2">
                <div class="w-12 h-12 mx-auto rounded-xl bg-primary-container/20 border border-primary/40 flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-2xl">local_movies</span>
                </div>
                <h1 class="text-2xl font-bold text-on-surface">Masuk ke Sinetix</h1>
                <p class="text-sm text-on-surface-variant">Pesan tiket, pantau pesanan, dan akses e-ticket Anda.</p>
            </div>

            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="login" class="block text-xs font-medium text-on-surface-variant mb-1.5">Email atau Nomor Telepon</label>
                    <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus placeholder="nama@email.com atau 0812xxxx" class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    @error('login')<p class="text-xs text-error mt-1.5 flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span> {{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-on-surface-variant mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input id="password" name="password" :type="showPwd ? 'text' : 'password'" required placeholder="Masukkan kata sandi" class="w-full h-11 px-3.5 pr-11 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                        <button type="button" @click="showPwd = !showPwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface">
                            <span class="material-symbols-outlined text-lg" x-text="showPwd ? 'visibility_off' : 'visibility'"></span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 text-on-surface-variant cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-outline-variant bg-surface-container-lowest">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="text-primary hover:underline">Lupa kata sandi?</a>
                </div>

                <button type="submit" class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110 transition">
                    Masuk
                </button>
            </form>

            <div class="rounded-lg bg-surface-container-lowest border border-outline-variant/50 p-3 text-[11px] text-on-surface-variant space-y-1">
                <p class="font-semibold text-on-surface">Akun Demo Pelanggan:</p>
                <p>Email: <code class="text-primary">budi@sinetix.local</code> • Sandi: <code class="text-primary">Pelanggan123!</code></p>
            </div>

            <p class="text-center text-sm text-on-surface-variant">
                Belum punya akun? <a href="{{ route('register') }}" class="text-primary font-semibold hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
</x-layouts.customer>
