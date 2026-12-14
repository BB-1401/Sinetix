<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketValidation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'ticket_code_input',
        'showtime_id',
        'studio_id',
        'staff_id',
        'shift_id',
        'result',
        'reason',
        'validated_at',
    ];

    protected function casts(): array
    {
        return ['validated_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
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
