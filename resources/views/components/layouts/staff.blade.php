@props(['title' => 'Panel Petugas'])
@php
    $staff = auth()->user();
    $openShift = $staff->openShift;
    $postStudio = session('staff_post_studio_id') ? \App\Models\Studio::find(session('staff_post_studio_id')) : null;
    $roles = array_filter([
        $staff->canCashier() ? 'Kasir' : null,
        $staff->canValidate() ? 'Validator' : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Sinetix Petugas</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0..1,0" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-background text-on-surface min-h-screen flex flex-col">
    {{-- High-contrast Operational Topbar (DESIGN-petugas §3) --}}
    <header class="h-16 px-5 bg-surface-container-low border-b border-white/15 flex items-center justify-between gap-4 sticky top-0 z-40 no-print">
        <div class="flex items-center gap-4">
            <a href="{{ route('staff.home') }}" class="flex items-center gap-2 font-bold text-lg text-on-surface">
                <span class="material-symbols-outlined text-primary text-2xl">local_movies</span>
                <span>Sinetix</span>
            </a>
            <span class="text-xs px-2.5 py-1 rounded-full bg-surface-container-high border border-outline-variant text-on-surface">
                {{ $staff->name }} ({{ implode(' + ', $roles) }})
            </span>
            @if ($staff->canValidate())
                <a href="{{ route('staff.post.select') }}" class="text-xs px-2.5 py-1 rounded-lg bg-primary-container/20 border border-primary/40 text-primary font-semibold">
                    Pos: {{ $postStudio ? $postStudio->name : 'Belum dipilih' }}
                </a>
            @endif
        </div>

        <div class="flex items-center gap-4 text-xs tabular-nums">
            @if ($staff->canCashier())
                @if ($openShift)
                    <span class="px-2.5 py-1 rounded-lg bg-success/20 border border-success text-emerald-300 font-semibold">
                        Shift #{{ $openShift->id }} ● Terbuka
                    </span>
                    <span class="px-3 py-1 rounded-lg bg-surface-container-lowest border border-tertiary/40 text-tertiary font-bold">
                        Kas diharapkan: Rp{{ number_format($openShift->expected_cash, 0, ',', '.') }}
                    </span>
                @else
                    <a href="{{ route('staff.shift.open') }}" class="px-3 py-1.5 rounded-lg bg-secondary-container border border-secondary text-secondary font-bold">
                        Shift Belum Dibuka — Buka Shift
                    </a>
                @endif
            @endif
            <form action="{{ route('staff.logout') }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface hover:text-error font-semibold">Keluar</button>
            </form>
        </div>
    </header>

    <div class="flex-1 flex">
        {{-- Left Operational Menu (200px, filtered by permission per PTG-02) --}}
        <aside class="w-52 shrink-0 bg-surface-container-low border-r border-white/10 p-3 space-y-1 text-sm no-print">
            <a href="{{ route('staff.home') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.home') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                <span class="material-symbols-outlined">home</span><span>Beranda</span>
            </a>

            @if ($staff->canValidate())
                <a href="{{ route('staff.validate.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.validate.*') || request()->routeIs('staff.post.*') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined">qr_code_scanner</span><span>Validasi Pintu</span>
                </a>
            @endif

            @if ($staff->canCashier())
                <a href="{{ route('staff.counter.pay') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.counter.*') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined">payments</span><span>Bayar Loket</span>
                </a>
                <a href="{{ route('staff.walkin.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.walkin.*') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined">confirmation_number</span><span>Jual Langsung</span>
                </a>
                <a href="{{ route('staff.refunds.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.refunds.*') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined">currency_exchange</span><span>Refund Tunai</span>
                </a>
                <a href="{{ route('staff.history') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.history') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined">receipt_long</span><span>Riwayat Kasir</span>
                </a>
            @endif

            <a href="{{ route('staff.help') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.help') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                <span class="material-symbols-outlined">support_agent</span><span>Bantuan</span>
            </a>

            @if ($staff->canCashier())
                <a href="{{ route('staff.shift.close') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.shift.*') ? 'bg-primary-container text-on-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined">point_of_sale</span><span>Tutup Shift</span>
                </a>
            @endif
        </aside>

        <main class="flex-1 p-6 max-w-[1280px] space-y-5">
            @if (session('toast'))
                <div class="px-4 py-3 rounded-xl bg-success/20 border border-success text-on-surface text-sm font-medium no-print">{{ session('toast') }}</div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded-xl bg-error-container/70 border border-error text-on-error-container text-sm font-medium no-print">{{ session('error') }}</div>
            @endif
            @if (session('status'))
                <div class="px-4 py-3 rounded-xl bg-primary-container/20 border border-primary/50 text-primary text-sm font-medium no-print">{{ session('status') }}</div>
            @endif

            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>
