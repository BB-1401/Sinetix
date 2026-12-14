<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffShift extends Model
{
    protected $fillable = [
        'staff_id',
        'opening_cash',
        'expected_cash',
        'closing_cash',
        'variance',
        'note',
        'status',
        'opened_at',
        'closed_at',
        'verified_by',
        'verified_at',
        'verify_note',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'shift_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'shift_id');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'OPEN' && $this->opened_at->diffInHours(now()) >= 12;
    }

    public function recalculateExpectedCash(): int
    {
        $cashIn = (int) $this->payments()->where('status', 'PAID')->sum('amount');
        $cashOut = (int) $this->refunds()->where('status', 'PROCESSED')->where('refund_method', 'CASH')->sum('refund_amount');
        $expected = (int) $this->opening_cash + $cashIn - $cashOut;
        $this->expected_cash = max(0, $expected);
        $this->save();

        return $this->expected_cash;
    }
}
