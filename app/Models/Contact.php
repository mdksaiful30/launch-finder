<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_primary' => 'boolean'];

    public function ghat(): BelongsTo
    {
        return $this->belongsTo(Ghat::class);
    }

    public function riverPort(): BelongsTo
    {
        return $this->belongsTo(RiverPort::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function getOwnerLabelAttribute(): string
    {
        return $this->vessel?->name_bn ?? $this->ghat?->name_bn ?? $this->riverPort?->name_bn ?? $this->operator?->name_bn ?? '—';
    }

    /** tel: link (Bangla digits converted). */
    public function getTelAttribute(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', en_digits($this->phone));
    }
}
