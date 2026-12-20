<?php

namespace App\Http\Controllers;

use App\Services\FareCalculator;
use Illuminate\View\View;

class FaresController extends Controller
{
    public function index(FareCalculator $calc): View
    {
        return view('public.fares', [
            'rate' => $calc->rate(),
            'classes' => $calc->classes(),
            'calcConfig' => $calc->clientConfig(),
        ]);
    }
}
