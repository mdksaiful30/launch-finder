<?php

namespace App\Providers;

use App\Models\FareRate;
use App\Services\FareCalculator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(FareCalculator::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        View::composer(['layouts.app', 'layouts.admin'], function ($view) {
            try {
                $view->with('activeFareRate', FareRate::active());
            } catch (\Throwable) {
                $view->with('activeFareRate', null);
            }
        });
    }
}
