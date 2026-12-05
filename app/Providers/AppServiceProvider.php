<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SeoService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SeoService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $clearSeoCache = function (): void {
            app(SeoService::class)->clearCache();
        };

        Product::saved($clearSeoCache);
        Product::deleted($clearSeoCache);
        Category::saved($clearSeoCache);
        Category::deleted($clearSeoCache);
        Setting::saved($clearSeoCache);
        Setting::deleted($clearSeoCache);

        View::composer('layouts.app', function ($view): void {
            $seoService = app(SeoService::class);
            $view->with('seoSettings', $seoService->getSettings());
        });
    }
}
