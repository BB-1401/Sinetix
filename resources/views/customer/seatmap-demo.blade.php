<x-layouts.customer title="Demo 3 Template Denah Studio — Sinetix">
    @push('head')
        @vite(['resources/js/seatmap.js'])
    @endpush

    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div>
            <h1 class="text-2xl font-bold text-on-surface">Standar 3 Template Denah Studio Sinetix</h1>
            <p class="text-sm text-on-surface-variant mt-1">
                Satu komponen <code class="text-primary">seatmap.js</code> menggambar tiga struktur berbeda sesuai PRD v2.3 (ADM-07A, PEL-03A, BR-23): Reguler 120 kursi, Premiere 48 recliner, IMAX 282 kursi + zona Prime.
            </p>
        </div>

        @foreach (['REGULAR' => 'Studio 1 — Reguler (10 × 12 · 120 Kursi · 1 Lorong)', 'PREMIERE' => 'Studio 2 — Premiere (6 × 8 Recliner · 48 Kursi · 1 Lorong)', 'IMAX' => 'Studio 3 — IMAX (14 Baris Kipas · 282 Kursi · 2 Lorong + Lorong Silang + Prime J–L)'] as $type => $heading)
            <section class="rounded-xl bg-surface-container border border-white/10 p-5 space-y-4">
                <h2 class="text-lg font-bold text-on-surface">{{ $heading }}</h2>
                <div id="demo-map-{{ strtolower($type) }}"></div>
            </section>
        @endforeach
    </div>

    @push('scripts')
        <script type="module">
            const data = @json($templates);
            ['REGULAR', 'PREMIERE', 'IMAX'].forEach((type) => {
                new window.SinetixSeatMap(`#demo-map-${type.toLowerCase()}`, {
                    mode: 'select',
                    portal: 'customer',
                    layout: data[type].layout,
                    seats: data[type].seats,
                });
            });
        </script>
    @endpush
</x-layouts.customer>
