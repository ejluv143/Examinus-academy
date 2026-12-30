<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Support\RateLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

/** Accounts: find, create, change role, deactivate and reset passwords. Every change is written to the audit log. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = UserRole::tryFrom((string) $request->query('role', ''));
        $state = $request->query('state');

        $matching = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('student_no', 'like', "%{$q}%")))
            ->when($state === 'inactive', fn ($query) => $query->whereNotNull('deactivated_at'))
            ->when($state === 'active', fn ($query) => $query->whereNull('deactivated_at'))
            ->when($state === 'unverified', fn ($query) => $query->whereNull('email_verified_at'));

        // The role tabs count what the search and state filter leave, so a tab never promises people it will not show.
        $byRole = (clone $matching)->selectRaw('role, count(*) as n')->groupBy('role')->toBase()->pluck('n', 'role');
        $users = $matching->when($role, fn ($query) => $query->where('role', $role->value))->orderBy('name')->paginate(25)->withQueryString();

        return view('super-admin.users', ['users' => $users, 'q' => $q, 'role' => $role, 'state' => $state, 'roles' => UserRole::cases(), 'byRole' => $byRole]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(UserRole::class)->except([UserRole::Student])],
        ]);

        // Each invitation sends an email, so a runaway script cannot create accounts and mail without end.
        if (RateLimiter::tooManyAttempts('staff-create:'.$request->user()->id, 30)) {
            return back()->withErrors(['email' => 'Too many accounts created. Try again in '.RateLimits::human(RateLimiter::availableIn('staff-create:'.$request->user()->id)).'.']);
        }
        RateLimiter::hit('staff-create:'.$request->user()->id, 3600);

        // No password is chosen here. The account starts with an unusable one and the person sets their own
        // from the invitation email; that link ends at the sign-in page.
        $user = new User(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => Hash::make(Str::random(64))]);
        $user->role = UserRole::from($data['role']);   // not fillable on purpose
        $user->email_verified_at = now();               // created by a super admin; opening the invitation proves the mailbox
        $user->save();

        Event::record('user.created', $user, $request->user(), null, ['role' => $user->role->value, 'email' => $user->email]);

        try {
            $user->notify(new StaffInvitation(\Illuminate\Support\Facades\Password::broker()->createToken($user), $user->role->label(), $request->user()->name));
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', 'Created '.$user->role->label().' account for '.$user->email.', but the invitation email could not be sent. Ask them to use "Forgot password" on the sign-in page.');
        }

        return back()->with('status', 'Created '.$user->role->label().' account for '.$user->email.'. An email was sent so they can set their password.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(UserRole::class)], 'extra_roles' => ['nullable', 'array'], 'extra_roles.*' => ['string', Rule::in(['faculty', 'panel'])]]);
        $role = UserRole::from($data['role']);
        // Only a coordinator account can also work as an adviser and sit on panels; any other role starts clean.
        $extras = $role === UserRole::Coordinator ? array_values(array_unique($data['extra_roles'] ?? [])) : [];

        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'You cannot change your own role. Ask another super admin.']);
        }

        $beforeExtras = $user->extraRoles();
        if ($role !== $user->role || $extras !== $beforeExtras) {
            $before = $user->role;
            $user->role = $role;
            $user->extra_roles = $extras === [] ? null : $extras;
            $user->save();
            // The extra roles are logged only when there are any to log, so the usual role change keeps its shape.
            $withExtras = fn (UserRole $r, array $e) => ['role' => $r->value] + ($e === [] && $beforeExtras === [] ? [] : ['extra_roles' => $e]);
            Event::record('user.role_changed', $user, $request->user(), $withExtras($before, $beforeExtras), $withExtras($role, $extras));
        }

        $also = $extras === [] ? '' : ' (also '.collect($extras)->map(fn ($e) => $e === 'faculty' ? 'adviser' : $e)->implode(' and ').')';

        return back()->with('status', $user->name.' is now '.$role->label().$also.'.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['state' => 'You cannot deactivate your own account.']);
        }

        if ($user->isActive()) {
            $user->forceFill(['deactivated_at' => now()])->save();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();   // signs them out everywhere
            }
            Event::record('user.deactivated', $user, $request->user());

            return back()->with('status', $user->name.' was deactivated and signed out.');
        }

        $user->forceFill(['deactivated_at' => null])->save();
        Event::record('user.reactivated', $user, $request->user());

        return back()->with('status', $user->name.' can sign in again.');
    }

    /** Send the email-confirmation link again, for someone who never got it or lost it. Once every two minutes per person. */
    public function verification(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->withErrors(['verification' => $user->name.' has already confirmed their email.']);
        }
        if (! $user->isActive()) {
            return back()->withErrors(['verification' => $user->name.' is deactivated. Reactivate the account first.']);
        }

        $key = 'verification-resend:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->withErrors(['verification' => 'An email was just sent to '.$user->email.'. Wait '.RateLimits::human(RateLimiter::availableIn($key)).' before sending another.']);
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['verification' => 'The email could not be sent to '.$user->email.'. Check the mail settings, then try again.']);
        }

        RateLimiter::hit($key, 120);
        Event::record('user.verification_resent', $user, $request->user(), null, ['email' => $user->email]);

        return back()->with('status', 'Sent a new confirmation email to '.$user->email.'.');
    }

    public function password(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', Password::defaults()]]);

        $user->password = $data['password'];
        $user->save();
        if (Schema::hasTable('sessions') && ! $user->is($request->user())) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        Event::record('user.password_reset', $user, $request->user());

        return back()->with('status', 'Password changed for '.$user->name.'.');
    }
}
