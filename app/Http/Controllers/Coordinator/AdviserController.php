<?php

namespace App\Http\Controllers\Coordinator;

use App\Enums\UserRole;
use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\ProjectStaff;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Coordinators assign (or change) the adviser of every team in the current term. */
class AdviserController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request)
    {
        $term = Term::current();
        $teams = $term
            ? Team::query()->where('term_id', $term->id)->with(['activeMembers.user', 'project.staff.user'])->orderBy('alias')->get()
            : collect();

        $faculty = User::query()->advisers()->orderBy('name')->get(['id', 'name']);
        $load = ProjectStaff::query()->where('type', 'adviser')->whereHas('project', fn ($q) => $q->where('term_id', $term?->id))
            ->selectRaw('user_id, count(*) as teams')->groupBy('user_id')->pluck('teams', 'user_id');

        $rows = $teams->map(fn (Team $t) => [
            'team' => $t,
            'project' => $t->project,
            'adviser' => $t->project?->staff->firstWhere('type', 'adviser')?->user,
        ])->sortBy(fn ($r) => [$r['adviser'] ? 1 : 0, $r['team']->alias])->values();

        return view('coordinator.advisers', [
            'term' => $term,
            'rows' => $rows,
            'faculty' => $faculty,
            'load' => $load,
            'unassigned' => $rows->whereNull('adviser')->count(),
        ]);
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $term = Term::current();
        abort_unless($term && $team->term_id === $term->id, 404);

        $data = $request->validate([
            'adviser_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', UserRole::Faculty->value)->orWhereJsonContains('extra_roles', 'faculty'))],
        ]);

        $project = $this->projects->forTeam($team);
        $this->authorize('assignAdviser', $project);

        $adviser = ! empty($data['adviser_id']) ? User::find($data['adviser_id']) : null;

        try {
            $this->projects->assignAdviser($team, $adviser, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['adviser' => $e->getMessage()]);
        }

        return back()->with('status', $adviser ? $adviser->name.' is now the adviser of '.$team->alias.'.' : 'The adviser of '.$team->alias.' was removed.');
    }
}
