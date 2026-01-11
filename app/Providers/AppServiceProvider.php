<?php

namespace App\Providers;

use App\Models\Card;
use App\Models\Deck;
use App\Observers\CardObserver;
use App\Observers\DeckObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Register model observers
        Deck::observe(DeckObserver::class);
        Card::observe(CardObserver::class);

        // Configure rate limiting
        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // Review submissions: 1000/hour per user
        RateLimiter::for('reviews', function (Request $request) {
            return Limit::perHour(1000)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'error' => 'RATE_LIMIT_EXCEEDED',
                        'message' => 'Too many reviews. Please try again later.'
                    ], 429);
                });
        });

        // Card fetching: 1000/hour
        RateLimiter::for('cards', function (Request $request) {
            return Limit::perHour(1000)
                ->by($request->user()?->id ?: $request->ip());
        });

        // Statistics: 60/minute
        RateLimiter::for('statistics', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip());
        });

        // General API: 600/minute (default)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(600)
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
