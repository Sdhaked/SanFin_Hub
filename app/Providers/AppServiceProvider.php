<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\Service;
use App\Services\AlertService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        RateLimiter::for('otp-request', function (Request $request): array {
            $ipAddress = $request->ip() ?: 'unknown';
            $normalizedEmail = Str::lower(trim((string) $request->input('email')));
            $ipKey = hash('sha256', $ipAddress);
            $emailKey = hash('sha256', $normalizedEmail);

            return [
                Limit::perMinute(5)->by('otp-request:ip:'.$ipKey),
                Limit::perMinutes(15, 3)->by('otp-request:email-15m:'.$emailKey),
                Limit::perDay(10)->by('otp-request:email-day:'.$emailKey),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request): array {
            $ipAddress = $request->ip() ?: 'unknown';
            $normalizedEmail = Str::lower(trim((string) $request->session()->get('auth.otp.email', '')));
            $ipKey = hash('sha256', $ipAddress);
            $emailKey = hash('sha256', $normalizedEmail);

            return [
                Limit::perMinute(10)->by('otp-verify:ip:'.$ipKey),
                Limit::perMinute(5)->by('otp-verify:email-minute:'.$emailKey),
                Limit::perHour(10)->by('otp-verify:email-hour:'.$emailKey),
            ];
        });

        Relation::enforceMorphMap([
            'product' => Product::class,
            'service' => Service::class,
        ]);
        Paginator::useBootstrapFive();

        View::composer('partials.header', function ($view): void {
            $entities = auth()->check()
                ? auth()->user()->entities()->orderBy('entities.id')->get(['entities.id', 'entities.name', 'entities.is_active'])
                : collect();
            $entityIds = $entities->pluck('id')->map(fn ($id): int => (int) $id)->all();

            $view->with([
                'notificationCount' => app(AlertService::class)->all($entityIds)->count(),
                'entitySummaryLabel' => $entities->where('is_active', true)->pluck('name')->join(' + '),
            ]);
        });
    }
}
