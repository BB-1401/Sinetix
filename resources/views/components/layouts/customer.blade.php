@props(['title' => 'Sinetix — Reservasi Tiket Bioskop', 'minimalHeader' => false, 'step' => null, 'backUrl' => null])
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0..1,0" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-background text-on-surface min-h-screen flex flex-col pb-20 md:pb-0" x-data="{ termsOpen: false }">

    {{-- Top Navigation --}}
    <header class="sticky top-0 z-40 bg-surface-container-low/95 backdrop-blur-md border-b border-white/10 no-print">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            @if ($minimalHeader)
                <div class="flex items-center gap-3">
                    <a href="{{ $backUrl ?? route('home') }}" class="inline-flex items-center gap-1.5 text-sm text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-xl">arrow_back</span>
                        <span class="hidden sm:inline">Kembali</span>
                    </a>
                </div>

                @if ($step)
                    <ol class="flex items-center gap-2 sm:gap-4 text-xs sm:text-sm font-medium">
                        @foreach ([1 => 'Pilih Kursi', 2 => 'Pembayaran', 3 => 'E-Tiket'] as $num => $label)
                            <li class="flex items-center gap-1.5 {{ $step === $num ? 'text-primary font-semibold' : ($step > $num ? 'text-on-surface' : 'text-outline') }}">
                                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs tabular-nums {{ $step === $num ? 'bg-primary-container text-on-primary-container' : ($step > $num ? 'bg-success text-white' : 'bg-surface-container-high text-outline') }}">
                                    @if ($step > $num)
                                        <span class="material-symbols-outlined text-sm">check</span>
                                    @else
                                        {{ $num }}
                                    @endif
                                </span>
                                <span class="hidden sm:inline">{{ $label }}</span>
                            </li>
                            @if ($num < 3)
                                <li class="w-4 sm:w-8 h-px bg-outline-variant" aria-hidden="true"></li>
                            @endif
                        @endforeach
                    </ol>
                @endif

                <div class="flex items-center gap-2">
                    {{ $headerRight ?? '' }}
                </div>
            @else
                <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                    <span class="material-symbols-outlined text-primary text-2xl">local_movies</span>
                    <span class="text-xl font-bold tracking-tight text-on-surface">Sinetix</span>
                </a>

                <form action="{{ route('home') }}" method="GET" class="hidden md:flex flex-1 max-w-md relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-lg">search</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari judul film..."
                        class="w-full h-10 pl-10 pr-4 rounded-lg bg-surface-container-lowest border border-outline-variant text-sm text-on-surface placeholder:text-outline focus:border-primary focus:outline-none"
                    >
                </form>

                <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                    <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('home') ? 'bg-surface-container-highest text-primary' : 'text-on-surface-variant hover:text-on-surface' }}">Beranda</a>
                    @auth
                        @if (auth()->user()->isCustomer())
                            <a href="{{ route('orders.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('orders.*') ? 'bg-surface-container-highest text-primary' : 'text-on-surface-variant hover:text-on-surface' }}">Pesanan Saya</a>
                            <a href="{{ route('account.show') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('account.*') ? 'bg-surface-container-highest text-primary' : 'text-on-surface-variant hover:text-on-surface' }} flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-lg">account_circle</span>
                                <span>{{ auth()->user()->shortName() }}</span>
                            </a>
                        @elseif (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-lg bg-primary-container text-on-primary-container">Panel Admin</a>
                        @elseif (auth()->user()->isStaff())
                            <a href="{{ route('staff.home') }}" class="px-3 py-2 rounded-lg bg-primary-container text-on-primary-container">Panel Petugas</a>
                        @endif
                    @else
                        <a href="{{ route('help') }}" class="px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface">Bantuan</a>
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg bg-surface-container-high border border-outline-variant text-on-surface hover:bg-surface-container-highest">Masuk</a>
                        <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-primary-container text-on-primary-container hover:brightness-110 font-semibold">Daftar</a>
                    @endauth
                </nav>

                {{-- Mobile Quick Search/Portal --}}
                <div class="flex md:hidden items-center gap-2">
                    <a href="{{ route('home') }}#filter-bar" class="w-10 h-10 rounded-lg bg-surface-container-high flex items-center justify-center text-on-surface" aria-label="Cari film">
                        <span class="material-symbols-outlined">search</span>
                    </a>
                </div>
            @endif
        </div>
    </header>

    {{-- Flash Toast / Alert --}}
    @if (session('toast') || session('error') || session('status'))
        <div class="max-w-[1200px] w-full mx-auto px-4 sm:px-6 pt-4 no-print" role="status" aria-live="polite">
            @if (session('toast'))
                <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-success/20 border border-success text-on-surface text-sm">
                    <span class="material-symbols-outlined text-success">check_circle</span>
                    <span>{{ session('toast') }}</span>
                </div>
            @endif
            @if (session('status'))
                <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-primary-container/20 border border-primary/40 text-on-surface text-sm">
                    <span class="material-symbols-outlined text-primary">info</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-error-container/60 border border-error/40 text-on-error-container text-sm">
                    <span class="material-symbols-outlined text-error">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    {{-- Main Content --}}
    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    {{-- Footer (Desktop) --}}
    @if (!$minimalHeader)
        <footer class="hidden md:block border-t border-white/10 bg-surface-container-low mt-16 no-print">
            <div class="max-w-[1200px] mx-auto px-6 py-8 flex flex-wrap items-center justify-between gap-4 text-xs text-on-surface-variant">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">local_movies</span>
                    <span class="font-semibold text-on-surface">Sinetix</span>
                    <span>• Mode Simulasi Lokal (OWASP ASVS L2)</span>
                </div>
                <div class="flex items-center gap-5">
                    <a href="{{ route('demo.seatmap') }}" class="hover:text-primary">Demo 3 Denah Studio</a>
                    <button type="button" @click="termsOpen = true" class="hover:text-primary">S&amp;K Refund</button>
                    <a href="{{ route('help') }}" class="hover:text-primary">Bantuan</a>
                    <a href="{{ route('staff.login') }}" class="hover:text-primary">Portal Petugas</a>
                    <a href="{{ route('admin.login') }}" class="hover:text-primary">Panel Admin</a>
                </div>
            </div>
        </footer>

        {{-- Mobile Bottom Navigation Bar (DESIGN-pelanggan §3) --}}
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-surface-container-low/95 backdrop-blur-md border-t border-white/10 grid grid-cols-4 h-16 no-print">
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('home') ? 'text-primary font-semibold' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-xl {{ request()->routeIs('home') ? 'filled' : '' }}">home</span>
                <span>Beranda</span>
            </a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('orders.show') ? 'text-primary font-semibold' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-xl">confirmation_number</span>
                <span>Tiket Saya</span>
            </a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('orders.index') ? 'text-primary font-semibold' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-xl">receipt_long</span>
                <span>Pesanan</span>
            </a>
            <a href="{{ auth()->check() ? route('account.show') : route('login') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] {{ request()->routeIs('account.*') ? 'text-primary font-semibold' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-xl">person</span>
                <span>{{ auth()->check() ? 'Akun' : 'Masuk' }}</span>
            </a>
        </nav>
    @endif

    <x-terms-drawer />
    @stack('scripts')
</body>
</html>
