<?php

namespace App\Http\Controllers;

use App\Models\Vessel;
use App\Services\FareCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VesselsController extends Controller
{
    public function index(Request $request): View
    {
        $q = Vessel::query()->where('is_active', true)->with(['operator', 'images'])->withCount('schedules');
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name_bn', 'like', "%{$term}%")->orWhere('name_en', 'like', "%{$term}%"));
        }

        return view('public.vessels.index', [
            'vessels' => $q->orderBy('name_bn')->paginate(24)->withQueryString(),
            'term' => $term,
        ]);
    }

    public function show(Vessel $vessel, FareCalculator $calc): View
    {
        abort_unless($vessel->is_active, 404);
        $vessel->load([
            'operator.contacts', 'images', 'contacts', 'fareClasses',
            'schedules' => fn ($q) => $q->where('is_active', true)->with('route', 'fromGhat', 'toGhat')->orderBy('departure_time'),
            'companyFares' => fn ($q) => $q->where('is_published', true)->with('route', 'fareClass'),
        ]);

        // Government fare for each ghat pair this launch sails; the fare is the same in both directions.
        $fareBlocks = $vessel->schedules
            ->unique(fn ($s) => $s->water_route_id.':'.min($s->from_ghat_id, $s->to_ghat_id).'-'.max($s->from_ghat_id, $s->to_ghat_id))
            ->map(fn ($s) => [
                'label' => $s->fromGhat?->name_bn.' ⇄ '.$s->toGhat?->name_bn,
                'fare' => $calc->between($s->route, $s->from_ghat_id, $s->to_ghat_id),
            ])
            ->filter(fn ($b) => $b['fare'])
            ->values();

        return view('public.vessels.show', [
            'vessel' => $vessel,
            'classes' => $vessel->fareClasses->sortBy('sort')->values(),
            'fareBlocks' => $fareBlocks,
        ]);
    }
}
