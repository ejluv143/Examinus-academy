<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages a signed-in person sees are theirs alone. They are sent as "private, no-cache" with an ETag: the browser may keep
 * a copy but must ask before using it, and an unchanged page comes back as a 304 with no body. Nothing goes stale, and a
 * shared proxy never stores it. A response that sets its own cache rules (photos, file downloads) keeps them.
 */
class PrivatePageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->user() || ! $request->isMethodCacheable() || $response->getStatusCode() !== 200
            || $response->headers->has('ETag') || $response->headers->hasCacheControlDirective('max-age')
            || $response->headers->hasCacheControlDirective('no-store')
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
