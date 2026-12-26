<?php

namespace App\Http\Controllers;

use App\Models\Ghat;
use App\Models\Schedule;
use App\Models\SpeedboatRoute;
use App\Models\Vessel;
use App\Models\WaterRoute;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $popular = [];
        $dhaka = Ghat::where('name_bn', 'ঢাকা')->first();
        foreach (['চাঁদপুর', 'বরিশাল', 'ভোলা', 'পটুয়াখালী', 'বরগুনা', 'হাতিয়া', 'ঝালকাঠি', 'ইলিশা'] as $name) {
            $g = Ghat::where('name_bn', $name)->first();
            if ($dhaka && $g) {
                $popular[] = ['from' => $dhaka, 'to' => $g];
            }
        }

        return view('public.home', [
            'ghatOptions' => PublicData::ghatOptions(),
            'popular' => $popular,
            'counts' => [
                'routes' => WaterRoute::where('is_active', true)->count(),
                'ghats' => Ghat::count(),
                'vessels' => Vessel::where('is_active', true)->count(),
                'trips' => Schedule::where('is_active', true)->count(),
                'speedboats' => SpeedboatRoute::where('is_active', true)->count(),
            ],
            'categories' => WaterRoute::where('is_active', true)->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category')
                // same order as the routes page, so that the #cat-N links match
                ->sortBy(fn ($total, $name) => array_search($name, config('launch.categories'))),
        ]);
    }
}
