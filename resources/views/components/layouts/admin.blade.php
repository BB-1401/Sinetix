@props(['title' => 'Sinetix Admin'])
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Sinetix Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0..1,0" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-background text-on-surface min-h-screen flex">
    {{-- Sidebar 240px (DESIGN-admin §3) --}}
    <aside class="w-60 shrink-0 bg-surface-container-low border-r border-white/10 flex flex-col justify-between sticky top-0 h-screen overflow-y-auto">
        <div>
            <div class="h-16 px-5 flex items-center gap-2.5 border-b border-white/10">
                <span class="material-symbols-outlined text-primary text-2xl">local_movies</span>
                <div>
                    <div class="font-bold text-on-surface leading-none">Sinetix Admin</div>
                    <div class="text-[11px] text-on-surface-variant mt-0.5">Konsol Pengelola</div>
                </div>
            </div>

            @php
                $nav = [
                    ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'dashboard', 'label' => 'Dasbor'],
                    ['route' => 'admin.films.index', 'match' => 'admin.films.*', 'icon' => 'movie', 'label' => 'Film'],
                    ['route' => 'admin.studios.index', 'match' => 'admin.studios.*', 'icon' => 'event_seat', 'label' => 'Studio dan Kursi'],
                    ['route' => 'admin.showtimes.index', 'match' => 'admin.showtimes.*', 'icon' => 'calendar_month', 'label' => 'Jadwal Tayang'],
                    ['route' => 'admin.pricing.index', 'match' => 'admin.pricing.*', 'icon' => 'payments', 'label' => 'Tarif & Libur'],
                    ['route' => 'admin.settings.index', 'match' => 'admin.settings.index', 'icon' => 'tune', 'label' => 'Parameter Sistem'],
                    ['route' => 'admin.settings.service-fee', 'match' => 'admin.settings.service-fee*', 'icon' => 'receipt', 'label' => 'Biaya Layanan'],
                    ['route' => 'admin.cancellations.index', 'match' => 'admin.cancellations.*', 'icon' => 'event_busy', 'label' => 'Pembatalan Jadwal'],
                    ['route' => 'admin.transactions.index', 'match' => 'admin.transactions.*', 'icon' => 'receipt_long', 'label' => 'Transaksi'],
                    ['route' => 'admin.customers.index', 'match' => 'admin.customers.*', 'icon' => 'group', 'label' => 'Pelanggan'],
                    ['route' => 'admin.staff.index', 'match' => 'admin.staff.*', 'icon' => 'badge', 'label' => 'Akun Staf'],
                    ['route' => 'admin.reports.index', 'match' => 'admin.reports.*', 'icon' => 'bar_chart', 'label' => 'Laporan'],
                    ['route' => 'admin.shifts.index', 'match' => 'admin.shifts.*', 'icon' => 'point_of_sale', 'label' => 'Verifikasi Shift'],
                    ['route' => 'admin.audit.index', 'match' => 'admin.audit.*', 'icon' => 'history', 'label' => 'Audit Log'],
                ];
            @endphp

            <nav class="p-3 space-y-0.5 text-sm">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ $active ? 'bg-surface-container-highest text-primary font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[19px]">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="p-4 border-t border-white/10 space-y-2.5 text-xs">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full bg-primary-container/25 border border-primary/40 flex items-center justify-center text-primary font-bold">A</span>
                <div class="min-w-0">
                    <div class="font-semibold text-on-surface truncate">{{ auth()->user()->name }}</div>
                    <div class="text-on-surface-variant">Administrator</div>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1">
                <a href="{{ route('home') }}" class="text-on-surface-variant hover:text-primary">Portal Pelanggan</a>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-error hover:underline font-medium">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-16 px-6 bg-surface-container-low border-b border-white/10 flex items-center justify-between sticky top-0 z-30">
            <div class="text-sm font-semibold text-on-surface">{{ $title }}</div>
            <div class="flex items-center gap-4 text-xs text-on-surface-variant tabular-nums">
                <span>WIB: {{ now('Asia/Jakarta')->format('d M Y, H:i') }}</span>
            </div>
        </header>

        <main class="flex-1 p-6 max-w-[1280px] w-full space-y-5">
            @if (session('toast'))
                <div class="px-4 py-3 rounded-xl bg-success/20 border border-success text-on-surface text-sm flex items-center gap-2">
                    <span class="material-symbols-outlined text-success">check_circle</span>
                    <span>{{ session('toast') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded-xl bg-error-container/60 border border-error/50 text-on-error-container text-sm flex items-center gap-2">
                    <span class="material-symbols-outlined text-error">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>
