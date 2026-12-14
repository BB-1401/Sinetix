<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\PricingRule;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Services\SeatLayout\LayoutGenerator;
use App\Services\SeatLayout\LayoutValidator;
use App\Services\SeatLayout\SeatSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    // AD-03 Daftar Film
    public function films(Request $request)
    {
        $query = Film::withCount(['upcomingShowtimes']);
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where('title', 'like', "%{$q}%");
        }
        $films = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        return view('admin.films.index', compact('films'));
    }

    public function createFilm()
    {
        return view('admin.films.form', ['film' => new Film(['status' => 'NOW_SHOWING', 'age_rating' => 'R13+', 'language' => 'Bahasa Indonesia'])]);
    }

    public function storeFilm(Request $request)
    {
        $data = $this->validateFilm($request);
        $data['slug'] = Str::slug($data['title']) . '-' . strtolower(Str::random(4));

        if ($request->hasFile('poster')) {
            $data['poster_path'] = $this->storePoster($request->file('poster'));
        } else {
            $data['poster_path'] = '/images/posters/laskar-langit.svg';
        }

        $film = Film::create($data);
        AuditLog::record('FILM_CREATED', "Menambahkan film {$film->title}", 'Film', $film->id, null, $film->only(['title', 'status', 'duration_minutes']));

        return redirect()->route('admin.films.index')->with('toast', "Film \"{$film->title}\" berhasil disimpan.");
    }

    public function editFilm(Film $film)
    {
        return view('admin.films.form', compact('film'));
    }

    public function updateFilm(Request $request, Film $film)
    {
        $old = $film->only(['title', 'status', 'duration_minutes', 'age_rating']);
        $data = $this->validateFilm($request);

        if ($data['status'] === 'ARCHIVED' && $film->upcomingShowtimes()->exists()) {
            return back()->withInput()->with('error', 'Film tidak dapat diarsipkan selama masih memiliki jadwal aktif mendatang. Batalkan jadwal terlebih dahulu di menu Pembatalan Jadwal.');
        }

        if ($request->hasFile('poster')) {
            $data['poster_path'] = $this->storePoster($request->file('poster'));
        }

        $film->update($data);
        AuditLog::record('FILM_UPDATED', "Memperbarui film {$film->title}", 'Film', $film->id, $old, $film->only(['title', 'status', 'duration_minutes', 'age_rating']));

        return redirect()->route('admin.films.index')->with('toast', "Film \"{$film->title}\" berhasil diperbarui.");
    }

    public function archiveFilm(Film $film)
    {
        if ($film->upcomingShowtimes()->exists()) {
            return back()->with('error', 'Film masih memiliki jadwal aktif mendatang. Batalkan jadwalnya terlebih dahulu di menu Pembatalan Jadwal.');
        }
        $old = ['status' => $film->status];
        $film->update(['status' => 'ARCHIVED']);
        AuditLog::record('FILM_ARCHIVED', "Mengarsipkan film {$film->title}", 'Film', $film->id, $old, ['status' => 'ARCHIVED']);

        return back()->with('toast', "Film \"{$film->title}\" diarsipkan.");
    }

    // AD-05 Daftar Studio
    public function studios()
    {
        $studios = Studio::withCount(['currentSeats as total_seats', 'currentSeats as inactive_seats' => fn ($q) => $q->where('is_active', false)])
            ->orderBy('name')
            ->get()
            ->map(function (Studio $studio) {
                $studio->locked = $studio->isLayoutLocked();
                $studio->upcoming_count = $studio->showtimes()->where('status', 'ACTIVE')->where('starts_at', '>', now())->count();
                return $studio;
            });

        return view('admin.studios.index', compact('studios'));
    }

    public function storeStudio(Request $request, SeatSync $seatSync)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:studios,name'],
            'studio_type' => ['required', 'in:REGULAR,PREMIERE,IMAX'],
        ]);

        $studio = Studio::create([
            'name' => $data['name'],
            'studio_type' => $data['studio_type'],
            'layout_version' => 1,
            'is_active' => true,
        ]);

        $seatSync->initializeDefaultLayout($studio, auth()->user());
        AuditLog::record('STUDIO_CREATED', "Membuat {$studio->name} ({$studio->studio_type})", 'Studio', $studio->id, null, $studio->toArray());

        return redirect()->route('admin.studios.layout', $studio)->with('toast', "{$studio->name} dibuat dengan template {$studio->typeLabel()}.");
    }

    // AD-06 Editor Denah Kursi
    public function editLayout(Studio $studio, LayoutGenerator $generator)
    {
        $layout = $studio->currentLayout()?->layout_json ?? $generator->generateDefault($studio->studio_type);
        $defaultTemplate = $generator->generateDefault($studio->studio_type);
        $inactiveLabels = $studio->currentSeats()->where('is_active', false)->pluck('label')->all();
        $isLocked = $studio->isLayoutLocked();
        $ranges = LayoutGenerator::TYPE_RANGES[$studio->studio_type];

        return view('admin.studios.layout-editor', compact('studio', 'layout', 'defaultTemplate', 'inactiveLabels', 'isLocked', 'ranges'));
    }

    public function getLayoutJson(Studio $studio)
    {
        return response()->json([
            'studio' => $studio,
            'layout' => $studio->currentLayout()?->layout_json,
            'inactiveLabels' => $studio->currentSeats()->where('is_active', false)->pluck('label')->all(),
            'isLocked' => $studio->isLayoutLocked(),
        ]);
    }

    public function updateLayoutJson(Request $request, Studio $studio, SeatSync $seatSync, LayoutValidator $validator)
    {
        if ($studio->isLayoutLocked()) {
            return response()->json(['message' => 'Layout terkunci karena ada booking aktif pada jadwal mendatang.'], 422);
        }

        $data = $request->validate([
            'layout_json' => ['required', 'array'],
            'inactive_labels' => ['array'],
            'inactive_labels.*' => ['string'],
        ]);

        $errors = $validator->validate($studio->studio_type, $data['layout_json'], $data['inactive_labels'] ?? []);
        if (!empty($errors)) {
            return response()->json(['message' => implode(' ', $errors), 'errors' => $errors], 422);
        }

        $oldVersion = $studio->layout_version;
        $seatSync->saveLayout($studio, $data['layout_json'], $data['inactive_labels'] ?? [], auth()->user(), true);

        AuditLog::record(
            'STUDIO_LAYOUT_UPDATED',
            "Memperbarui denah {$studio->name} (v{$oldVersion} -> v{$studio->layout_version})",
            'Studio',
            $studio->id,
            ['layout_version' => $oldVersion],
            ['layout_version' => $studio->layout_version, 'inactive_count' => count($data['inactive_labels'] ?? [])]
        );

        return response()->json(['ok' => true, 'layout_version' => $studio->layout_version]);
    }

    public function changeStudioType(Request $request, Studio $studio, SeatSync $seatSync, LayoutGenerator $generator)
    {
        if ($studio->isLayoutLocked()) {
            return back()->with('error', 'Tipe studio dan layout terkunci karena masih ada booking aktif pada jadwal mendatang.');
        }

        $data = $request->validate([
            'studio_type' => ['required', 'in:REGULAR,PREMIERE,IMAX'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($data['password'], auth()->user()->password)) {
            return back()->with('error', 'Kata sandi konfirmasi tidak sesuai.');
        }

        $oldType = $studio->studio_type;
        $studio->studio_type = $data['studio_type'];
        $studio->save();

        $newLayout = $generator->generateDefault($studio->studio_type);
        $seatSync->saveLayout($studio, $newLayout, [], auth()->user(), true);

        AuditLog::record(
            'STUDIO_TYPE_CHANGED',
            "Mengganti tipe {$studio->name}: {$oldType} -> {$studio->studio_type} (denah direset)",
            'Studio',
            $studio->id,
            ['studio_type' => $oldType],
            ['studio_type' => $studio->studio_type, 'layout_version' => $studio->layout_version],
            $data['reason']
        );

        return redirect()->route('admin.studios.layout', $studio)->with('toast', "Tipe studio diubah ke {$studio->typeLabel()} dan denah direset ke template standar.");
    }

    // AD-07 Jadwal Tayang
    public function showtimes(Request $request)
    {
        $date = $request->query('tanggal', now('Asia/Jakarta')->toDateString());
        $query = Showtime::with(['film', 'studio'])->orderBy('starts_at');

        if ($request->filled('tanggal')) {
            $start = \Carbon\Carbon::parse($date, 'Asia/Jakarta')->startOfDay()->utc();
            $end = \Carbon\Carbon::parse($date, 'Asia/Jakarta')->endOfDay()->utc();
            $query->whereBetween('starts_at', [$start, $end]);
        }
        if ($studioId = $request->query('studio_id')) {
            $query->where('studio_id', $studioId);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $showtimes = $query->paginate(20)->withQueryString();
        $studios = Studio::orderBy('name')->get();

        return view('admin.showtimes.index', compact('showtimes', 'studios', 'date'));
    }

    // AD-08 Buat Jadwal (Tunggal / Massal + Validasi Bentrok Durasi + 20 mnt)
    public function createShowtime()
    {
        $films = Film::whereIn('status', ['NOW_SHOWING', 'COMING_SOON'])->orderBy('title')->get();
        $studios = Studio::where('is_active', true)->withCount('currentSeats')->orderBy('name')->get();

        return view('admin.showtimes.create', compact('films', 'studios'));
    }

    public function storeShowtime(Request $request)
    {
        $data = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'studio_id' => ['required', 'exists:studios,id'],
            'date_from' => ['required', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'times' => ['required', 'string'], // comma-separated e.g. "13:00, 16:30, 19:45"
            'custom_price' => ['nullable', 'integer', 'min:10000'],
        ]);

        $film = Film::findOrFail($data['film_id']);
        $studio = Studio::findOrFail($data['studio_id']);
        $dateFrom = \Carbon\Carbon::parse($data['date_from'], 'Asia/Jakarta')->startOfDay();
        $dateTo = $data['date_to'] ? \Carbon\Carbon::parse($data['date_to'], 'Asia/Jakarta')->startOfDay() : $dateFrom->copy();

        $timeList = array_values(array_filter(array_map('trim', explode(',', $data['times']))));
        $candidates = [];
        $conflicts = [];

        for ($day = $dateFrom->copy(); $day->lte($dateTo); $day->addDay()) {
            foreach ($timeList as $hm) {
                if (!preg_match('/^\d{2}:\d{2}$/', $hm)) {
                    return back()->withInput()->with('error', "Format jam tidak valid: {$hm}. Gunakan HH:MM (mis. 14:00, 19:30).");
                }
                [$h, $m] = explode(':', $hm);
                $startsAt = $day->copy()->setTime((int) $h, (int) $m)->utc();
                $endsAt = $startsAt->copy()->addMinutes($film->duration_minutes);

                // Check conflict against DB (duration + 20 min buffer per ADM-10)
                $existing = Showtime::where('studio_id', $studio->id)
                    ->where('status', 'ACTIVE')
                    ->where('starts_at', '<', $endsAt->copy()->addMinutes(20))
                    ->where('ends_at', '>', $startsAt->copy()->subMinutes(20))
                    ->first();

                if ($existing) {
                    $conflicts[] = sprintf(
                        '%s · %s %s bentrok dengan jadwal %s–%s',
                        $studio->name,
                        $startsAt->timezone('Asia/Jakarta')->format('d M'),
                        $hm,
                        $existing->starts_at->timezone('Asia/Jakarta')->format('H:i'),
                        $existing->ends_at->timezone('Asia/Jakarta')->format('H:i')
                    );
                }

                // Also check internal batch overlap
                foreach ($candidates as $cand) {
                    if ($cand['starts_at']->lt($endsAt->copy()->addMinutes(20)) && $cand['ends_at']->gt($startsAt->copy()->subMinutes(20))) {
                        $conflicts[] = "Bentrok internal batch di {$studio->name} pada {$startsAt->timezone('Asia/Jakarta')->format('d M H:i')}.";
                    }
                }

                $candidates[] = [
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'base_price' => $data['custom_price'] ?: PricingRule::resolvePrice($studio->studio_type, $startsAt),
                ];
            }
        }

        if (!empty($conflicts)) {
            return back()->withInput()->with('conflicts', array_unique($conflicts));
        }

        foreach ($candidates as $c) {
            Showtime::create([
                'film_id' => $film->id,
                'studio_id' => $studio->id,
                'layout_version' => $studio->layout_version,
                'starts_at' => $c['starts_at'],
                'ends_at' => $c['ends_at'],
                'base_price' => $c['base_price'],
                'status' => 'ACTIVE',
            ]);
        }

        AuditLog::record('SHOWTIMES_CREATED', "Membuat " . count($candidates) . " jadwal {$film->title} di {$studio->name}", 'Showtime', $studio->id);

        return redirect()->route('admin.showtimes.index')->with('toast', count($candidates) . ' jadwal tayang berhasil dibuat.');
    }

    // AD-07A Denah Kursi Real-Time Admin (Baca-saja)
    public function showtimeSeatmap(Showtime $showtime)
    {
        $showtime->load(['film', 'studio']);
        return view('admin.showtimes.seatmap-realtime', compact('showtime'));
    }

    public function showtimeSeatmapJson(Showtime $showtime)
    {
        $layout = $showtime->layout();
        $seats = Seat::where('studio_id', $showtime->studio_id)
            ->where('layout_version', $showtime->layout_version)
            ->orderBy('grid_row')
            ->orderBy('grid_col')
            ->get();

        $activeBs = BookingSeat::where('showtime_id', $showtime->id)
            ->whereIn('seat_status', ['HELD', 'BOOKED'])
            ->with(['booking.user', 'ticket'])
            ->get()
            ->keyBy('seat_id');

        $counts = ['total' => 0, 'available' => 0, 'held' => 0, 'booked' => 0, 'unavailable' => 0];
        $payloadSeats = $seats->map(function (Seat $seat) use ($activeBs, &$counts) {
            $counts['total']++;
            $bs = $activeBs->get($seat->id);
            if (!$seat->is_active) {
                $status = 'UNAVAILABLE';
                $counts['unavailable']++;
            } elseif ($bs) {
                $status = $bs->seat_status;
                $counts[strtolower($status)]++;
            } else {
                $status = 'AVAILABLE';
                $counts['available']++;
            }

            return [
                'id' => $seat->id,
                'label' => $seat->label,
                'grid_row' => $seat->grid_row,
                'grid_col' => $seat->grid_col,
                'seat_shape' => $seat->seat_shape,
                'seat_zone' => $seat->seat_zone,
                'status' => $status,
                'booking_code' => $bs?->booking?->booking_code,
                'customer_masked' => $bs?->booking?->customerDisplayName(true),
                'ticket_status' => $bs?->ticket?->status,
            ];
        })->values();

        $recentLogs = BookingSeat::where('showtime_id', $showtime->id)
            ->with(['seat', 'booking'])
            ->latest('updated_at')
            ->limit(15)
            ->get()
            ->map(fn ($bs) => [
                'seat' => $bs->seat->label,
                'status' => $bs->seat_status,
                'booking_code' => $bs->booking?->booking_code,
                'time' => $bs->updated_at->timezone('Asia/Jakarta')->format('H:i:s'),
            ]);

        return response()->json([
            'layout' => $layout?->layout_json,
            'seats' => $payloadSeats,
            'counts' => $counts,
            'logs' => $recentLogs,
            'serverTime' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    private function validateFilm(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'synopsis' => ['required', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'genre' => ['required', 'string', 'max:120'],
            'age_rating' => ['required', 'in:SU,R13+,D17+,D21+'],
            'language' => ['required', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:80'],
            'trailer_url' => ['nullable', 'url', 'max:255'],
            'rating_score' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'status' => ['required', 'in:COMING_SOON,NOW_SHOWING,ARCHIVED'],
            'is_featured' => ['nullable', 'boolean'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]) + ['is_featured' => $request->boolean('is_featured')];
    }

    private function storePoster($file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $filename = Str::uuid() . '.' . $ext;
        $file->storeAs('posters', $filename, 'local');
        return $filename;
    }
}
