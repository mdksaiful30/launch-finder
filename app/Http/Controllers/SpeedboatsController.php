<?php

namespace App\Http\Controllers;

use App\Models\SpeedboatRoute;
use App\Services\FareCalculator;
use Illuminate\View\View;

class SpeedboatsController extends Controller
{
    public function index(FareCalculator $calc): View
    {
        $routes = SpeedboatRoute::query()->where('is_active', true)->with('riverPort')->orderBy('code')->get();

        return view('public.speedboats', [
            'groups' => $routes->groupBy(fn ($r) => $r->riverPort?->name_bn ?? 'অন্যান্য'),
            'rate' => $calc->rate(),
            'total' => $routes->count(),
        ]);
    }
}
