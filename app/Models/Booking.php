<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'showtime_id',
        'channel',
        'created_by_staff_id',
        'walkin_name',
        'walkin_email',
        'status',
        'ticket_subtotal',
        'service_fee_total',
        'total_amount',
        'policy_snapshot',
        'hold_expires_at',
        'pay_deadline_at',
        'confirmed_at',
        'terms_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'policy_snapshot' => 'array',
            'hold_expires_at' => 'datetime',
            'pay_deadline_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }

    public function staffCreator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_staff_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function customerDisplayName(bool $masked = false): string
    {
        if ($this->user) {
            return $masked ? $this->user->shortName() : $this->user->name;
        }
        return $this->walkin_name ?: 'Pelanggan Walk-in';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'PENDING' => 'Menunggu pembayaran',
            'CONFIRMED' => 'Lunas',
            'PARTIALLY_REFUNDED' => 'Sebagian dibatalkan',
            'USED' => 'Sudah dipakai',
            'EXPIRED' => 'Kedaluwarsa',
            'CANCELLED' => 'Dibatalkan',
            'REFUNDED' => 'Dana dikembalikan',
            default => $this->status,
        };
    }
}
