<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowtimeCancellation extends Model
{
    protected $fillable = [
        'showtime_id',
        'batch_id',
        'reason',
        'note',
        'cancelled_by',
        'affected_bookings',
        'affected_seats',
        'total_refund',
        'status',
    ];

    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
