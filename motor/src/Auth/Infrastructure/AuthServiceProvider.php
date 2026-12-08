<?php

namespace Src\Auth\Infrastructure;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Access rules of the API (brief 4.3): permissions (Gates) and rate limits.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->definePermissions();
        $this->defineRateLimits();
    }

    /**
     * One Gate per action of brief 4.3. A route uses it with ->can('<name>') and a
     * controller with Gate::authorize('<name>'); a denied check answers 403 in the
     * contract's error format.
     *
     *  operador:       read the API, decide proposals, revert own decisions, open the panel.
     *  administrador:  all of that, plus run the reconciliation and revert any decision.
     */
    private function definePermissions(): void
    {
        // Every authenticated user (both roles).
        Gate::define('view-api', fn (User $user) => true);
        Gate::define('decide-proposal', fn (User $user) => true);
        Gate::define('view-dashboard', fn (User $user) => true);

        // Administrator only.
        Gate::define('run-reconciliation', fn (User $user) => $user->isAdministrator());

        // An operator may revert only a decision they made; an administrator, any.
        Gate::define('revert-decision', fn (User $user, int $decidedByUserId) => $user->isAdministrator() || $user->id === $decidedByUserId);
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
