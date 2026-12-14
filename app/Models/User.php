<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'email_verified_at',
        'otp_code',
        'otp_expires_at',
        'failed_login_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(StaffShift::class, 'staff_id');
    }

    public function openShift(): HasOne
    {
        return $this->hasOne(StaffShift::class, 'staff_id')->where('status', 'OPEN');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isCustomer(): bool
    {
        return $this->role === 'CUSTOMER';
    }

    public function isStaff(): bool
    {
        return $this->role === 'STAFF';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function canValidate(): bool
    {
        return $this->isStaff() && (bool) $this->staffProfile?->can_validate;
    }

    public function canCashier(): bool
    {
        return $this->isStaff() && (bool) $this->staffProfile?->can_cashier;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function maskedEmail(): string
    {
        $parts = explode('@', $this->email);
        if (count($parts) !== 2) {
            return '***';
        }
        $local = $parts[0];
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));
        return $prefix . '***@' . $parts[1];
    }

    public function maskedPhone(): string
    {
        if (!$this->phone) {
            return '-';
        }
        $len = strlen($this->phone);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }
        return substr($this->phone, 0, 4) . str_repeat('*', $len - 7) . substr($this->phone, -3);
    }

    public function shortName(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        if (count($parts) <= 1) {
            return $this->name;
        }
        return $parts[0] . ' ' . mb_substr($parts[1], 0, 1) . '.';
    }
}
