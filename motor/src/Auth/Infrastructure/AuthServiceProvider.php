<?php

namespace Src\Auth\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Access rules of the API (brief 4.3): rate limits here, permissions (Gates) next.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->defineRateLimits();
    }

    /**
     * Each limiter is used as throttle:<name> in the routes. When a client goes over
     * a limit Laravel throws a 429 with Retry-After, and ApiExceptionRenderer turns it
     * into the contract's error format.
     */
    private function defineRateLimits(): void
    {
        // Per token: two tokens of the same user count apart, as the brief says.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('api.rate_limits.api'))
            ->by('token:'.($request->user()?->currentAccessToken()?->id ?? $request->ip())));

        // Per IP: slows down anyone guessing passwords.
        RateLimiter::for('tokens', fn (Request $request) => Limit::perMinute(config('api.rate_limits.tokens'))
            ->by('ip:'.$request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(config('api.rate_limits.webhooks'))
            ->by('ip:'.$request->ip()));
    }
}
