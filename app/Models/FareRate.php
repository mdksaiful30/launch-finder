<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * কেন্দ্রীয় ভাড়ার হার — বিআইডব্লিউটিএ/নৌপরিবহন মন্ত্রণালয়ের প্রজ্ঞাপন।
 * একটি মাত্র রেকর্ড is_active = true থাকে; সমস্ত ভাড়া এই হার থেকে হিসাব হয়।
 */
class FareRate extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'issued_on' => 'date',
        'effective_from' => 'date',
        'is_active' => 'boolean',
        'threshold_km' => 'float',
        'launch_rate_first' => 'float',
        'launch_rate_after' => 'float',
        'launch_min_fare' => 'float',
        'speed_step_km' => 'float',
        'speed_calm_first' => 'float',
        'speed_calm_second' => 'float',
        'speed_calm_rest' => 'float',
        'speed_rough_first' => 'float',
        'speed_rough_rest' => 'float',
        'disabled_discount_percent' => 'integer',
    ];

    protected static ?self $activeCache = null;

    public static function active(): ?self
    {
        return static::$activeCache ??= static::query()
            ->where('is_active', true)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    public static function flushActive(): void
    {
        static::$activeCache = null;
    }

    public function makeActive(): void
    {
        static::query()->whereKeyNot($this->getKey())->update(['is_active' => false]);
        $this->forceFill(['is_active' => true])->save();
        static::flushActive();
    }
}
