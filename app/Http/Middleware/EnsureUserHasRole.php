<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: role:student  or  role:faculty,coordinator,admin */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && ($user->hasRole(...array_filter(array_map(UserRole::tryFrom(...), $roles)))), 403);

        return $next($request);
    }
}
