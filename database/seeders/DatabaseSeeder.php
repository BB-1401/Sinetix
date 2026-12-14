<?php

namespace Database\Seeders;

use App\Models\Film;
use App\Models\Holiday;
use App\Models\PricingRule;
use App\Models\Showtime;
use App\Models\StaffProfile;
use App\Models\Studio;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SeatLayout\SeatSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (1 Admin, 2 Staff, 1 Verified Customer)
        $admin = User::updateOrCreate(
            ['email' => 'admin@sinetix.local'],
            [
                'name' => 'Raka Pratama (Admin)',
                'phone' => '+628110000001',
                'password' => Hash::make('Admin1234!'),
                'role' => 'ADMIN',
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        $staffBoth = User::updateOrCreate(
            ['email' => 'andi@sinetix.local'],
            [
                'name' => 'Andi Wijaya',
                'phone' => '+628110000002',
                'password' => Hash::make('Staff1234!'),
                'role' => 'STAFF',
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );
        StaffProfile::updateOrCreate(
            ['user_id' => $staffBoth->id],
            ['can_validate' => true, 'can_cashier' => true, 'must_change_password' => false]
        );

        $staffValidator = User::updateOrCreate(
            ['email' => 'dewi@sinetix.local'],
            [
                'name' => 'Dewi Anggraini',
                'phone' => '+628110000003',
                'password' => Hash::make('Staff1234!'),
                'role' => 'STAFF',
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );
        StaffProfile::updateOrCreate(
            ['user_id' => $staffValidator->id],
            ['can_validate' => true, 'can_cashier' => false, 'must_change_password' => false]
        );

        User::updateOrCreate(
            ['email' => 'budi@sinetix.local'],
            [
                'name' => 'Budi Santoso',
                'phone' => '+6281234567890',
                'password' => Hash::make('Pelanggan123!'),
                'role' => 'CUSTOMER',
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        // 2. System Settings (PRD ADM-17)
        $settings = [
            ['key' => 'service_fee_per_seat', 'value' => '3000', 'label' => 'Biaya layanan per kursi (Rp)', 'description' => 'Dikenakan per kursi untuk setiap transaksi baru.'],
            ['key' => 'service_fee_walkin_enabled', 'value' => '1', 'label' => 'Biaya layanan untuk penjualan langsung (Walk-in)', 'description' => 'Aktifkan jika pembelian langsung di loket dikenakan biaya layanan.'],
            ['key' => 'refund_tier_gt_24h', 'value' => '75', 'label' => 'Refund > 24 jam sebelum tayang (%)', 'description' => 'Persentase pengembalian harga tiket jika dibatalkan lebih dari 24 jam sebelum mulai.'],
            ['key' => 'refund_tier_3_24h', 'value' => '50', 'label' => 'Refund 3–24 jam sebelum tayang (%)', 'description' => 'Persentase pengembalian harga tiket jika dibatalkan 3 hingga 24 jam sebelum mulai.'],
            ['key' => 'refund_tier_lt_3h', 'value' => '25', 'label' => 'Refund < 3 jam sebelum tayang (%)', 'description' => 'Persentase pengembalian harga tiket jika dibatalkan kurang dari 3 jam sebelum mulai.'],
            ['key' => 'seat_hold_minutes', 'value' => '10', 'label' => 'Durasi tahan kursi (menit)', 'description' => 'Lama kursi dikunci sementara saat pelanggan menuju pembayaran.'],
            ['key' => 'max_seats_per_booking', 'value' => '10', 'label' => 'Maksimal kursi per pemesanan', 'description' => 'Batas jumlah kursi dalam satu kali transaksi.'],
            ['key' => 'counter_deadline_minutes', 'value' => '45', 'label' => 'Batas lunas loket sebelum tayang (menit)', 'description' => 'Pesanan Bayar di Bioskop harus dilunasi sebelum batas ini.'],
            ['key' => 'counter_hold_max_minutes', 'value' => '120', 'label' => 'Maksimal penahanan bayar di loket (menit)', 'description' => 'Batas maksimum penahanan kursi sejak waktu pesan untuk kanal loket.'],
            ['key' => 'validation_open_minutes', 'value' => '30', 'label' => 'Pintu dibuka sebelum tayang (menit)', 'description' => 'Jendela awal validasi tiket QR di pintu studio.'],
            ['key' => 'validation_grace_minutes', 'value' => '15', 'label' => 'Toleransi masuk setelah tayang (menit)', 'description' => 'Batas akhir validasi tiket QR setelah jam mulai film.'],
            ['key' => 'cash_refund_claim_days', 'value' => '30', 'label' => 'Batas klaim refund tunai (hari)', 'description' => 'Masa berlaku pengambilan refund tunai di loket.'],
        ];

        foreach ($settings as $item) {
            SystemSetting::updateOrCreate(['key' => $item['key']], $item + ['updated_at' => now()]);
        }

        // 3. Pricing Rules (PRD ADM-15, BUILD-GUIDE 8)
        $pricing = [
            ['REGULAR', 'WEEKDAY', 50000],
            ['REGULAR', 'FRIDAY', 55000],
            ['REGULAR', 'WEEKEND_HOLIDAY', 65000],
            ['PREMIERE', 'WEEKDAY', 100000],
            ['PREMIERE', 'FRIDAY', 115000],
            ['PREMIERE', 'WEEKEND_HOLIDAY', 135000],
            ['IMAX', 'WEEKDAY', 75000],
            ['IMAX', 'FRIDAY', 85000],
            ['IMAX', 'WEEKEND_HOLIDAY', 100000],
        ];
        foreach ($pricing as [$type, $day, $price]) {
            PricingRule::updateOrCreate(
                ['studio_type' => $type, 'day_category' => $day],
                ['price' => $price]
            );
        }

        // 4. Holidays
        Holiday::updateOrCreate(['date' => now()->addDays(12)->toDateString()], ['name' => 'Hari Libur Natal']);
        Holiday::updateOrCreate(['date' => now()->addDays(19)->toDateString()], ['name' => 'Tahun Baru']);

        // 5. Three Standard Studios (BUILD-GUIDE 4.2 & 8)
        $seatSync = app(SeatSync::class);

        $studioSpecs = [
            ['name' => 'Studio 1', 'studio_type' => 'REGULAR'],
            ['name' => 'Studio 2', 'studio_type' => 'PREMIERE'],
            ['name' => 'Studio 3', 'studio_type' => 'IMAX'],
        ];

        $studios = [];
        foreach ($studioSpecs as $spec) {
            $studio = Studio::firstOrCreate(
                ['name' => $spec['name']],
                ['studio_type' => $spec['studio_type'], 'layout_version' => 1, 'is_active' => true]
            );
            if ($studio->currentSeats()->count() === 0) {
                $seatSync->initializeDefaultLayout($studio, $admin);
            }
            $studios[$spec['studio_type']] = $studio;
        }

        // Mark seat B3 inactive in Studio 1 as a live example of AC-17 ("Tidak tersedia")
        $studios['REGULAR']->currentSeats()->where('label', 'B3')->update(['is_active' => false]);

        // 6. Films (Now Showing + Coming Soon)
        $filmsData = [
            [
                'title' => 'Oppenheimer: Horizon',
                'slug' => 'oppenheimer-horizon',
                'synopsis' => 'Kisah mendalam tentang dilema ilmiah, ambisi, dan konsekuensi sejarah yang mengubah wajah dunia modern dalam format layar lebar IMAX.',
                'duration_minutes' => 180,
                'genre' => 'Biografi, Drama',
                'age_rating' => 'R13+',
                'language' => 'Inggris',
                'subtitle' => 'Bahasa Indonesia',
                'trailer_url' => 'https://www.youtube.com/embed/uYPbbksJxIg',
                'poster_path' => '/images/posters/oppenheimer.svg',
                'rating_score' => 9.2,
                'status' => 'NOW_SHOWING',
                'is_featured' => true,
            ],
            [
                'title' => 'Laskar Langit Nusantara',
                'slug' => 'laskar-langit-nusantara',
                'synopsis' => 'Sekelompok insinyur muda Indonesia merancang satelit komunikasi mandiri dari sebuah bengkel kecil demi menghubungkan pulau-pulau terluar.',
                'duration_minutes' => 126,
                'genre' => 'Drama, Petualangan',
                'age_rating' => 'SU',
                'language' => 'Bahasa Indonesia',
                'subtitle' => 'Inggris',
                'trailer_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'poster_path' => '/images/posters/laskar-langit.svg',
                'rating_score' => 8.8,
                'status' => 'NOW_SHOWING',
                'is_featured' => false,
            ],
            [
                'title' => 'Bayangan di Pelabuhan',
                'slug' => 'bayangan-di-pelabuhan',
                'synopsis' => 'Seorang detektif maritim menyusuri jejak kapal kargo misterius yang menghilang sepuluh tahun lalu di selat berkabut.',
                'duration_minutes' => 118,
                'genre' => 'Thriller, Misteri',
                'age_rating' => 'D17+',
                'language' => 'Bahasa Indonesia',
                'subtitle' => 'Inggris',
                'trailer_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'poster_path' => '/images/posters/bayangan-pelabuhan.svg',
                'rating_score' => 8.4,
                'status' => 'NOW_SHOWING',
                'is_featured' => false,
            ],
            [
                'title' => 'Dune: Sand & Eclipse',
                'slug' => 'dune-sand-eclipse',
                'synopsis' => 'Pertarungan takdir di planet gurun Arrakis mencapai puncak ketika aliansi baru bangkit menghadapi kekaisaran galaksi.',
                'duration_minutes' => 155,
                'genre' => 'Fiksi Ilmiah, Aksi',
                'age_rating' => 'R13+',
                'language' => 'Inggris',
                'subtitle' => 'Bahasa Indonesia',
                'trailer_url' => 'https://www.youtube.com/embed/Way9Dexny3w',
                'poster_path' => '/images/posters/dune-eclipse.svg',
                'rating_score' => 9.0,
                'status' => 'NOW_SHOWING',
                'is_featured' => false,
            ],
            [
                'title' => 'Senja di Stasiun Kota',
                'slug' => 'senja-di-stasiun-kota',
                'synopsis' => 'Dua musisi jalanan yang terpisah oleh waktu bertemu kembali pada malam terakhir sebelum stasiun tua direnovasi.',
                'duration_minutes' => 108,
                'genre' => 'Romansa, Musikal',
                'age_rating' => 'SU',
                'language' => 'Bahasa Indonesia',
                'subtitle' => 'Inggris',
                'trailer_url' => null,
                'poster_path' => '/images/posters/senja-stasiun.svg',
                'rating_score' => 8.6,
                'status' => 'COMING_SOON',
                'is_featured' => false,
            ],
        ];

        $films = [];
        foreach ($filmsData as $f) {
            $films[$f['slug']] = Film::updateOrCreate(['slug' => $f['slug']], $f);
        }

        // 7. Showtimes for next 3 days across all 3 studios (avoiding overlap)
        if (Showtime::count() === 0) {
            $nowShowing = [
                $films['oppenheimer-horizon'],
                $films['laskar-langit-nusantara'],
                $films['bayangan-di-pelabuhan'],
                $films['dune-sand-eclipse'],
            ];

            for ($dayOffset = 0; $dayOffset < 3; $dayOffset++) {
                $baseDate = now('Asia/Jakarta')->startOfDay()->addDays($dayOffset);

                $slots = [
                    // Studio 1 REGULAR
                    ['studio' => $studios['REGULAR'], 'film' => $nowShowing[1], 'hour' => 13, 'minute' => 0],
                    ['studio' => $studios['REGULAR'], 'film' => $nowShowing[2], 'hour' => 16, 'minute' => 15],
                    ['studio' => $studios['REGULAR'], 'film' => $nowShowing[0], 'hour' => 19, 'minute' => 30],
                    // Studio 2 PREMIERE
                    ['studio' => $studios['PREMIERE'], 'film' => $nowShowing[0], 'hour' => 14, 'minute' => 0],
                    ['studio' => $studios['PREMIERE'], 'film' => $nowShowing[3], 'hour' => 18, 'minute' => 0],
                    ['studio' => $studios['PREMIERE'], 'film' => $nowShowing[2], 'hour' => 21, 'minute' => 15],
                    // Studio 3 IMAX
                    ['studio' => $studios['IMAX'], 'film' => $nowShowing[3], 'hour' => 13, 'minute' => 30],
                    ['studio' => $studios['IMAX'], 'film' => $nowShowing[0], 'hour' => 17, 'minute' => 0],
                    ['studio' => $studios['IMAX'], 'film' => $nowShowing[3], 'hour' => 20, 'minute' => 45],
                ];

                foreach ($slots as $slot) {
                    $startsAt = $baseDate->copy()->setTime($slot['hour'], $slot['minute'])->utc();
                    // Ensure today's first slots stay in the future so users can always book immediately
                    if ($dayOffset === 0 && $startsAt->isPast()) {
                        continue;
                    }
                    $endsAt = $startsAt->copy()->addMinutes($slot['film']->duration_minutes);
                    Showtime::create([
                        'film_id' => $slot['film']->id,
                        'studio_id' => $slot['studio']->id,
                        'layout_version' => $slot['studio']->layout_version,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'base_price' => PricingRule::resolvePrice($slot['studio']->studio_type, $startsAt),
                        'status' => 'ACTIVE',
                    ]);
                }
            }

            // Guarantee at least one upcoming showtime in ~2 hours for each studio today (easy testing)
            foreach (['REGULAR' => $nowShowing[1], 'PREMIERE' => $nowShowing[0], 'IMAX' => $nowShowing[3]] as $type => $film) {
                $studio = $studios[$type];
                $startsAt = now()->addMinutes(90)->startOfMinute();
                $endsAt = $startsAt->copy()->addMinutes($film->duration_minutes);
                $hasConflict = Showtime::where('studio_id', $studio->id)
                    ->where('status', 'ACTIVE')
                    ->where('starts_at', '<', $endsAt->copy()->addMinutes(20))
                    ->where('ends_at', '>', $startsAt->copy()->subMinutes(20))
                    ->exists();

                if (!$hasConflict) {
                    Showtime::create([
                        'film_id' => $film->id,
                        'studio_id' => $studio->id,
                        'layout_version' => $studio->layout_version,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'base_price' => PricingRule::resolvePrice($studio->studio_type, $startsAt),
                        'status' => 'ACTIVE',
                    ]);
                }
            }
        }
    }
}
