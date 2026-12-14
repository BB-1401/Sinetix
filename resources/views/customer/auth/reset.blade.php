<x-layouts.customer title="Atur Ulang Kata Sandi — Sinetix">
    <div class="max-w-md mx-auto px-4 py-14">
        <div class="rounded-xl bg-surface-container border border-white/10 p-6 sm:p-8 space-y-5">
            <h1 class="text-xl font-bold text-on-surface">Atur Ulang Kata Sandi</h1>
            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">
                <div>
                    <label for="password" class="block text-xs font-medium text-on-surface-variant mb-1.5">Kata Sandi Baru</label>
                    <input id="password" name="password" type="password" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                    @error('password')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                    @error('email')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-on-surface-variant mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                </div>
                <button type="submit" class="w-full h-11 rounded-lg bg-primary-container text-on-primary-container font-semibold">Simpan Kata Sandi</button>
            </form>
        </div>
    </div>
</x-layouts.customer>
