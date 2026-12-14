<x-layouts.customer title="Lupa Kata Sandi — Sinetix">
    <div class="max-w-md mx-auto px-4 py-14">
        <div class="rounded-xl bg-surface-container border border-white/10 p-6 sm:p-8 space-y-5">
            <h1 class="text-xl font-bold text-on-surface">Lupa Kata Sandi</h1>
            <p class="text-sm text-on-surface-variant">Masukkan email terdaftar untuk menerima tautan atur ulang kata sandi (berlaku 15 menit).</p>

            @if (session('demo_reset_url'))
                <div class="rounded-lg bg-secondary/15 border border-secondary/40 p-3 text-xs text-secondary break-all">
                    <strong>Mode Lokal:</strong> <a href="{{ session('demo_reset_url') }}" class="underline font-semibold">Buka tautan atur ulang sandi</a>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-medium text-on-surface-variant mb-1.5">Email</label>
                    <input id="email" name="email" type="email" required class="w-full h-11 px-3.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface">
                </div>
                <button type="submit" class="w-full h-11 rounded-lg bg-primary-container text-on-primary-container font-semibold">Kirim Tautan</button>
            </form>
            <a href="{{ route('login') }}" class="block text-center text-xs text-primary hover:underline">Kembali ke Masuk</a>
        </div>
    </div>
</x-layouts.customer>
