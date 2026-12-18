<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-user rate limit for the Career Copilot.
 *
 * Laravel's built-in "throttle" middleware uses the default cache store. In
 * production that is the "database" store on the MongoDB connection, where the
 * rate limiter throws ("does not support inserting while ignoring errors") and
 * locks never block. This limiter therefore uses the store named by
 * services.copilot.cache_store (the local file store by default).
 *
 * Usage: copilot.rate:{maxAttempts},{decayMinutes},{bucket}
 */
class CopilotRateLimit
{
    public function handle(Request $request, Closure $next, string $maxAttempts = '15', string $decayMinutes = '1', string $bucket = 'chat'): Response
    {
        $limiter = new RateLimiter(Cache::store(config('services.copilot.cache_store', 'file')));
        $key = 'copilot:rate:' . $bucket . ':' . (string) ($request->user()?->_id ?? $request->ip());

        if ($limiter->tooManyAttempts($key, (int) $maxAttempts)) {
            $retryAfter = $limiter->availableIn($key);

            return response()->json([
                'message' => "You're sending messages quickly. Please wait {$retryAfter} seconds and try again.",
                'code' => 'copilot_rate_limited',
                'retryable' => true,
                'retry_after' => $retryAfter,
            ], 429, ['Retry-After' => (string) $retryAfter]);
        }

        $limiter->hit($key, (int) $decayMinutes * 60);

        return $next($request);
    }
}
