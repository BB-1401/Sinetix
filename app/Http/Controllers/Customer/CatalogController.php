<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Showtime;
use App\Services\Booking\ReleaseExpiredHolds;
use App\Services\SeatLayout\LayoutGenerator;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $selectedDate = $request->query('tanggal', now('Asia/Jakarta')->toDateString());
        $selectedGenre = $request->query('genre');
        $selectedStudioType = $request->query('tipe');
        $search = trim((string) $request->query('q', ''));

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $d = now('Asia/Jakarta')->startOfDay()->addDays($i);
            $dates[] = [
                'value' => $d->toDateString(),
                'day' => $i === 0 ? 'Hari ini' : ($i === 1 ? 'Besok' : $d->translatedFormat('D')),
                'date' => $d->translatedFormat('d M'),
            ];
        }

        $featured = Film::where('status', 'NOW_SHOWING')
            ->orderByDesc('is_featured')
            ->orderByDesc('rating_score')
            ->first();

        $dayStart = \Carbon\Carbon::parse($selectedDate, 'Asia/Jakarta')->startOfDay()->utc();
        $dayEnd = \Carbon\Carbon::parse($selectedDate, 'Asia/Jakarta')->endOfDay()->utc();

        $nowShowingQuery = Film::where('status', 'NOW_SHOWING')
            ->with(['showtimes' => function ($q) use ($dayStart, $dayEnd, $selectedStudioType) {
                $q->where('status', 'ACTIVE')
                    ->whereBetween('starts_at', [$dayStart, $dayEnd])
                    ->with('studio')
                    ->orderBy('starts_at');
                if ($selectedStudioType) {
                    $q->whereHas('studio', fn ($sq) => $sq->where('studio_type', $selectedStudioType));
                }
            }]);

        if ($selectedGenre) {
            $nowShowingQuery->where('genre', 'like', "%{$selectedGenre}%");
        }
        if ($search !== '') {
            $nowShowingQuery->where('title', 'like', "%{$search}%");
        }
        if ($selectedStudioType) {
            $nowShowingQuery->whereHas('showtimes', function ($q) use ($dayStart, $dayEnd, $selectedStudioType) {
                $q->where('status', 'ACTIVE')
                    ->whereBetween('starts_at', [$dayStart, $dayEnd])
                    ->whereHas('studio', fn ($sq) => $sq->where('studio_type', $selectedStudioType));
            });
        }

        $nowShowing = $nowShowingQuery->orderByDesc('is_featured')->orderBy('title')->get();
        $comingSoon = Film::where('status', 'COMING_SOON')->orderBy('title')->get();

        $genres = Film::where('status', 'NOW_SHOWING')
            ->pluck('genre')
            ->flatMap(fn ($g) => array_map('trim', explode(',', $g)))
            ->unique()
            ->sort()
            ->values();

        return view('customer.home', compact(
            'featured',
            'nowShowing',
            'comingSoon',
            'dates',
            'genres',
            'selectedDate',
            'selectedGenre',
            'selectedStudioType',
            'search'
        ));
    }

    public function show(Request $request, Film $film, ReleaseExpiredHolds $releaser)
    {
        $releaser->run();

        $selectedDate = $request->query('tanggal', now('Asia/Jakarta')->toDateString());
        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $d = now('Asia/Jakarta')->startOfDay()->addDays($i);
            $dates[] = [
                'value' => $d->toDateString(),
                'day' => $i === 0 ? 'Hari ini' : ($i === 1 ? 'Besok' : $d->translatedFormat('D')),
                'date' => $d->translatedFormat('d M'),
            ];
        }

        $dayStart = \Carbon\Carbon::parse($selectedDate, 'Asia/Jakarta')->startOfDay()->utc();
        $dayEnd = \Carbon\Carbon::parse($selectedDate, 'Asia/Jakarta')->endOfDay()->utc();

        $showtimes = Showtime::where('film_id', $film->id)
            ->where('status', 'ACTIVE')
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->with('studio')
            ->orderBy('starts_at')
            ->get()
            ->map(function (Showtime $st) {
                $cap = $st->activeCapacity();
                $occ = $st->occupiedCount();
                $st->remaining_seats = max(0, $cap - $occ);
                $st->capacity = $cap;
                $st->is_past = $st->starts_at->isPast();
                return $st;
            });

        $groupedShowtimes = $showtimes->groupBy(fn (Showtime $st) => $st->studio->studio_type);

        return view('customer.film-detail', compact('film', 'dates', 'selectedDate', 'groupedShowtimes'));
    }

    public function seatmapDemo(LayoutGenerator $generator)
    {
        $templates = [];
        foreach (['REGULAR', 'PREMIERE', 'IMAX'] as $type) {
            $layout = $generator->generateDefault($type);
            $seats = collect($generator->expandSeats($layout, $type === 'REGULAR' ? ['B3'] : []))
                ->values()
                ->map(function ($s, $idx) {
                    $status = !$s['is_active'] ? 'UNAVAILABLE' : 'AVAILABLE';
                    if ($status === 'AVAILABLE' && in_array($idx, [14, 15], true)) {
                        $status = 'BOOKED';
                    } elseif ($status === 'AVAILABLE' && $idx === 20) {
                        $status = 'HELD';
                    }
                    return $s + ['id' => $idx + 1, 'status' => $status];
                })
                ->all();
            $templates[$type] = ['layout' => $layout, 'seats' => $seats];
        }

        return view('customer.seatmap-demo', compact('templates'));
    }
}
