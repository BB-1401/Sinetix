<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['key', 'value', 'label', 'description', 'updated_by', 'updated_at'];

    protected function casts(): array
    {
        return ['updated_at' => 'datetime'];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $record = static::find($key);
        if (!$record) {
            return $default;
        }
        return $record->value;
    }

    public static function getInt(string $key, int $default): int
    {
        return (int) static::getValue($key, $default);
    }

    public static function getBool(string $key, bool $default): bool
    {
        $val = static::getValue($key, $default ? '1' : '0');
        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function policySnapshot(): array
    {
        return [
            'service_fee_per_seat' => static::getInt('service_fee_per_seat', 3000),
            'service_fee_walkin_enabled' => static::getBool('service_fee_walkin_enabled', true),
            'refund_tier_gt_24h' => static::getInt('refund_tier_gt_24h', 75),
            'refund_tier_3_24h' => static::getInt('refund_tier_3_24h', 50),
            'refund_tier_lt_3h' => static::getInt('refund_tier_lt_3h', 25),
            'cash_refund_claim_days' => static::getInt('cash_refund_claim_days', 30),
        ];
    }
}
