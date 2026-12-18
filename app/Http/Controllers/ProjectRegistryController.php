<?php

namespace App\Http\Controllers;

use App\Enums\Deliverable;
use App\Enums\Permission;
use App\Enums\ProjectStatus;
use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Journal;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\ConsultationLog;
use App\Services\ConsultationService;
use App\Services\ProjectService;
use App\Services\TeamService;
use App\Support\FacultyMode;
use App\Support\InstrumentScores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
        $term = Term::viewing();
        $user = $request->user();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->with(['activeMembers.user', 'project.staff.user'])->orderBy('alias')->get()
                ->filter(fn (Team $t) => $user->can('view', $t))->values()
            : collect();
        $teams = FacultyMode::filterTeams($user, $teams);

        // A panelist's list drops a team once every defense they sit on for it has passed. The team stays reachable under "Past defenses".
        $past = FacultyMode::isPanel($user)
            ? FacultyMode::panelDefenses($user, $term)->get()->groupBy('team_id')->map(fn ($defenses) => $defenses->every(fn (Defense $d) => $d->hasPassed()))
            : collect();

        // Which kind of defense each team is on: a team with a system_* defense is in the System defense tab, one with a
        // proposal/final defense (or none yet) in the Capstone defense tab. A team with both shows in both.
        $kinds = $term
            ? Defense::query()->forTerm($term)->get(['team_id', 'kind'])->groupBy('team_id')
            : collect();

        $rows = $teams->map(fn (Team $t) => [
            'tracks' => $this->tracksFor($kinds->get($t->id, collect())),
            'systemKinds' => $kinds->get($t->id, collect())->filter(fn (Defense $d) => $d->isSystem())->map(fn (Defense $d) => $d->kindLabel())->unique()->values()->all(),
            'past' => (bool) ($past[$t->id] ?? false),
            'team' => $t,
            'project' => $t->project,
            'status' => $t->project?->status ?? ProjectStatus::Draft,
            'adviser' => $t->project?->staff->firstWhere('type', 'adviser')?->user,
            'lead' => $t->activeMembers->firstWhere('role.value', 'pm')?->user,
        ]);

        $trackCounts = ['capstone' => $rows->filter(fn ($r) => in_array('capstone', $r['tracks'], true))->count(), 'system' => $rows->filter(fn ($r) => in_array('system', $r['tracks'], true))->count()];

        return view('projects.index', [
            'term' => $term,
            'rows' => $rows,
            'startTrack' => in_array($request->query('track'), ['capstone', 'system'], true)
                ? $request->query('track')
                : ($trackCounts['capstone'] === 0 && $trackCounts['system'] > 0 ? 'system' : 'capstone'),
            'trackCounts' => $trackCounts,
            'statusCounts' => $rows->countBy(fn ($r) => $r['status']->value),
            'canAssign' => $user->hasPermission(Permission::AdvisersAssign),
            'canMove' => $this->canMove($user),
            // The terms a coordinator can move a team into, capstone and system defense alike.
            'moveTerms' => $this->canMove($user) && $term ? Term::query()->where('id', '!=', $term->id)->orderByDesc('id')->get() : collect(),
        ]);
    }

    /** Every reviewer comment for the team, for the project page's Panel comments tab: a printable page, or a PDF with ?download=1. */
    public function panelComments(Request $request, Team $team)
    {
        $this->authorize('view', $team);
        $team->loadMissing('term');
        ['project' => $project, 'sections' => $sections, 'defenses' => $defenses] = $this->panelCommentsFor($team, $this->projects);

        if ($request->boolean('download')) {
            return $this->commentsPdf($team, $sections, 'All reviewers and score sheets', 'panel', $defenses);
        }

        return view('student.panel-comments', [
            'team' => $team, 'project' => $project, 'sections' => $sections, 'defenses' => $defenses,
            'downloadUrl' => route('projects.panel-comments', ['team' => $team, 'download' => 1]),
            'embed' => $request->boolean('embed'),
        ]);
    }

    /** Moving a team between terms (capstone or system defense) is the coordinator's call. */
    private function canMove(User $user): bool
    {
        return $user->hasPermission(Permission::PanelsManage) && ! FacultyMode::isAdviser($user) && ! FacultyMode::isPanel($user);
    }

    public function move(Request $request, Team $team, TeamService $teams): RedirectResponse
    {
        abort_unless($this->canMove($request->user()), 403);
        $to = Term::query()->findOrFail($request->validate(['term_id' => ['required', 'integer', 'exists:terms,id'], 'track' => ['nullable', Rule::in(['capstone', 'system'])]])['term_id']);

        try {
            $teams->moveToTerm($team, $to, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['move' => $e->getMessage()]);
        }

        return redirect()->route('projects.index', array_filter(['track' => $request->input('track')]))->with('status', 'Team '.$team->alias.' moved to '.$to->fullLabel().'. Its project and defenses moved with it.');
    }

    /** @param Collection<int, Defense> $defenses  @return list<'capstone'|'system'> */
    private function tracksFor($defenses): array
    {
        $tracks = [];
        if ($defenses->isEmpty() || $defenses->contains(fn (Defense $d) => ! $d->isSystem())) {
            $tracks[] = 'capstone';
        }
        if ($defenses->contains(fn (Defense $d) => $d->isSystem())) {
            $tracks[] = 'system';
        }

        return $tracks;
    }

    /**
     * What a panel member reads for the defense, opened on the team page itself: the manuscript for the team's next
     * defense (shown as a PDF), the test and research results, and the system diagram.
     *
     * @return array{version: ?DocumentVersion, tabs: list<array<string, mixed>>, diagrams: list<array<string, mixed>>}
     */
    private function panelTabs(Team $team, ?Project $project, $documents, $instruments, $diagrams, User $user): array
    {
        // The manuscript the panel reads: for a proposal defense the complete (D4) proposal; for a
        // final defense the ACM-formatted (D15) or complete (D16) manuscript; otherwise the newest file there is.
        $defenses = Defense::query()->where('team_id', $team->id)->orderBy('scheduled_at')->get();
        $next = $defenses->first(fn ($d) => $d->scheduled_at && $d->scheduled_at->isFuture()) ?? $defenses->last();
        $codes = ($next?->kind === 'proposal') ? ['D4'] : (($next?->kind === 'final') ? ['D15', 'D16'] : []);

        $version = null;
        foreach ($codes as $code) {
            if ($version = $documents->get($code)?->versions->first()) {
                break;
            }
        }
        $version ??= $project?->documents->flatMap->versions->sortByDesc('created_at')->first();

        $reviewed = $instruments->filter(fn ($i) => $i->review?->reviewed_at)->count();
        $list = $diagrams->sortByDesc('updated_at')->values();

        // Every file the team has submitted (the latest of each), in guideline order, so the panel can open any of them.
        $files = $documents->filter(fn ($d) => $d->versions->isNotEmpty() && $d->deliverable->isUpload())
            ->sortBy(fn ($d) => (int) substr($d->deliverable->value, 1))
            ->map(fn ($d) => ['id' => $d->versions->first()->id, 'code' => $d->deliverable->value, 'title' => $d->deliverable->title(), 'stage' => $d->deliverable->stage(),
                'url' => route('reviews.show', ['version' => $d->versions->first(), 'embed' => 1]), 'download' => route('projects.download', $d->versions->first())])
            ->values()->all();

        // The score sheet of the defense this person sits on the panel of (the next one if it is theirs).
        $mine = ($next && $next->panel()->where('user_id', $user->id)->exists()) ? $next : $defenses->first(fn ($d) => $d->panel()->where('user_id', $user->id)->exists());
        $score = $mine ? ['url' => route('evaluations.show', $mine), 'stat' => $mine->kindLabel().' · '.$mine->scheduled_at->format('M j, g:i A').($mine->isIssued() ? ' · verdict issued' : '')] : null;

        return [
            'score' => $score,
            'version' => $version,
            'files' => $files,
            'tabs' => [
                ['key' => 'doc', 'icon' => 'find_in_page', 'label' => 'The submitted document', 'ready' => (bool) $version,
                    'stat' => $version ? $version->document->deliverable->value.' · '.$version->document->deliverable->title().' (v'.$version->number.')' : 'No file uploaded yet'],
                ['key' => 'results', 'icon' => 'fact_check', 'label' => 'Test & research results', 'ready' => $instruments->isNotEmpty(),
                    'stat' => $instruments->isNotEmpty() ? $instruments->count().' shared · '.$reviewed.' reviewed' : 'None shared yet'],
                ['key' => 'diagram', 'icon' => 'account_tree', 'label' => 'System diagram', 'ready' => $list->isNotEmpty(),
                    'stat' => $list->isNotEmpty() ? $list->first()->title.($list->count() > 1 ? ' (+'.($list->count() - 1).' more)' : '') : 'No diagram yet'],
            ],
            'diagrams' => $list->map(fn ($d) => ['id' => $d->id, 'title' => $d->title, 'source' => $d->source, 'kind' => $d->graph ? 'Drawing' : 'Text', 'by' => $d->editor?->name, 'at' => $d->updated_at?->format('M j, Y')])->all(),
        ];
    }

    /** What each shared form scored, for the results panel on the team page. @return \Illuminate\Support\Collection<int, mixed> */
    private function resultScores($instruments)
    {
        return $instruments->mapWithKeys(function ($i) {
            $data = $i->data ?? [];

            return [$i->id => match (true) {
                $i->isUpload() => null,
                $i->type === 'functional' => InstrumentScores::functional($data),
                $i->type === 'usability' => InstrumentScores::usability($data),
                $i->type === 'research' => InstrumentScores::research($data),
                default => null,
            }];
        });
    }

    public function show(Request $request, Team $team)
    {
        $this->authorize('view', $team);

        $team->load(['activeMembers.user', 'project.staff.user', 'project.documents.versions.uploader']);
        $project = $team->project;
        $documents = $project?->documents->keyBy(fn ($d) => $d->deliverable->value) ?? collect();

        // Consultations and attendance are for the adviser and the coordinator; a panel member does not need them.
        $user = $request->user();
        // Working as a panel member means the panel's view, even for someone who is also an adviser or a coordinator.
        $seesConsultations = $project && ! FacultyMode::isPanel($user) && ($project->isAdvisedBy($user) || $user->hasPermission(Permission::TeamsViewAll));

        $journals = Journal::query()->whereIn('team_member_id', $team->activeMembers->pluck('id'))
            ->selectRaw('team_member_id, count(*) as entries, max(week_of) as latest')->groupBy('team_member_id')->get()->keyBy('team_member_id');

        $events = Event::query()->with('actor')
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('subject_type', $team->getMorphClass())->where('subject_id', $team->id))
                ->when($project, fn ($q) => $q->orWhere(fn ($w) => $w->where('subject_type', $project->getMorphClass())->where('subject_id', $project->id)))
                ->when($documents->isNotEmpty(), fn ($q) => $q->orWhere(fn ($w) => $w->where('subject_type', $documents->first()->getMorphClass())->whereIn('subject_id', $documents->pluck('id')))))
            ->when(! $seesConsultations, fn ($q) => $q->where('type', 'not like', 'consultation.%'))
            ->latest('id')->limit(30)->get();

        $instruments = $team->instruments()->with('review')->where(fn ($q) => $q->where('status', 'final')->orWhereHas('review', fn ($r) => $r->whereNotNull('reviewed_at')))->latest('updated_at')->get();
        $diagrams = $team->diagrams()->with('editor')->get();

        return view('projects.show', [
            'fullView' => (bool) $seesConsultations,
            'panel' => $seesConsultations ? null : $this->panelTabs($team, $project, $documents, $instruments, $diagrams, $user),
            'resultScores' => $seesConsultations ? collect() : $this->resultScores($instruments),
            'consultationLog' => $seesConsultations ? new ConsultationLog($team) : null,
            'liveConsultation' => $seesConsultations ? app(ConsultationService::class)->liveFor($project) : null,
            'milestones' => $this->milestones($project, $documents),
            'latestUpload' => $project?->documents->flatMap->versions->sortByDesc('created_at')->first(),
            'instruments' => $instruments,
            'team' => $team,
            'project' => $project,
            'status' => $project?->status ?? ProjectStatus::Draft,
            'adviser' => $project?->staff->firstWhere('type', 'adviser')?->user,
            'uploads' => collect(Deliverable::uploads())->map(fn (Deliverable $d) => [$d, $documents->get($d->value)?->versions->first(), $documents->get($d->value)?->versions->count() ?? 0]),
            'journals' => $journals,
            'journalEntries' => $seesConsultations ? Journal::query()->whereIn('team_member_id', $team->activeMembers->pluck('id'))->with('member.user')->orderByDesc('week_of')->get() : collect(),
            'diagrams' => $diagrams,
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

        $data = $request->validate([
            'decision' => ['required', 'in:approve,revise'],
            'note' => ['nullable', 'string', 'max:2000'],
            'sections' => ['nullable', 'array'],
            'sections.*' => ['string', Rule::in(array_keys(Project::REVISION_SECTIONS))],
        ]);

        try {
            $data['decision'] === 'approve'
                ? $this->projects->approve($project, $request->user(), $data['note'] ?? null)
                : $this->projects->requestRevision($project, $request->user(), $data['note'] ?? '', $data['sections'] ?? []);
        } catch (RuleViolation $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with('status', $data['decision'] === 'approve' ? 'Proposal approved.' : 'Sent back to the team for revision.');
    }

    public function download(DocumentVersion $version): StreamedResponse
    {
        $this->authorize('view', $version);
        abort_unless($version->fileExists(), 404);

        return Storage::disk('local')->download($version->path, $version->downloadName());
    }

    /**
     * The six steps of the capstone (docs/DESIGN.md, section 6) with progress read from what the team has uploaded.
     * Steps made only of generated forms have no files to count, so they follow the proposal status.
     *
     * @return list<array{step: int, codes: string, title: string, anchor: string, done: int, total: int, state: string}>
     */
    private function milestones(?Project $project, $documents): array
    {
        $steps = [
            [1, 'Team and title', 'Team & title', []],
            [2, 'Letter of approval with signatures, needs assessment and Chapters 1–3', 'Proposal defense', [Deliverable::D20, Deliverable::D21, Deliverable::D4]],
            [3, 'Technology to use and Chapter 4', 'Chapter 4', [Deliverable::D23, Deliverable::D22]],
            [4, 'ACM-formatted manuscript, Chapters 1–5, for the adviser and the panel', 'Final defense', [Deliverable::D15]],
        ];

        return array_map(function ($s) use ($project, $documents) {
            [$step, $codes, $title, $files] = $s;
            $total = count($files);
            $done = count(array_filter($files, fn (Deliverable $d) => $documents->get($d->value)?->versions->isNotEmpty()));

            if ($total === 0) {
                $submitted = $project && $project->status !== ProjectStatus::Draft;
                [$done, $total] = [$submitted ? 1 : 0, 1];
            }

            $uploaded = collect($files)->map(fn (Deliverable $d) => [$d, $documents->get($d->value)?->versions->first()]);

            return ['step' => $step, 'files' => $uploaded->all(), 'codes' => $codes, 'title' => $title, 'anchor' => $files ? 'deliverable-'.$files[0]->value : 'proposal', 'done' => $done, 'total' => $total,
                'state' => $done === $total ? 'done' : ($done > 0 ? 'active' : 'waiting')];
        }, $steps);
    }
}
