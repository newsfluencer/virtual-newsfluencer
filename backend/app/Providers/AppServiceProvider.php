<?php

namespace App\Providers;

use App\Services\News;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('news', News::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (['admin-worker' => 120, 'admin-worker-start' => 6, 'admin-worker-settings' => 10, 'admin-worker-models' => 20] as $name => $limit) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($limit)->by($request->ip()));
        }

        Queue::looping(function (): void {
            Cache::put('article-worker-heartbeat', now()->toIso8601String(), 900);
        });
        Queue::before(function (): void {
            Cache::put('article-worker-heartbeat', now()->toIso8601String(), 900);
            Cache::put('article-worker-busy-until', now()->addSeconds(360)->toIso8601String(), 360);
        });
        $clearBusy = function (): void {
            Cache::put('article-worker-heartbeat', now()->toIso8601String(), 900);
            Cache::forget('article-worker-busy-until');
        };
        Queue::after($clearBusy);
        Queue::exceptionOccurred($clearBusy);
    }
}
