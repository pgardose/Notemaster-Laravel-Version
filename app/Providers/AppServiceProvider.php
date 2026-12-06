<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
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
        // Guest-facing AI endpoints (summarize, guest chat): keyed by IP.
        RateLimiter::for('guest-ai', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response($this->tooManyRequests(...));
        });

        // Quiz generation: keyed by user ID (IP as a fallback for guests).
        RateLimiter::for('quiz', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->user()?->id ?: $request->ip())
                ->response($this->tooManyRequests(...));
        });
    }

    /**
     * JSON 429 response with an `error` key, which the frontend displays.
     */
    private function tooManyRequests(Request $request, array $headers): JsonResponse
    {
        $seconds = (int) ($headers['Retry-After'] ?? 60);

        return response()->json([
            'error' => "You're going a bit fast. Please wait {$seconds} seconds and try again.",
        ], 429, $headers);
    }
}
