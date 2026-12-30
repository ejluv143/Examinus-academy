<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\SystemHealth;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** The super admin's overview: who is on the system, how much work is on it, and what changed lately. */
class DashboardController extends Controller
{
    /** Seats drawn per role on the seating chart; the rest are counted as "+N". */
    private const SEATS = 48;

    public function __invoke(Request $request, SystemHealth $systemHealth)
    {
        $checks = $systemHealth->checks($systemHealth->report());

        $term = Term::viewing();
        $projects = $term ? Project::where('term_id', $term->id)->selectRaw('status, count(*) as n')->groupBy('status')->toBase()->pluck('n', 'status') : collect();
        $byRole = User::query()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');

        return view('super-admin.dashboard', [
            'health' => collect($checks)->every('ok'),
            'checks' => $checks,
            'term' => $term,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $r) => [
                'role' => $r,
                'count' => (int) ($byRole[$r->value] ?? 0),
                'people' => User::where('role', $r)->latest('id')->limit(self::SEATS)->get(['id', 'name', 'email', 'created_at', 'deactivated_at']),
            ]),
            'totalUsers' => User::count(),
            'deactivated' => User::whereNotNull('deactivated_at')->count(),
            'unverified' => config('academy.require_email_verification') ? User::whereNull('email_verified_at')->count() : 0,
            'teams' => $term ? Team::where('term_id', $term->id)->count() : 0,
            'projects' => $projects->sum(),
            'projectStatuses' => collect(ProjectStatus::cases())->map(fn (ProjectStatus $s) => ['label' => $s->label(), 'count' => (int) ($projects[$s->value] ?? 0)]),
            'days' => $this->activityByDay(),
            'newUsers' => User::where('created_at', '>=', now()->subWeek())->count(),
            'accountEvents' => Event::query()->with('actor')->where('type', 'like', 'user.%')->latest('id')->limit(6)->get(),
            'events' => Event::query()->with('actor')->latest('id')->limit(8)->get(),
            'recentUsers' => User::query()->latest('id')->limit(5)->get(),
        ]);
    }

    /**
     * Recorded changes per day for the last four weeks, in the school's time zone, oldest first.
     *
     * @return Collection<int, array{date: CarbonInterface, count: int}>
     */
    private function activityByDay(): Collection
    {
        $timezone = config('academy.timezone');
        $first = now($timezone)->startOfDay()->subDays(27);

        // Grouped by hour in the database, so a busy month is at most 672 rows, then moved to local days here.
        $perDay = Event::query()->where('created_at', '>=', $first->copy()->utc())
            ->selectRaw("date_format(created_at, '%Y-%m-%d %H:00:00') as hour, count(*) as n")->groupBy('hour')->toBase()->get()
            ->groupBy(fn (object $row) => Carbon::parse($row->hour, 'UTC')->setTimezone($timezone)->toDateString())
            ->map(fn (Collection $rows) => (int) $rows->sum('n'));

        return collect(range(0, 27))->map(function (int $i) use ($first, $perDay) {
            $date = $first->copy()->addDays($i);

            return ['date' => $date, 'count' => $perDay[$date->toDateString()] ?? 0];
        });
    }
}
