<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Showtime extends Model
{
    protected $fillable = [
        'film_id',
        'studio_id',
        'layout_version',
        'starts_at',
        'ends_at',
        'base_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class, 'studio_id', 'studio_id')
            ->where('seats.layout_version', $this->layout_version);
    }

    public function layout(): ?StudioLayout
    {
        return StudioLayout::where('studio_id', $this->studio_id)
            ->where('layout_version', $this->layout_version)
            ->first();
    }

    public function hasActiveBookings(): bool
    {
        return $this->bookings()
            ->whereIn('status', ['PENDING', 'CONFIRMED', 'PARTIALLY_REFUNDED'])
            ->exists();
    }

    public function isValidationWindowOpen(): bool
    {
        $openBefore = SystemSetting::getInt('validation_open_minutes', 30);
        $graceAfter = SystemSetting::getInt('validation_grace_minutes', 15);
        $now = now();

        return $now->between(
            $this->starts_at->copy()->subMinutes($openBefore),
            $this->starts_at->copy()->addMinutes($graceAfter)
        );
    }

    public function activeCapacity(): int
    {
        return Seat::where('studio_id', $this->studio_id)
            ->where('layout_version', $this->layout_version)
            ->where('is_active', true)
            ->count();
    }

    public function occupiedCount(): int
    {
        return $this->bookingSeats()
            ->whereIn('seat_status', ['HELD', 'BOOKED'])
            ->count();
    }
}
