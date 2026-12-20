<?php

namespace App\Http\Controllers;

use App\Models\Ghat;
use App\Models\SpeedboatRoute;

/** Shared data for public pages. */
class PublicData
{
    /** Ghats that belong to at least one route or speedboat route, for the search boxes. */
    public static function ghatOptions(): array
    {
        return Ghat::query()
            ->where(fn ($q) => $q->has('stops')
                ->orWhereIn('id', SpeedboatRoute::query()->whereNotNull('from_ghat_id')->select('from_ghat_id'))
                ->orWhereIn('id', SpeedboatRoute::query()->whereNotNull('to_ghat_id')->select('to_ghat_id')))
            ->withCount('stops')
            ->orderByDesc('stops_count')
            ->orderBy('name_bn')
            ->get(['id', 'name_bn', 'name_en', 'district', 'aliases'])
            ->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name_bn,
                'hint' => trim(($g->district ?: '').($g->stops_count ? ' · '.bn($g->stops_count).'টি রুট' : ''), ' ·'),
                'keys' => mb_strtolower(implode(' ', array_filter([$g->name_bn, $g->name_en, $g->aliases, $g->district]))),
            ])->values()->all();
    }
}
