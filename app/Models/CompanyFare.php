<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyFare extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['collected_on' => 'date', 'is_published' => 'boolean', 'amount' => 'integer'];

    public function route(): BelongsTo
    {
        return $this->belongsTo(WaterRoute::class, 'water_route_id');
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function fromGhat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'from_ghat_id');
    }

    public function toGhat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'to_ghat_id');
    }

    public function fareClass(): BelongsTo
    {
        return $this->belongsTo(FareClass::class);
    }
}
