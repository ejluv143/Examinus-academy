<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A super admin opens the app as another person to see what they see, for support. The start and the stop are written to the
 * audit log, and everything done in between is logged as that person with the super admin's name beside it.
 */
class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        if ($request->session()->has('impersonator_id')) {
            return back()->withErrors(['impersonate' => 'Stop viewing as the current person first.']);
        }
        if ($user->is($admin)) {
            return back()->withErrors(['impersonate' => 'You cannot view as yourself.']);
        }
        if ($user->role === UserRole::SuperAdmin) {
            return back()->withErrors(['impersonate' => 'You cannot view as another super admin.']);
        }
        if (! $user->isActive()) {
            return back()->withErrors(['impersonate' => 'That account is deactivated. Reactivate it first.']);
        }

        Event::record('user.impersonation_started', $user, $admin, null, ['role' => $user->role->value]);

        // A fresh session for the other person, with no remember-me cookie, and none of the super admin's chosen mode.
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $admin->id);
        $request->session()->forget('faculty_mode');

        return redirect()->route('dashboard');
    }

    /** Back to the super admin's own account. Open to whoever is being viewed, since that is who is signed in. */
    public function stop(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('impersonator_id');
        if (! $adminId) {
            return redirect()->route('dashboard');
        }

        $admin = User::find($adminId);
        $viewed = $request->user();

        if (! $admin || $admin->role !== UserRole::SuperAdmin || ! $admin->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        Event::record('user.impersonation_stopped', $viewed, $admin);

        Auth::guard('web')->login($admin);
        $request->session()->regenerate();
        $request->session()->forget(['impersonator_id', 'faculty_mode']);

        return redirect()->route('super-admin.users.index')->with('status', 'You are back as '.$admin->name.'.');
    }
}
