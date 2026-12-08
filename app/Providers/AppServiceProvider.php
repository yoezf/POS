<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\Services\Ai\AiProvider::class, \App\Services\Ai\ClaudeProvider::class);
        //
    }

    public function boot(): void
    {
        // The owner can always do everything, even a permission added after their role was made.
        Gate::before(fn ($user) => $user instanceof \App\Models\User && $user->hasRole('Pemilik') ? true : null);
        // Seeing stock: whoever manages products or counts stock.
        Gate::define('stock.view', fn ($user) => $user->can('products.manage') || $user->can('stock.count'));
        // Sales list: cashiers see their own, reports.sales sees everyone's (filtered in SaleController).
        Gate::define('sales.view', fn ($user) => $user->can('pos.sell') || $user->can('reports.sales'));

        // Business name and logo for every page (app name until the settings table exists).
        View::composer(['layouts.app', 'layouts.guest'], function ($view) {
            $business = Schema::hasTable('settings')
                ? ['name' => Setting::get('business_name'), 'logo' => Setting::get('logo')]
                : ['name' => config('app.name'), 'logo' => null];
            $view->with('business', $business);
        });
    }
}
