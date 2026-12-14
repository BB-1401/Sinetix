@props(['status'])
@php
    $map = [
        'PENDING' => ['label' => 'Menunggu pembayaran', 'icon' => 'schedule', 'class' => 'bg-secondary/15 text-secondary border-secondary/40'],
        'CONFIRMED' => ['label' => 'Lunas', 'icon' => 'check_circle', 'class' => 'bg-success/20 text-emerald-300 border-success/50'],
        'PARTIALLY_REFUNDED' => ['label' => 'Sebagian dibatalkan', 'icon' => 'sync_problem', 'class' => 'bg-secondary/15 text-secondary border-secondary/40'],
        'USED' => ['label' => 'Sudah dipakai', 'icon' => 'verified', 'class' => 'bg-primary/15 text-primary border-primary/40'],
        'EXPIRED' => ['label' => 'Kedaluwarsa', 'icon' => 'timer_off', 'class' => 'bg-surface-container-high text-on-surface-variant border-outline-variant'],
        'CANCELLED' => ['label' => 'Dibatalkan', 'icon' => 'cancel', 'class' => 'bg-error-container/60 text-on-error-container border-error/40'],
        'REFUNDED' => ['label' => 'Dana dikembalikan', 'icon' => 'currency_exchange', 'class' => 'bg-tertiary/15 text-tertiary border-tertiary/40'],
        'ACTIVE' => ['label' => 'Aktif', 'icon' => 'play_circle', 'class' => 'bg-success/20 text-emerald-300 border-success/50'],
        'FINISHED' => ['label' => 'Selesai', 'icon' => 'task_alt', 'class' => 'bg-surface-container-high text-on-surface-variant border-outline-variant'],
        'OPEN' => ['label' => 'Terbuka', 'icon' => 'lock_open', 'class' => 'bg-success/20 text-emerald-300 border-success/50'],
        'CLOSED' => ['label' => 'Ditutup', 'icon' => 'lock', 'class' => 'bg-secondary/15 text-secondary border-secondary/40'],
        'VERIFIED' => ['label' => 'Diverifikasi', 'icon' => 'verified', 'class' => 'bg-primary/15 text-primary border-primary/40'],
        'FOLLOW_UP' => ['label' => 'Perlu tindak lanjut', 'icon' => 'warning', 'class' => 'bg-error-container/60 text-on-error-container border-error/40'],
        'UNUSED' => ['label' => 'Belum dipakai', 'icon' => 'confirmation_number', 'class' => 'bg-success/20 text-emerald-300 border-success/50'],
        'REQUESTED' => ['label' => 'Menunggu refund', 'icon' => 'hourglass_top', 'class' => 'bg-secondary/15 text-secondary border-secondary/40'],
        'PROCESSED' => ['label' => 'Dana dikembalikan', 'icon' => 'check_circle', 'class' => 'bg-success/20 text-emerald-300 border-success/50'],
    ];
    $cfg = $map[$status] ?? ['label' => $status, 'icon' => 'info', 'class' => 'bg-surface-container-high text-on-surface-variant border-outline-variant'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border ' . $cfg['class']]) }}>
    <span class="material-symbols-outlined text-[14px]">{{ $cfg['icon'] }}</span>
    <span>{{ $cfg['label'] }}</span>
</span>
