<?php

namespace App\Http\Middleware;

use App\Services\LiveLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Writes one line per request to the live log after the response has gone out, so it never slows a page down. */
class LogRequests
{
    public function __construct(private LiveLog $log) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('log_started', hrtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $started = $request->attributes->get('log_started');
        $this->log->request($request, $response->getStatusCode(), $started ? (hrtime(true) - $started) / 1e6 : 0.0);
    }
}
