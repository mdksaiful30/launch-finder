<?php

namespace App\Http\Controllers;

use App\Models\Vessel;
use App\Models\WaterRoute;
use App\Services\FareCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VesselsController extends Controller
{
    public function index(Request $request): View
    {
        $q = Vessel::query()->where('is_active', true);
        // Same search options as the admin launch list: text, type and route.
        if ($term = trim((string) $request->query('q'))) {
            $phone = strtr($term, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
            $q->where(fn ($w) => $w->where('name_bn', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")
                ->orWhere('registration_no', 'like', "%{$term}%")
                ->orWhereHas('contacts', fn ($c) => $c->where('phone', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$phone}%")));
        }

        $type = (string) $request->query('type');
        if (array_key_exists($type, config('launch.vessel_types'))) {
            $q->where('vessel_type', $type);
        }

        $route = (int) $request->query('route');
        if ($route) {
            $q->whereHas('schedules', fn ($s) => $s->where('is_active', true)->where('water_route_id', $route));
        }

        // Only routes that an active launch sails are offered, with the number of launches on each.
        $counts = DB::table('schedules')
            ->join('schedule_vessel', 'schedule_vessel.schedule_id', '=', 'schedules.id')
            ->join('vessels', 'vessels.id', '=', 'schedule_vessel.vessel_id')
            ->where('schedules.is_active', true)
            ->where('vessels.is_active', true)
            ->groupBy('water_route_id')
            ->selectRaw('water_route_id, count(distinct vessel_id) as total')
            ->pluck('total', 'water_route_id');
        $routeOptions = WaterRoute::query()->where('is_active', true)->whereKey($counts->keys())->orderBy('code')->get()
            ->mapWithKeys(fn ($m) => [$m->id => $m->label.' ('.bn($counts[$m->id]).')'])->all();

        return view('public.vessels.index', [
            'vessels' => $q->with(['operator', 'images'])->withCount('schedules')->orderBy('name_bn')->paginate(24)->withQueryString(),
            'term' => $term,
            'type' => $type,
            'route' => $route,
            'routeOptions' => $routeOptions,
        ]);
    }

    public function show(Vessel $vessel, FareCalculator $calc): View
    {
        abort_unless($vessel->is_active, 404);
        $vessel->load([
            'operator.contacts', 'images', 'contacts', 'fareClasses',
            'schedules' => fn ($q) => $q->where('is_active', true)->with('route', 'fromGhat', 'toGhat')->orderBy('departure_time'),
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
