<?php

namespace App\Http\Controllers\Student;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Defense;
use App\Models\Grade;
use App\Models\Team;
use App\Models\Term;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $term = Term::current();
        $team = $term ? $user->currentTeam($term) : null;
        $team?->load(['activeMembers.user', 'project']);
        $project = $team?->project;
        $adviser = $project?->adviser();
        $memberCount = $team?->activeMembers->count() ?? 0;

        $steps = [
            ['label' => 'Create a team or join one with a code', 'done' => $team !== null, 'href' => route('student.team.show')],
            ['label' => 'Have at least '.Team::MIN_TO_PROPOSE.' members in your team', 'done' => $memberCount >= Team::MIN_TO_PROPOSE, 'href' => route('student.team.show')],
            ['label' => 'Fill in the project proposal', 'done' => (bool) $project?->isComplete(), 'href' => route('student.project.show')],
            ['label' => 'Choose an adviser', 'done' => $adviser !== null, 'href' => route('student.project.show')],
            ['label' => 'Submit the proposal', 'done' => $project && $project->status !== ProjectStatus::Draft, 'href' => route('student.project.show')],
        ];

        return view('student.dashboard', [
            'term' => $term,
            'team' => $team,
            'project' => $project,
            'adviser' => $adviser,
            'memberCount' => $memberCount,
            'defenses' => $team ? Defense::query()->where('team_id', $team->id)->with('panel.user')->orderBy('scheduled_at')->get() : collect(),
            'grades' => $team?->memberFor($user) ? Grade::query()->where('team_member_id', $team->memberFor($user)->id)->with('defense')->latest('issued_at')->get() : collect(),
            'approvals' => $team ? Approval::query()->whereHas('defense', fn ($q) => $q->where('team_id', $team->id))->with('defense')->latest('completed_at')->get() : collect(),
            'steps' => $steps,
            'next' => collect($steps)->firstWhere('done', false),
        ]);
    }
}
