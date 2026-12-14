<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Film extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'synopsis',
        'duration_minutes',
        'genre',
        'age_rating',
        'language',
        'subtitle',
        'trailer_url',
        'poster_path',
        'rating_score',
        'status',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'rating_score' => 'decimal:1',
        ];
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }

    public function upcomingShowtimes(): HasMany
    {
        return $this->hasMany(Showtime::class)
            ->where('status', 'ACTIVE')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at');
    }

    public function posterUrl(): string
    {
        if (!$this->poster_path) {
            return '';
        }
        if (str_starts_with($this->poster_path, 'http') || str_starts_with($this->poster_path, '/')) {
            return $this->poster_path;
        }
        return route('posters.show', ['filename' => basename($this->poster_path)]);
    }
}
