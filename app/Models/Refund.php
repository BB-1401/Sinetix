<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = [
        'booking_id',
        'ticket_id',
        'refund_method',
        'status',
        'reason',
        'ticket_price',
        'refund_percentage',
        'refund_amount',
        'cancellation_fee',
        'service_fee_retained',
        'service_fee_refunded',
        'shift_id',
        'processed_by',
        'identity_verified',
        'batch_id',
        'reject_reason',
        'claim_expires_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'identity_verified' => 'boolean',
            'claim_expires_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(StaffShift::class, 'shift_id');
    }
}
