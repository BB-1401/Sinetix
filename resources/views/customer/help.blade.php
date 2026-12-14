<x-layouts.customer title="Bantuan & S&K — Sinetix">
    <div class="max-w-[900px] mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="text-2xl font-bold text-on-surface">Pusat Bantuan Sinetix</h1>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2">
                <h2 class="font-bold text-on-surface">Pembayaran Simulasi Lokal</h2>
                <p class="text-sm text-on-surface-variant">Aplikasi berjalan lokal dalam mode simulasi (VA, Kartu, QRIS, dan Bayar di Loket). Tidak ada dana nyata yang diproses.</p>
            </div>
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2">
                <h2 class="font-bold text-on-surface">E-Ticket 1 QR per Kursi</h2>
                <p class="text-sm text-on-surface-variant">Setiap kursi mendapatkan kode QR unik yang dipindai oleh petugas pintu 30 menit sebelum hingga 15 menit setelah film mulai.</p>
            </div>
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2">
                <h2 class="font-bold text-on-surface">Kebijakan Refund Berjenjang</h2>
                <p class="text-sm text-on-surface-variant">Pembatalan >24 jam: 75%, 3–24 jam: 50%, <3 jam: 25%. Biaya layanan tidak dikembalikan kecuali jadwal dibatalkan bioskop (100%).</p>
                <button type="button" @click="termsOpen = true" class="text-xs text-primary underline font-semibold">Baca S&amp;K Lengkap</button>
            </div>
            <div class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-2">
                <h2 class="font-bold text-on-surface">Akses Portal Operasional</h2>
                <p class="text-sm text-on-surface-variant">Petugas loket/pintu masuk melalui <a href="{{ route('staff.login') }}" class="text-primary underline">/staff/masuk</a> dan Pengelola melalui <a href="{{ route('admin.login') }}" class="text-primary underline">/admin/masuk</a>.</p>
            </div>
        </div>
    </div>
</x-layouts.customer>
