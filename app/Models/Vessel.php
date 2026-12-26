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

    protected $attributes = ['status' => 'active'];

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

    /** Default booking counter, named after the departure ghat (ঢাকা when the launch sails from there). */
    public function counterName(): ?string
    {
        $ghats = $this->schedules()->with('fromGhat')->orderBy('departure_time')->orderBy('schedules.id')
            ->get()->pluck('fromGhat.name_bn')->filter();
        $ghat = $ghats->contains('ঢাকা') ? 'ঢাকা' : $ghats->first();

        return $ghat ? $ghat.' কাউন্টার' : null;
    }

    /** Replaces the old generic contact label with each launch's counter name (blank without a schedule). */
    public static function applyCounterNames(): void
    {
        static::query()->whereHas('contacts', fn ($q) => $q->where('label', 'কেবিন বুকিং/যোগাযোগ'))->get()
            ->each(fn (self $v) => $v->contacts()->where('label', 'কেবিন বুকিং/যোগাযোগ')->update(['label' => $v->counterName()]));
    }

    public function getCoverUrlAttribute(): ?string
    {
        $path = $this->cover_image ?: $this->images->first()?->path;

        return $path ? asset($path) : null;
    }

    /** @return array{label: string, badge: string} */
    public function getStatusInfoAttribute(): array
    {
        return config('launch.vessel_statuses.'.$this->status, config('launch.vessel_statuses.unverified'));
    }

    public function getTypeLabelAttribute(): string
    {
        return config('launch.vessel_types.'.$this->vessel_type, $this->vessel_type);
    }
}
