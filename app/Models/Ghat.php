<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ghat extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    public function riverPort(): BelongsTo
    {
        return $this->belongsTo(RiverPort::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /** "চাঁদপুর (চাঁদপুর জেলা)" style label for dropdowns. */
    public function getLabelAttribute(): string
    {
        return $this->name_bn.($this->district ? ' ('.$this->district.')' : '');
    }
}
