<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaterRoute extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['total_km' => 'float', 'is_active' => 'boolean', 'fare_pending' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function getLabelAttribute(): string
    {
        return $this->code.' · '.$this->name_bn;
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class)->orderBy('seq');
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'origin_ghat_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'destination_ghat_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function vessels(): BelongsToMany
    {
        return $this->belongsToMany(Vessel::class);
    }

    public function companyFares(): HasMany
    {
        return $this->hasMany(CompanyFare::class);
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(FareOverride::class);
    }

    /** Keep origin/destination/total_km in step with the stop list. */
    public function syncEnds(): void
    {
        $stops = $this->stops()->get();
        $this->forceFill([
            'origin_ghat_id' => $stops->first()?->ghat_id,
            'destination_ghat_id' => $stops->last()?->ghat_id,
            'total_km' => (float) ($stops->last()?->km_from_origin ?? 0),
        ])->saveQuietly();
    }
}
