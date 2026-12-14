<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Petugas — Sinetix</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0..1,0" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface-container-lowest text-on-surface min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl bg-surface-container border border-white/15 p-8 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-xl bg-primary-container/25 border border-primary/50 flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-3xl">badge</span>
            </div>
            <h1 class="text-2xl font-bold text-on-surface">Sinetix Petugas</h1>
            <p class="text-xs text-on-surface-variant">Panel Operasional Loket Kasir &amp; Validator Pintu</p>
        </div>

        <form action="{{ route('staff.login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs text-on-surface-variant mb-1.5">Email Petugas</label>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full h-12 px-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-base text-on-surface">
                @error('email')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs text-on-surface-variant mb-1.5">Kata Sandi</label>
                <input name="password" type="password" required class="w-full h-12 px-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-base text-on-surface">
            </div>
            <button type="submit" class="w-full h-14 rounded-lg bg-primary-container text-on-primary-container text-base font-bold hover:brightness-110">Masuk ke Panel Petugas</button>
        </form>

        <div class="rounded-lg bg-surface-container-lowest border border-outline-variant/50 p-3.5 text-xs text-on-surface-variant space-y-1">
            <p class="font-semibold text-on-surface">Akun Demo Petugas:</p>
            <p>Kasir + Validator: <code class="text-primary">andi@sinetix.local</code> / <code class="text-primary">Staff1234!</code></p>
            <p>Validator saja: <code class="text-primary">dewi@sinetix.local</code> / <code class="text-primary">Staff1234!</code></p>
        </div>

        <a href="{{ route('home') }}" class="block text-center text-xs text-on-surface-variant hover:text-primary">← Kembali ke Portal Pelanggan</a>
    </div>
</body>
</html>
