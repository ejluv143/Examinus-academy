<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * While a super admin is viewing the app as someone else, the things that would change that person's way in are off:
 * password, email, profile photo, AI and connector keys, other sessions, deleting the account. If the super admin's
 * own account stops being an active super admin, the session ends instead of carrying on as the other person.
 */
class BlockWhileImpersonating
{
    /** Livewire components that change how a person signs in or what they have connected. */
    private const LOCKED = [
        'profile.update-password-form', 'profile.update-profile-information-form', 'profile.delete-user-form',
        'profile.mcp-access-form', 'profile.ai-assistant-form', 'profile.sessions-form',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $adminId = $request->session()->get('impersonator_id');
        if (! $adminId) {
            return $next($request);
        }

        $admin = User::find($adminId);
        if (! $admin || $admin->role !== UserRole::SuperAdmin || ! $admin->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'The session ended because the super admin account is no longer active.']);
        }

        $locked = $request->routeIs('profile.photo.*', 'super-admin.users.impersonate')
            || ($request->is('livewire*/update') && collect(self::LOCKED)->contains(fn ($name) => str_contains($request->getContent(), $name)));

        abort_if($locked, 403, 'This is turned off while you are viewing as someone else. Stop viewing first.');

        return $next($request);
    }
}
