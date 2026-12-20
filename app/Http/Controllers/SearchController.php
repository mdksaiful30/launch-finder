<?php

namespace App\Http\Controllers;

use App\Models\CompanyFare;
use App\Models\Contact;
use App\Models\Ghat;
use App\Models\SpeedboatRoute;
use App\Models\WaterRoute;
use App\Services\FareCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function show(Request $request, FareCalculator $calc): View
    {
        $data = $request->validate([
            'from' => ['required', 'integer', 'exists:ghats,id'],
            'to' => ['required', 'integer', 'exists:ghats,id', 'different:from'],
        ], ['to.different' => 'উৎস ও গন্তব্য একই ঘাট হতে পারে না।'], ['from' => 'উৎস', 'to' => 'গন্তব্য']);

        $from = Ghat::with('contacts', 'riverPort.contacts')->findOrFail($data['from']);
        $to = Ghat::with('contacts', 'riverPort.contacts')->findOrFail($data['to']);

        $routes = WaterRoute::query()
            ->where('is_active', true)
            ->whereHas('stops', fn ($q) => $q->where('ghat_id', $from->id))
            ->whereHas('stops', fn ($q) => $q->where('ghat_id', $to->id))
            ->with(['stops.ghat', 'schedules' => fn ($q) => $q->where('is_active', true)->with(['vessels.contacts', 'vessels.operator', 'vessels.images', 'fromGhat', 'toGhat'])->orderBy('departure_time')])
            ->get();

        $options = $routes->map(function (WaterRoute $route) use ($calc, $from, $to) {
            $fare = $calc->between($route, $from->id, $to->id);
            $seq = $route->stops->pluck('seq', 'ghat_id');
            $forward = $seq[$from->id] < $seq[$to->id];

            // trips that pass both ghats in the travel direction
            $trips = $route->schedules->filter(function ($s) use ($seq, $from, $to, $forward) {
                if (! isset($seq[$s->from_ghat_id], $seq[$s->to_ghat_id])) {
                    return false;
                }
                $a = $seq[$s->from_ghat_id];
                $b = $seq[$s->to_ghat_id];

                return $forward
                    ? ($a <= $seq[$from->id] && $b >= $seq[$to->id] && $a < $b)
                    : ($a >= $seq[$from->id] && $b <= $seq[$to->id] && $a > $b);
            })->values();

            $company = CompanyFare::query()
                ->where('water_route_id', $route->id)
                ->where('is_published', true)
                ->where(fn ($q) => $q->where(fn ($q) => $q->where('from_ghat_id', $from->id)->where('to_ghat_id', $to->id))
                    ->orWhere(fn ($q) => $q->whereNull('from_ghat_id')->whereNull('to_ghat_id')))
                ->with('fareClass', 'vessel')
                ->orderBy('amount')
                ->get();

            return compact('route', 'fare', 'trips', 'company', 'forward');
        })
            ->filter(fn ($o) => $o['fare'] !== null)
            ->sortBy([fn ($a, $b) => $b['trips']->count() <=> $a['trips']->count(), fn ($a, $b) => $a['fare']['km'] <=> $b['fare']['km']])
            ->values();

        $speedboats = SpeedboatRoute::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('from_ghat_id', $from->id)->where('to_ghat_id', $to->id))
                ->orWhere(fn ($q) => $q->where('from_ghat_id', $to->id)->where('to_ghat_id', $from->id)))
            ->with('riverPort')
            ->get();

        $endContacts = [
            'from' => $from->contacts->merge($from->riverPort?->contacts ?? collect()),
            'to' => $to->contacts->merge($to->riverPort?->contacts ?? collect()),
        ];

        return view('public.search', [
            'from' => $from,
            'to' => $to,
            'options' => $options,
            'speedboats' => $speedboats,
            'endContacts' => $endContacts,
            'classes' => $calc->classes(),
            'rate' => $calc->rate(),
            'disabledDeck' => $options->first() ? $calc->disabledDeck($options->first()['fare']['deck']) : null,
            'ghatOptions' => PublicData::ghatOptions(),
        ]);
    }
}
