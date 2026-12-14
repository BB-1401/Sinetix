<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    protected $fillable = [
        'user_id',
        'can_validate',
        'can_cashier',
        'must_change_password',
        'activation_token',
    ];

    protected function casts(): array
    {
        return [
            'can_validate' => 'boolean',
            'can_cashier' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
