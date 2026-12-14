<x-layouts.staff title="Ganti Kata Sandi Pertama">
    <div class="max-w-md mx-auto rounded-xl bg-surface-container border border-white/10 p-6 space-y-4">
        <h1 class="text-xl font-bold text-on-surface">Atur Kata Sandi Baru</h1>
        <p class="text-sm text-on-surface-variant">Demi keamanan, Anda wajib mengganti kata sandi awal sebelum mulai bertugas.</p>
        <form action="{{ route('staff.password.first.submit') }}" method="POST" class="space-y-4">
            @csrf
            <input name="password" type="password" required placeholder="Kata sandi baru (min 8 huruf+angka)" class="w-full h-12 px-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm">
            @error('password')<p class="text-xs text-error">{{ $message }}</p>@enderror
            <input name="password_confirmation" type="password" required placeholder="Konfirmasi kata sandi baru" class="w-full h-12 px-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm">
            <button type="submit" class="w-full h-12 rounded-lg bg-primary-container text-on-primary-container font-bold">Simpan Kata Sandi</button>
        </form>
    </div>
</x-layouts.staff>
