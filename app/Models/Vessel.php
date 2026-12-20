<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vessel extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(VesselImage::class)->orderBy('sort')->orderBy('id');
    }

    public function fareClasses(): BelongsToMany
    {
        return $this->belongsToMany(FareClass::class);
    }

    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class)->withPivot('sort');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function companyFares(): HasMany
    {
        return $this->hasMany(CompanyFare::class);
    }

    public function getCoverUrlAttribute(): ?string
    {
        $path = $this->cover_image ?: $this->images->first()?->path;

        return $path ? asset($path) : null;
    }

    public function getTypeLabelAttribute(): string
    {
        return config('launch.vessel_types.'.$this->vessel_type, $this->vessel_type);
    }
}
