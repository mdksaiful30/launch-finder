<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyFare;
use App\Models\Contact;
use App\Models\FareRate;
use App\Models\Ghat;
use App\Models\Report;
use App\Models\Schedule;
use App\Models\SpeedboatRoute;
use App\Models\Vessel;
use App\Models\WaterRoute;
use App\Services\FareCalculator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(FareCalculator $calc): View
    {
        $stats = [
            ['label' => 'নৌরুট', 'value' => WaterRoute::count(), 'slug' => 'routes'],
            ['label' => 'ঘাট', 'value' => Ghat::count(), 'slug' => 'ghats'],
            ['label' => 'লঞ্চ/নৌযান', 'value' => Vessel::count(), 'slug' => 'vessels'],
            ['label' => 'সময়সূচি (ট্রিপ)', 'value' => Schedule::count(), 'slug' => 'schedules'],
            ['label' => 'স্পিডবোট রুট', 'value' => SpeedboatRoute::count(), 'slug' => 'speedboat-routes'],
            ['label' => 'লঞ্চের যোগাযোগ নম্বর', 'value' => Contact::whereNotNull('vessel_id')->count(), 'slug' => 'vessels'],
            ['label' => 'কোম্পানির ভাড়া', 'value' => CompanyFare::count(), 'slug' => 'company-fares'],
            ['label' => 'নতুন অভিযোগ', 'value' => Report::where('status', 'new')->count(), 'slug' => 'reports'],
        ];

        $gaps = [
            'routesWithoutSchedules' => WaterRoute::doesntHave('schedules')->count(),
            'vesselsWithoutPhone' => Vessel::doesntHave('contacts')->count(),
            'vesselsWithoutImage' => Vessel::whereNull('cover_image')->doesntHave('images')->count(),
            'unverifiedSchedules' => Schedule::where('is_verified', false)->count(),
        ];

        $rate = FareRate::active();
        $sample = [];
        if ($rate) {
            foreach ([10, 68, 100, 153.25, 250] as $km) {
                $sample[] = ['km' => $km, 'deck' => $calc->deckForKm($km)];
            }
        }

        return view('admin.dashboard', [
            'stats' => $stats,
            'gaps' => $gaps,
            'rate' => $rate,
            'rates' => FareRate::orderByDesc('effective_from')->limit(5)->get(),
            'sample' => $sample,
            'reports' => Report::latest()->limit(5)->get(),
            'calcConfig' => $calc->clientConfig(),
        ]);
    }
}
