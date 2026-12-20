<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiverPort extends Model
{
    protected $guarded = ['id'];

    public function ghats(): HasMany
    {
        return $this->hasMany(Ghat::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
