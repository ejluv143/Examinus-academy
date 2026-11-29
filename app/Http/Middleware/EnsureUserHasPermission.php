<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: permission:projects.view  or  permission:reports.view,projects.view (any one is enough). */
class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless($user && collect($permissions)->contains(fn (string $p) => ($perm = Permission::tryFrom($p)) && $user->hasPermission($perm)), 403);

        return $next($request);
    }
}
