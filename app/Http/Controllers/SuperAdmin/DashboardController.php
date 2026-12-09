<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\SystemHealth;
use Illuminate\Http\Request;

/** The super admin's overview: who is on the system, how much work is on it, and what changed lately. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SystemHealth $systemHealth)
    {
        $report = $systemHealth->report();
        $healthy = $report['database']['ok'] && ($report['database']['pending_migrations'] ?? 0) === 0 && ($report['queue']['failed'] ?? 0) === 0 && $report['storage']['writable'] && ! $report['environment']['warnings'];

        $term = Term::viewing();
        $byRole = User::query()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');

        return view('super-admin.dashboard', [
            'health' => $healthy,
            'term' => $term,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $r) => ['role' => $r, 'count' => (int) ($byRole[$r->value] ?? 0)]),
            'totalUsers' => User::count(),
            'deactivated' => User::whereNotNull('deactivated_at')->count(),
            'unverified' => config('academy.require_email_verification') ? User::whereNull('email_verified_at')->count() : 0,
            'teams' => $term ? Team::where('term_id', $term->id)->count() : 0,
            'projects' => $term ? Project::where('term_id', $term->id)->count() : 0,
            'newUsers' => User::where('created_at', '>=', now()->subWeek())->count(),
            'accountEvents' => Event::query()->with('actor')->where('type', 'like', 'user.%')->latest('id')->limit(6)->get(),
            'events' => Event::query()->with('actor')->latest('id')->limit(8)->get(),
            'recentUsers' => User::query()->latest('id')->limit(5)->get(),
        ]);
    }
}
