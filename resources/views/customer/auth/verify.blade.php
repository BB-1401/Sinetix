<x-layouts.customer title="Verifikasi Email — Sinetix">
    <div class="max-w-md mx-auto px-4 py-14">
        <div class="rounded-xl bg-surface-container border border-white/10 p-6 sm:p-8 space-y-5">
            <div class="text-center space-y-2">
                <div class="w-12 h-12 mx-auto rounded-xl bg-primary-container/20 border border-primary/40 flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-2xl">mark_email_read</span>
                </div>
                <h1 class="text-xl font-bold text-on-surface">Verifikasi Email</h1>
                <p class="text-sm text-on-surface-variant">
                    Masukkan kode OTP 6 digit yang dikirim ke <strong class="text-on-surface">{{ $email }}</strong>.
                </p>
            </div>

            @if ($demoOtp)
                <div class="rounded-lg bg-secondary/15 border border-secondary/40 px-4 py-3 text-xs text-secondary text-center">
                    <strong>Mode Lokal:</strong> Kode OTP simulasi Anda adalah <span class="font-bold text-base tabular-nums tracking-widest ml-1">{{ $demoOtp }}</span>
                </div>
            @endif

            <form action="{{ route('verify.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="otp" class="block text-xs font-medium text-on-surface-variant mb-1.5">Kode OTP (6 digit)</label>
                    <input id="otp" name="otp" type="text" inputmode="numeric" maxlength="6" required autofocus placeholder="000000" class="w-full h-12 px-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-center text-2xl font-bold tracking-[0.4em] tabular-nums text-on-surface">
                    @error('otp')<p class="text-xs text-error mt-1.5">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110">
                    Verifikasi
                </button>
            </form>

            <div class="flex items-center justify-between text-xs text-on-surface-variant pt-2 border-t border-outline-variant/40">
                <form action="{{ route('verify.resend') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-primary hover:underline font-medium">Kirim ulang kode</button>
                </form>
                <a href="{{ route('register') }}" class="hover:text-on-surface">Ganti email</a>
            </div>
        </div>
    </div>
</x-layouts.customer>
