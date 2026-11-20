<?php

namespace App\Providers;

use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Error pages must remain renderable when the database is unavailable.
        View::composer(['front.*', 'auth.*', 'layouts.guest'], function ($view) {
            $settings = cache()->remember('site_settings', 3600, function () {
                return Setting::all()->pluck('value', 'key');
            });

            $view->with('settings', $settings);
        });

        View::composer('admin.partials.sidebar', function ($view) {
            $count = auth()->user()?->can('viewAny', Inquiry::class)
                ? Inquiry::where('status', Inquiry::STATUS_NEW)->count()
                : 0;
            $view->with('newInquiriesCount', $count);
        });

        // Cache top categories for performance
        View::composer(['layouts.app', 'home'], function ($view) {
            $topCategories = cache()->remember('top_categories', 3600, function () {
                return \App\Models\Category::whereNull('parent_id')
                    ->where('is_active', true)
                    ->withCount('products')
                    ->orderBy('sort_order')
                    ->take(8)
                    ->get();
            });

            $view->with('topCategories', $topCategories);
        });
    }
}
