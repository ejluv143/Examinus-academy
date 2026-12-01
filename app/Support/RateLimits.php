<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * One place for the app's rate limits.
 *
 * Behind a load balancer (Render and similar) the visitor's address comes from X-Forwarded-For, which Laravel
 * reads when TRUSTED_PROXIES is set, so $request->ip() is the visitor and not the balancer. The counters live in
 * the cache store (the database in production), so every instance behind the balancer shares them.
 *
 * Schools often share one public address, so the per-address limits are generous; the tight limits are per
 * person (account or email), which a shared address cannot trip for somebody else.
 */
class RateLimits
{
    /** Named limiters for the `throttle:<name>` route middleware. */
    public static function register(): void
    {
        // Every web page and Livewire call: a baseline that stops scripts, not people.
        RateLimiter::for('web', fn (Request $request) => Limit::perMinute(300)->by(self::who($request)));

        // The GraphQL endpoint (chat and the app's data calls).
        RateLimiter::for('graphql', fn (Request $request) => Limit::perMinute(120)->by(self::who($request)));

        // File uploads: documents and profile photos.
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)->by(self::who($request)));
    }

    /** The signed-in person, or the visitor's address. */
    public static function who(Request $request): string
    {
        return $request->user()?->getAuthIdentifier() ? 'user:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();
    }

    /**
     * Count one attempt for $key and refuse with a validation error on $field once $max attempts were made in $seconds.
     *
     * @throws ValidationException
     */
    public static function hit(string $key, int $max, int $seconds, string $field, string $what = 'attempts'): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $wait = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                $field => "Too many {$what}. Try again in ".self::human($wait).'.',
            ]);
        }

        RateLimiter::hit($key, $seconds);
    }

    public static function human(int $seconds): string
    {
        return $seconds >= 120 ? ceil($seconds / 60).' minutes' : $seconds.' '.($seconds === 1 ? 'second' : 'seconds');
    }
}
