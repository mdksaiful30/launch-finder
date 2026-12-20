<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Schedule extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_verified' => 'boolean', 'is_active' => 'boolean'];

    public function route(): BelongsTo
    {
        return $this->belongsTo(WaterRoute::class, 'water_route_id');
    }

    public function fromGhat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'from_ghat_id');
    }

    public function toGhat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'to_ghat_id');
    }

    public function vessels(): BelongsToMany
    {
        return $this->belongsToMany(Vessel::class)->withPivot('sort')->orderByPivot('sort');
    }

    public function getFrequencyLabelAttribute(): string
    {
        return config('launch.frequencies.'.$this->frequency, (string) $this->frequency);
    }

    public function getDisplayTimeAttribute(): string
    {
        return $this->time_label ?: bn_time($this->departure_time);
    }
}
