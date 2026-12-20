<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FareClass extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['multiplier' => 'float', 'is_ac' => 'boolean', 'is_active' => 'boolean'];

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function vessels(): BelongsToMany
    {
        return $this->belongsToMany(Vessel::class);
    }

    public function getUnitLabelAttribute(): string
    {
        return config('launch.fare_units.'.$this->unit, $this->unit);
    }
}
