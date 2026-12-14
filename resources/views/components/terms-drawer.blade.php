<div
    x-show="termsOpen"
    x-cloak
    class="fixed inset-0 z-50 flex justify-end bg-black/70 backdrop-blur-xs no-print"
    @keydown.escape.window="termsOpen = false"
    role="dialog"
    aria-modal="true"
    aria-label="Syarat dan Ketentuan Pembatalan dan Refund"
>
    <div class="w-full max-w-lg bg-surface-container h-full overflow-y-auto border-l border-outline-variant p-6 flex flex-col justify-between" @click.away="termsOpen = false">
        <div class="space-y-5">
            <div class="flex items-center justify-between border-b border-outline-variant/60 pb-4">
                <h2 class="text-lg font-bold text-on-surface">Syarat &amp; Ketentuan Pembatalan dan Refund</h2>
                <button type="button" @click="termsOpen = false" class="w-9 h-9 rounded-lg bg-surface-container-high flex items-center justify-center text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <p class="text-sm text-on-surface-variant leading-relaxed">
                Ketentuan ini mengacu pada kebijakan Sinetix (PRD Bagian 13) dan menjadi dasar perhitungan otomatis menggunakan jam server (WIB).
            </p>

            <div class="overflow-hidden rounded-xl border border-outline-variant/60">
                <table class="w-full text-sm text-left">
                    <thead class="bg-surface-container-high text-on-surface text-xs">
                        <tr>
                            <th class="px-3 py-2.5">Jarak sebelum film mulai</th>
                            <th class="px-3 py-2.5 text-right">Refund tiket</th>
                            <th class="px-3 py-2.5 text-right">Biaya batal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40 text-on-surface-variant tabular-nums">
                        <tr>
                            <td class="px-3 py-2.5">Lebih dari 24 jam</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-on-surface">75%</td>
                            <td class="px-3 py-2.5 text-right">25%</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2.5">3 hingga 24 jam</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-on-surface">50%</td>
                            <td class="px-3 py-2.5 text-right">50%</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2.5">Kurang dari 3 jam</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-secondary">25%</td>
                            <td class="px-3 py-2.5 text-right">75%</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2.5">Saat/setelah mulai atau tiket dipakai</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-error">0%</td>
                            <td class="px-3 py-2.5 text-right">—</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bg-surface-container-lowest rounded-xl p-4 border border-outline-variant/40 space-y-2 text-xs text-on-surface-variant">
                <p class="font-semibold text-on-surface">Contoh perhitungan (Total Rp106.000 untuk 2 kursi × Rp50.000 + biaya layanan 2 × Rp3.000):</p>
                <p>Jika 1 kursi dibatalkan 10 jam sebelum tayang (jenjang 50%):</p>
                <ul class="list-disc pl-4 space-y-1 tabular-nums">
                    <li>Dana tiket kembali: 50% × Rp50.000 = <strong class="text-primary">Rp25.000</strong></li>
                    <li>Biaya pembatalan: Rp25.000</li>
                    <li>Biaya layanan: Rp3.000 (tidak dikembalikan pada pembatalan oleh pelanggan)</li>
                </ul>
            </div>

            <ul class="space-y-2 text-xs text-on-surface-variant list-disc pl-4">
                <li>Pembatalan berlaku per kursi; QR kursi yang dibatalkan langsung hangus.</li>
                <li>Pesanan berstatus <strong>Menunggu pembayaran</strong> dapat dibatalkan tanpa biaya kapan saja.</li>
                <li>Jika jadwal dibatalkan oleh pihak bioskop, pelanggan berhak atas <strong>refund 100% harga tiket + 100% biaya layanan</strong>.</li>
                <li>Refund pesanan online diproses otomatis ke metode simulasi; refund pesanan loket/walk-in diambil tunai di loket dengan verifikasi identitas.</li>
            </ul>
        </div>

        <div class="pt-5 border-t border-outline-variant/60 mt-6">
            <button type="button" @click="termsOpen = false" class="w-full h-11 rounded-lg bg-primary-container text-on-primary-container font-semibold hover:brightness-110">
                Saya mengerti
            </button>
        </div>
    </div>
</div>
