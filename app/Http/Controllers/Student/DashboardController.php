<?php

namespace App\Http\Controllers\Student;

use App\Enums\Deliverable;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Defense;
use App\Models\Grade;
use App\Models\Journal;
use App\Models\Team;
use App\Models\Term;
use App\Services\JournalService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $term = Term::viewing();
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

        $defenses = $team ? Defense::query()->where('team_id', $team->id)->with('panel.user')->orderBy('scheduled_at')->get() : collect();
        $grades = $team?->memberFor($user) ? Grade::query()->where('team_member_id', $team->memberFor($user)->id)->with('defense')->latest('issued_at')->get() : collect();
        $approvals = $team ? Approval::query()->whereHas('defense', fn ($q) => $q->where('team_id', $team->id))->with('defense')->latest('completed_at')->get() : collect();

        // The whole road, in order. The first five are the "first steps"; the rest follow the adviser, the defense and the final approval.
        $road = [
            ['key' => 'team', 'label' => 'Team', 'sub' => $team?->alias ?? 'Not yet', 'done' => $steps[0]['done'], 'href' => $steps[0]['href']],
            ['key' => 'members', 'label' => 'Members', 'sub' => $memberCount.' of '.Team::MAX_MEMBERS, 'done' => $steps[1]['done'], 'href' => $steps[1]['href']],
            ['key' => 'proposal', 'label' => 'Proposal', 'sub' => $project?->status->label() ?? 'Not started', 'done' => $steps[2]['done'], 'href' => $steps[2]['href']],
            ['key' => 'adviser', 'label' => 'Adviser', 'sub' => $adviser?->name ?? 'Not chosen', 'done' => $steps[3]['done'], 'href' => $steps[3]['href']],
            ['key' => 'submit', 'label' => 'Submit', 'sub' => $project?->status === ProjectStatus::RevisionRequested ? 'Sent back' : ($steps[4]['done'] ? 'Submitted' : 'Waiting'), 'done' => $steps[4]['done'], 'href' => $steps[4]['href']],
            ['key' => 'approved', 'label' => 'Approved', 'sub' => 'By your adviser', 'done' => $project?->status === ProjectStatus::ApprovedByAdviser, 'href' => route('student.project.show')],
            ['key' => 'defense', 'label' => 'Defense', 'sub' => $defenses->isNotEmpty() ? $defenses->first()->scheduled_at->format('M j') : 'Not scheduled', 'done' => $grades->isNotEmpty(), 'href' => route('student.dashboard')],
            ['key' => 'sheet', 'label' => 'Final', 'sub' => 'Approval complete', 'done' => $approvals->isNotEmpty(), 'href' => route('student.submissions.index')],
        ];

        $member = $team?->memberFor($user);
        $weekStart = app(JournalService::class)->weekStart(now())->toDateString();
        $uploaded = $project ? $project->documents()->whereHas('versions')->get()->map(fn ($d) => $d->deliverable->value)->all() : [];

        return view('student.dashboard', [
            'road' => $road,
            'revisionNote' => $project?->status === ProjectStatus::RevisionRequested ? $project->review_note : null,
            'hearing' => $defenses->first(fn ($d) => $d->scheduled_at->isFuture()),
            'week' => $member ? Journal::query()->where('team_member_id', $member->id)->whereDate('week_of', $weekStart)->first() : null,
            'deliverables' => collect(Deliverable::uploads())->map(fn ($d) => ['code' => $d->value, 'title' => $d->title(), 'done' => in_array($d->value, $uploaded, true)])->all(),
            'diagramCount' => $team ? $team->diagrams()->count() : 0,
            'term' => $term,
            'team' => $team,
            'project' => $project,
            'adviser' => $adviser,
            'memberCount' => $memberCount,
            'defenses' => $defenses,
            'grades' => $grades,
            'approvals' => $approvals,
            'steps' => $steps,
            'next' => collect($steps)->firstWhere('done', false),
        ]);
    }
}
