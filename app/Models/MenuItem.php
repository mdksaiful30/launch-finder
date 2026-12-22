<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean', 'is_active' => 'boolean'];
    }

    public function footerMenu()
    {
        return $this->belongsTo(FooterMenu::class);
    }

    public function scopeShown($query)
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /** Internal paths ("/routes") also work when the site lives in a sub-folder. */
    public function getHrefAttribute(): string
    {
        return str_starts_with($this->url, '/') && ! str_starts_with($this->url, '//') ? url($this->url) : $this->url;
    }

    public function getIsCurrentAttribute(): bool
    {
        if (! str_starts_with($this->url, '/')) {
            return false;
        }
        $path = trim($this->url, '/');

        return $path === '' ? request()->is('/', 'search') : request()->is($path, $path.'/*');
    }
}
