<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselImage extends Model
{
    protected $guarded = ['id'];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function getUrlAttribute(): string
    {
        return asset($this->path);
    }
}
