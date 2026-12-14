<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'booking_id',
        'booking_seat_id',
        'showtime_id',
        'seat_id',
        'ticket_code',
        'qr_signature',
        'status',
        'used_at',
        'validated_by',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function bookingSeat(): BelongsTo
    {
        return $this->belongsTo(BookingSeat::class);
    }

    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(TicketValidation::class);
    }

    public function reprints(): HasMany
    {
        return $this->hasMany(TicketReprint::class);
    }

    public static function signCode(string $ticketCode, int $bookingId, int $seatId): string
    {
        $secret = config('app.key', 'sinetix-local-secret');
        return hash_hmac('sha256', "{$ticketCode}|{$bookingId}|{$seatId}", $secret);
    }

    public function verifySignature(?string $signature = null): bool
    {
        $expected = static::signCode($this->ticket_code, $this->booking_id, $this->seat_id);
        return hash_equals($expected, $signature ?? $this->qr_signature);
    }

    public function qrPayload(): string
    {
        return $this->ticket_code . '.' . substr($this->qr_signature, 0, 16);
    }
}
