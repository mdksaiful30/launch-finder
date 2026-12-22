<?php

namespace App\Providers;

use App\Models\FareRate;
use App\Models\FooterMenu;
use App\Models\FooterSetting;
use App\Models\MenuItem;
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

        View::composer('layouts.app', function ($view) {
            try {
                $view->with([
                    'headerMenu' => MenuItem::query()->where('location', 'header')->shown()->get(),
                    'footerMenus' => FooterMenu::query()->where('is_active', true)->orderBy('sort')->orderBy('id')
                        ->with(['items' => fn ($q) => $q->shown()])->get(),
                    'bottomLinks' => MenuItem::query()->where('location', 'footer')->whereNull('footer_menu_id')->shown()->get(),
                    'footer' => FooterSetting::query()->first() ?? new FooterSetting,
                ]);
            } catch (\Throwable $e) {
                report($e); // e.g. migration not run yet: the page still loads, without menus
                $view->with(['headerMenu' => collect(), 'footerMenus' => collect(), 'bottomLinks' => collect(), 'footer' => new FooterSetting]);
            }
        });

        View::composer(['layouts.app', 'layouts.admin'], function ($view) {
            try {
                $view->with('activeFareRate', FareRate::active());
            } catch (\Throwable) {
                $view->with('activeFareRate', null);
            }
        });
    }
}
