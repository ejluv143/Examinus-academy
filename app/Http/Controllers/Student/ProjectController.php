<?php

namespace App\Http\Controllers\Student;

use App\Enums\ProjectCategory;
use App\Enums\UserRole;
use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveProjectRequest;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function show(Request $request)
    {
        $team = $this->team($request);

        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you write a proposal.']);
        }

        $project = $this->projects->forTeam($team);
        $this->authorize('view', $project);
        $team->load('activeMembers.user');

        return view('student.project', [
            'team' => $team,
            'project' => $project,
            'adviser' => $project->adviser(),
            'categories' => ProjectCategory::cases(),
            'faculty' => User::query()->where('role', UserRole::Faculty->value)->orderBy('name')->get(['id', 'name']),
            'canEdit' => $request->user()->can('update', $project),
            'canSubmit' => $request->user()->can('submit', $project),
            'memberCount' => $team->activeMembers->count(),
            'minMembers' => Team::MIN_TO_PROPOSE,
        ]);
    }

    public function update(SaveProjectRequest $request): RedirectResponse
    {
        $team = $this->team($request) ?? abort(404);
        $project = $this->projects->forTeam($team);
        $this->authorize('update', $project);

        $adviser = $request->integer('adviser_id') ? User::find($request->integer('adviser_id')) : null;

        try {
            $this->projects->saveDraft($project, $request->safe()->only(['title', 'category', 'scope', 'limitations', 'plan']), $adviser, $request->user());
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['project' => $e->getMessage()]);
        }

        return redirect()->route('student.project.show')->with('status', 'Draft saved.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $team = $this->team($request) ?? abort(404);
        $project = $this->projects->forTeam($team);
        $this->authorize('submit', $project);

        try {
            $this->projects->submit($project, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['project' => $e->getMessage()]);
        }

        return redirect()->route('student.project.show')->with('status', 'Proposal submitted. Your adviser can now review it.');
    }

    private function team(Request $request): ?Team
    {
        $term = Term::current();

        return $term ? $request->user()->currentTeam($term) : null;
    }
}
