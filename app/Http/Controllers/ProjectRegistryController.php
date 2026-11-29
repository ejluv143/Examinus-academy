<?php

namespace App\Http\Controllers;

use App\Enums\Deliverable;
use App\Enums\Permission;
use App\Enums\ProjectStatus;
use App\Exceptions\RuleViolation;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Journal;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use App\Services\ConsultationLog;
use App\Services\ConsultationService;
use App\Services\ProjectService;
use App\Support\FacultyMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The staff side of projects: the registry of the term's teams and one team's whole capstone.
 * Coordinators and admins see every team; an adviser sees only the teams they advise.
 */
class ProjectRegistryController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request)
    {
        $term = Term::current();
        $user = $request->user();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->with(['activeMembers.user', 'project.staff.user'])->orderBy('alias')->get()
                ->filter(fn (Team $t) => $user->can('view', $t))->values()
            : collect();
        $teams = FacultyMode::filterTeams($user, $teams);

        $rows = $teams->map(fn (Team $t) => [
            'team' => $t,
            'project' => $t->project,
            'status' => $t->project?->status ?? ProjectStatus::Draft,
            'adviser' => $t->project?->staff->firstWhere('type', 'adviser')?->user,
            'lead' => $t->activeMembers->firstWhere('role.value', 'pm')?->user,
        ]);

        return view('projects.index', [
            'term' => $term,
            'rows' => $rows,
            'statusCounts' => $rows->countBy(fn ($r) => $r['status']->value),
            'canAssign' => $user->hasPermission(Permission::AdvisersAssign),
        ]);
    }

    public function show(Request $request, Team $team)
    {
        $this->authorize('view', $team);

        $team->load(['activeMembers.user', 'project.staff.user', 'project.documents.versions.uploader']);
        $project = $team->project;
        $documents = $project?->documents->keyBy(fn ($d) => $d->deliverable->value) ?? collect();

        $journals = Journal::query()->whereIn('team_member_id', $team->activeMembers->pluck('id'))
            ->selectRaw('team_member_id, count(*) as entries, max(week_of) as latest')->groupBy('team_member_id')->get()->keyBy('team_member_id');

        $events = Event::query()->with('actor')
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('subject_type', $team->getMorphClass())->where('subject_id', $team->id))
                ->when($project, fn ($q) => $q->orWhere(fn ($w) => $w->where('subject_type', $project->getMorphClass())->where('subject_id', $project->id)))
                ->when($documents->isNotEmpty(), fn ($q) => $q->orWhere(fn ($w) => $w->where('subject_type', $documents->first()->getMorphClass())->whereIn('subject_id', $documents->pluck('id')))))
            ->latest('id')->limit(30)->get();

        return view('projects.show', [
            'consultationLog' => $project ? new ConsultationLog($team) : null,
            'liveConsultation' => $project ? app(ConsultationService::class)->liveFor($project) : null,
            'milestones' => $this->milestones($project, $documents),
            'latestUpload' => $project?->documents->flatMap->versions->sortByDesc('created_at')->first(),
            'team' => $team,
            'project' => $project,
            'status' => $project?->status ?? ProjectStatus::Draft,
            'adviser' => $project?->staff->firstWhere('type', 'adviser')?->user,
            'uploads' => collect(Deliverable::uploads())->map(fn (Deliverable $d) => [$d, $documents->get($d->value)?->versions->first(), $documents->get($d->value)?->versions->count() ?? 0]),
            'journals' => $journals,
            'diagrams' => $team->diagrams()->with('editor')->get(),
            'events' => $events,
            'canAssign' => $request->user()->hasPermission(Permission::AdvisersAssign),
            'canDecide' => $project && $request->user()->can('review', $project) && $project->status === ProjectStatus::Proposed,
        ]);
    }

    /** The adviser approves a submitted proposal or sends it back with a reason. */
    public function decide(Request $request, Team $team): RedirectResponse
    {
        $project = $team->project ?? abort(404);
        $this->authorize('review', $project);

        $data = $request->validate(['decision' => ['required', 'in:approve,revise'], 'note' => ['required_if:decision,revise', 'nullable', 'string', 'max:2000']]);

        try {
            $data['decision'] === 'approve'
                ? $this->projects->approve($project, $request->user())
                : $this->projects->requestRevision($project, $request->user(), $data['note']);
        } catch (RuleViolation $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with('status', $data['decision'] === 'approve' ? 'Proposal approved.' : 'Sent back to the team for revision.');
    }

    public function download(DocumentVersion $version): StreamedResponse
    {
        $this->authorize('view', $version);
        abort_unless(Storage::disk('local')->exists($version->path), 404);

        return Storage::disk('local')->download($version->path, $version->original_name);
    }

    /**
     * The six steps of the capstone (docs/DESIGN.md, section 6) with progress read from what the team has uploaded.
     * Steps made only of generated forms have no files to count, so they follow the proposal status.
     *
     * @return list<array{step: int, codes: string, title: string, done: int, total: int, state: string}>
     */
    private function milestones(?Project $project, $documents): array
    {
        $steps = [
            [1, 'D1–D3', 'Team & title', []],
            [2, 'D4–D8', 'Proposal defense', [Deliverable::D4, Deliverable::D6, Deliverable::D7, Deliverable::D8]],
            [3, 'D11', 'Prototype 1', [Deliverable::D11]],
            [4, 'D12', 'Prototype 2', [Deliverable::D12]],
            [5, 'D13', 'Prototype 3', [Deliverable::D13]],
            [6, 'D14–D18', 'Final defense', [Deliverable::D15, Deliverable::D16, Deliverable::D17, Deliverable::D18]],
        ];

        return array_map(function ($s) use ($project, $documents) {
            [$step, $codes, $title, $files] = $s;
            $total = count($files);
            $done = count(array_filter($files, fn (Deliverable $d) => $documents->get($d->value)?->versions->isNotEmpty()));

            if ($total === 0) {
                $submitted = $project && $project->status !== ProjectStatus::Draft;
                [$done, $total] = [$submitted ? 1 : 0, 1];
            }

            return ['step' => $step, 'codes' => $codes, 'title' => $title, 'done' => $done, 'total' => $total,
                'state' => $done === $total ? 'done' : ($done > 0 ? 'active' : 'waiting')];
        }, $steps);
    }
}
