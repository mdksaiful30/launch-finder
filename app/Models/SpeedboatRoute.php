<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpeedboatRoute extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['distance_km' => 'float', 'is_active' => 'boolean', 'official_fare' => 'integer'];

    public function riverPort(): BelongsTo
    {
        return $this->belongsTo(RiverPort::class);
    }

    public function fromGhat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'from_ghat_id');
    }

    public function toGhat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class, 'to_ghat_id');
    }
}
