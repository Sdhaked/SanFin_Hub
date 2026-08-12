<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\Service;
use App\Services\AlertService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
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
        Relation::enforceMorphMap([
            'product' => Product::class,
            'service' => Service::class,
        ]);
        Paginator::useBootstrapFive();

        View::composer('partials.header', function ($view): void {
            $entityIds = auth()->check()
                ? auth()->user()->entities()->pluck('entities.id')->map(fn ($id): int => (int) $id)->all()
                : [];
            $view->with('notificationCount', app(AlertService::class)->all($entityIds)->count());
        });
    }
}
