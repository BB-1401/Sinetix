<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingRule extends Model
{
    protected $fillable = ['studio_type', 'day_category', 'price'];

    public static function resolvePrice(string $studioType, \DateTimeInterface $date): int
    {
        $carbon = \Carbon\Carbon::instance($date)->timezone('Asia/Jakarta');
        $isHoliday = Holiday::whereDate('date', $carbon->toDateString())->exists();

        if ($isHoliday || $carbon->isWeekend()) {
            $category = 'WEEKEND_HOLIDAY';
        } elseif ($carbon->isFriday()) {
            $category = 'FRIDAY';
        } else {
            $category = 'WEEKDAY';
        }

        $rule = static::where('studio_type', $studioType)
            ->where('day_category', $category)
            ->first();

        if ($rule) {
            return (int) $rule->price;
        }

        return match ($studioType) {
            'PREMIERE' => 100000,
            'IMAX' => 75000,
            default => 50000,
        };
    }
}
