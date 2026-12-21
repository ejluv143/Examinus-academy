<?php

use App\Http\Middleware\BlockWhileImpersonating;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\LogRequests;
use App\Http\Middleware\PrivatePageCache;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
        ]);

        $middleware->appendToGroup('web', EnsureAccountIsActive::class);

        // While a super admin is viewing as someone else, sign-in and key settings are locked.
        $middleware->appendToGroup('web', BlockWhileImpersonating::class);

        // A per-person (or per-address) baseline on every page and Livewire call; see App\Support\RateLimits.
        $middleware->appendToGroup('web', 'throttle:web');

        // Signed-in pages: private, revalidated with an ETag (304 when unchanged).
        $middleware->appendToGroup('web', PrivatePageCache::class);

        // One line per request for the super admin Logs page.
        $middleware->appendToGroup('web', LogRequests::class);

        // Behind a host's load balancer (Render, Laravel Cloud...) the request arrives as http. Set TRUSTED_PROXIES=* there
        // so Laravel reads X-Forwarded-Proto and builds https links; leave it unset on a plain server.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
