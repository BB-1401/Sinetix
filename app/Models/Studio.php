<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Studio extends Model
{
    protected $fillable = [
        'name',
        'studio_type',
        'layout_version',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function layouts(): HasMany
    {
        return $this->hasMany(StudioLayout::class);
    }

    public function currentLayout(): ?StudioLayout
    {
        return $this->layouts()->where('layout_version', $this->layout_version)->first();
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }

    public function currentSeats(): HasMany
    {
        return $this->hasMany(Seat::class)->where('layout_version', $this->layout_version);
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }

    public function isLayoutLocked(): bool
    {
        return $this->showtimes()
            ->where('status', 'ACTIVE')
            ->where('starts_at', '>', now())
            ->whereHas('bookings', fn ($q) => $q->whereIn('status', ['PENDING', 'CONFIRMED', 'PARTIALLY_REFUNDED']))
            ->exists();
    }

    public function typeLabel(): string
    {
        return match ($this->studio_type) {
            'REGULAR' => 'Reguler',
            'PREMIERE' => 'Premiere',
            'IMAX' => 'IMAX',
            default => $this->studio_type,
        };
    }
}
