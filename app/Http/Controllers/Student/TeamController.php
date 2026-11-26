<?php

namespace App\Http\Controllers\Student;

use App\Enums\TeamRole;
use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ChangeRoleRequest;
use App\Http\Requests\Student\JoinTeamRequest;
use App\Http\Requests\Student\StoreTeamRequest;
use App\Models\Term;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function __construct(private TeamService $teams) {}

    public function show(Request $request)
    {
        $term = Term::current();
        $team = $term ? $request->user()->currentTeam($term) : null;

        if ($team) {
            $this->authorize('view', $team);
            $team->load(['activeMembers.user', 'project']);
        }

        $taken = $team ? $team->activeMembers->pluck('role')->all() : [];

        return view('student.team', [
            'term' => $term,
            'team' => $team,
            'me' => $team?->memberFor($request->user()),
            'roles' => TeamRole::cases(),
            'taken' => $taken,
        ]);
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $term = $this->termOrFail();

        return $this->attempt(fn () => $this->teams->create($request->user(), $term, $request->string('alias'), TeamRole::from($request->string('role')->toString())), 'Team created. Share the join code with your teammates.');
    }

    public function join(JoinTeamRequest $request): RedirectResponse
    {
        $term = $this->termOrFail();

        return $this->attempt(fn () => $this->teams->join($request->user(), $term, $request->string('code'), TeamRole::from($request->string('role')->toString())), 'You joined the team.');
    }

    public function role(ChangeRoleRequest $request): RedirectResponse
    {
        $team = $this->myTeam($request);
        $this->authorize('update', $team);

        return $this->attempt(fn () => $this->teams->changeRole($request->user(), $team, TeamRole::from($request->string('role')->toString())), 'Your role was updated.');
    }

    public function leave(Request $request): RedirectResponse
    {
        $team = $this->myTeam($request);
        $this->authorize('update', $team);

        return $this->attempt(fn () => $this->teams->leave($request->user(), $team), 'You left the team.');
    }

    private function termOrFail(): Term
    {
        return Term::current() ?? abort(409, 'No term is open yet. Ask your coordinator.');
    }

    private function myTeam(Request $request)
    {
        $term = $this->termOrFail();

        return $request->user()->currentTeam($term) ?? abort(404);
    }

    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['team' => $e->getMessage()]);
        }

        return redirect()->route('student.team.show')->with('status', $success);
    }
}
