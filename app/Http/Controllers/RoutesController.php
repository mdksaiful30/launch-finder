<?php

namespace App\Http\Controllers;

use App\Models\WaterRoute;
use App\Services\FareCalculator;
use Illuminate\View\View;

class RoutesController extends Controller
{
    public function index(): View
    {
        $routes = WaterRoute::query()
            ->where('is_active', true)
            ->with('origin', 'destination')
            ->withCount(['stops', 'schedules'])
            ->orderBy('code')
            ->get();

        $grouped = collect(config('launch.categories'))
            ->mapWithKeys(fn ($c) => [$c => $routes->where('category', $c)->values()])
            ->filter(fn ($list) => $list->isNotEmpty());
        // categories added later by admin that are not in config
        foreach ($routes->pluck('category')->unique()->diff($grouped->keys()) as $extra) {
            $grouped[$extra] = $routes->where('category', $extra)->values();
        }

        return view('public.routes.index', ['grouped' => $grouped, 'total' => $routes->count()]);
    }

    public function show(WaterRoute $waterRoute, FareCalculator $calc): View
    {
        abort_unless($waterRoute->is_active, 404);
        $waterRoute->load([
            'stops.ghat.contacts',
            'schedules' => fn ($q) => $q->where('is_active', true)->with(['vessels.images', 'vessels.contacts', 'fromGhat', 'toGhat'])->orderBy('departure_time'),
            'companyFares' => fn ($q) => $q->where('is_published', true)->with('fareClass', 'fromGhat', 'toGhat'),
        ]);

        $origin = $waterRoute->stops->first();
        $rows = $waterRoute->stops->skip(1)->map(fn ($stop) => [
            'stop' => $stop,
            'fare' => $calc->between($waterRoute, $origin->ghat_id, $stop->ghat_id),
        ])->values();

        $directions = $waterRoute->schedules->groupBy(fn ($s) => ($s->fromGhat?->name_bn ?? '?').' → '.($s->toGhat?->name_bn ?? '?'));

        $vessels = $waterRoute->schedules->flatMap->vessels->unique('id')->values();

        return view('public.routes.show', [
            'route' => $waterRoute,
            'rows' => $rows,
            'classes' => $calc->classes(),
            'directions' => $directions,
            'vessels' => $vessels,
            'rate' => $calc->rate(),
        ]);
    }
}
