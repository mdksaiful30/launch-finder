<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FareOverride extends Model
{
    protected $guarded = ['id'];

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

    public function fareRate(): BelongsTo
    {
        return $this->belongsTo(FareRate::class);
    }
}
