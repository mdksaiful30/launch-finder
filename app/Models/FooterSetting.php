<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FooterSetting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['show_report' => 'boolean'];
    }

    /** Copyright line with {year} and {site} filled in. */
    public function getCopyrightLineAttribute(): string
    {
        return strtr((string) $this->copyright, ['{year}' => bn(date('Y')), '{site}' => config('launch.site_name')]);
    }
}
