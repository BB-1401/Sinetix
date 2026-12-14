<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffIncidentReport extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'staff_id',
        'studio_id',
        'booking_code',
        'ticket_code',
        'note',
        'status',
        'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }
}
