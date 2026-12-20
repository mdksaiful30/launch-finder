<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteStop extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['km_from_origin' => 'float', 'printed_deck_fare' => 'integer'];

    public function route(): BelongsTo
    {
        return $this->belongsTo(WaterRoute::class, 'water_route_id');
    }

    public function ghat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class);
    }
}
