<?php

namespace App\Services\SeatLayout;

use App\Models\Seat;
use App\Models\Studio;
use App\Models\StudioLayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SeatSync
{
    public function __construct(
        private readonly LayoutGenerator $generator,
        private readonly LayoutValidator $validator,
    ) {}

    /**
     * Persist a new layout version and expand seats for a studio.
     */
    public function saveLayout(
        Studio $studio,
        array $layoutJson,
        array $inactiveLabels = [],
        ?User $actor = null,
        bool $incrementVersion = true,
    ): StudioLayout {
        $errors = $this->validator->validate($studio->studio_type, $layoutJson, $inactiveLabels);
        if (!empty($errors)) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        return DB::transaction(function () use ($studio, $layoutJson, $inactiveLabels, $actor, $incrementVersion) {
            $version = $incrementVersion ? ($studio->layout_version + 1) : $studio->layout_version;

            if ($incrementVersion) {
                $studio->layout_version = $version;
                $studio->save();
            }

            $layout = StudioLayout::updateOrCreate(
                ['studio_id' => $studio->id, 'layout_version' => $version],
                [
                    'template' => $studio->studio_type,
                    'layout_json' => $layoutJson,
                    'created_by' => $actor?->id,
                    'created_at' => now(),
                ]
            );

            Seat::where('studio_id', $studio->id)
                ->where('layout_version', $version)
                ->delete();

            $expanded = $this->generator->expandSeats($layoutJson, $inactiveLabels);
            $now = now();
            $rows = array_map(fn ($seat) => [
                'studio_id' => $studio->id,
                'layout_version' => $version,
                'row_label' => $seat['row_label'],
                'seat_number' => $seat['seat_number'],
                'label' => $seat['label'],
                'grid_row' => $seat['grid_row'],
                'grid_col' => $seat['grid_col'],
                'seat_shape' => $seat['seat_shape'],
                'seat_zone' => $seat['seat_zone'],
                'is_active' => $seat['is_active'],
                'created_at' => $now,
                'updated_at' => $now,
            ], $expanded);

            foreach (array_chunk($rows, 100) as $chunk) {
                Seat::insert($chunk);
            }

            return $layout;
        });
    }

    public function initializeDefaultLayout(Studio $studio, ?User $actor = null): StudioLayout
    {
        $layoutJson = $this->generator->generateDefault($studio->studio_type);
        return $this->saveLayout($studio, $layoutJson, [], $actor, false);
    }
}
