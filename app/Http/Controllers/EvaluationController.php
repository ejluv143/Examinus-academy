<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Finding;
use App\Models\Term;
use App\Services\FindingService;
use App\Services\GradingService;
use App\Services\PeerEvaluationService;
use App\Services\ProjectService;
use App\Support\FacultyMode;
use App\Support\IsoQualityCriteria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Defense evaluation. Panelists score their parts, the adviser scores the adviser's part, the coordinator enters
 * the peer part, and the panel chair issues the verdict. A coordinator or admin can read every evaluation.
 */
class EvaluationController extends Controller
{
    public function __construct(private GradingService $grading) {}

    /**
     * Coordinators, admins and advisers review: they read every panelist's evaluation but never fill one in. Someone who is also on a
     * panel scores in panel mode.
     */
    private function reviewing(Request $request): bool
    {
        $user = $request->user();

        // An adviser reads what each panelist gave; the panelists score.
        return FacultyMode::isAdviser($user) || ($user->hasPermission(Permission::TeamsViewAll) && ! FacultyMode::isPanel($user));
    }

    /** The panelist whose own evaluation is asked for with ?panelist=, for a reviewer only: 404 for anyone who is not on the panel. */
    private function panelistOf(Request $request, Defense $defense)
    {
        if (! $this->reviewing($request) || ! $request->filled('panelist')) {
            return null;
        }

        return $this->grading->scorers($defense)->firstWhere('user_id', (int) $request->query('panelist')) ?? abort(404);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $term = Term::viewing();

        $defenses = $term
            ? Defense::query()->forTerm($term)->assigned()
                ->with(['team.project.staff', 'team.activeMembers', 'panel.user', 'grades'])->orderBy('scheduled_at')->get()
                ->filter(fn (Defense $d) => $user->can('evaluate', $d))->values()
            : collect();
        $defenses = FacultyMode::filterDefenses($user, $defenses);

        // Active defenses first (soonest first), then the ones whose date has passed (latest first).
        $defenses = $defenses->sortBy(fn (Defense $d) => $d->hasPassed() ? [1, -$d->scheduled_at->timestamp] : [0, $d->scheduled_at->timestamp])->values();

        $rows = $defenses->map(function (Defense $d) use ($user) {
            $summary = $this->grading->summary($d);

            return [
                'defense' => $d,
                'mine' => $this->grading->partsFor($d, $user),
                'summary' => $summary,
                'chair' => $d->panel->firstWhere('role', 'chair')?->user_id === $user->id,
            ];
        });

        return view('evaluations.index', [
            'term' => $term,
            'rows' => $rows,
            'toIssue' => $rows->filter(fn ($r) => $r['chair'] && $r['summary']['ready'])->count(),
            'issuedCount' => $rows->filter(fn ($r) => $r['summary']['issued'])->count(),
        ]);
    }

    /** The official Evaluation for Capstone Final Defense form, filled with the defense's details, ready to print or save as PDF. */
    public function form(Request $request, Defense $defense)
    {
        $this->authorize('evaluate', $defense);
        abort_unless(in_array($defense->kind, ['proposal', 'final'], true), 404);
        $defense->load(['team.term', 'team.project', 'team.activeMembers.user']);
        $panelist = $this->panelistOf($request, $defense);

        return view('evaluations.form', [
            'panelist' => $panelist,
            'defense' => $defense,
            'team' => $defense->team,
            'project' => $defense->team->project,
            'students' => $defense->team->activeMembers->values(),
            'bands' => $this->grading->profile($defense->kind)['bands'],
            // The page's scores, so the printed form shows what the page shows: the viewer's own item scores and the panel's totals.
            'profile' => $this->grading->profile($defense->kind),
            'summary' => $panelist ? $this->grading->summaryFor($defense, $panelist->user) : $this->grading->summary($defense),
            'values' => $this->grading->mine($defense, $panelist ? $panelist->user : $request->user()),
        ]);
    }

    /** The blank official form for the students on the team. Panel scores stay private until the coordinator releases the grades. */
    public function studentForm(Defense $defense)
    {
        abort_unless(in_array($defense->kind, ['proposal', 'final'], true), 404);
        $this->authorize('downloadForm', $defense);
        $defense->load(['team.term', 'team.project', 'team.activeMembers.user']);
        $profile = $this->grading->profile($defense->kind);

        return view('evaluations.form', [
            'defense' => $defense,
            'team' => $defense->team,
            'project' => $defense->team->project,
            'students' => $defense->team->activeMembers->values(),
            'bands' => $profile['bands'],
            'profile' => $profile,
            'summary' => ['students' => []],
            'values' => [],
            'back' => route('student.dashboard'),
        ]);
    }

    /** Every reviewer comment for the defense's team (file comments and issued score-sheet findings): a printable page, or a PDF with ?download=1. */
    public function panelComments(Request $request, Defense $defense, ProjectService $projects)
    {
        $this->authorize('evaluate', $defense);
        $team = $defense->team()->with('term')->firstOrFail();
        ['project' => $project, 'sections' => $sections, 'defenses' => $defenses] = $this->panelCommentsFor($team, $projects);

        if ($request->boolean('download')) {
            return $this->commentsPdf($team, $sections, 'All reviewers and score sheets', 'panel', $defenses);
        }

        return view('student.panel-comments', [
            'team' => $team, 'project' => $project, 'sections' => $sections, 'defenses' => $defenses,
            'downloadUrl' => route('evaluations.panel-comments', ['defense' => $defense, 'download' => 1]),
        ]);
    }

    public function show(Request $request, Defense $defense, PeerEvaluationService $peers)
    {
        $this->authorize('evaluate', $defense);
        $user = $request->user();
        $defense->load(['team.project.staff.user', 'team.activeMembers.user', 'panel.user']);

        $profile = $this->grading->profile($defense->kind);
        $review = $this->reviewing($request);
        $panelist = $this->panelistOf($request, $defense);
        $mine = $review ? [] : $this->grading->partsFor($defense, $user);
        $peerPart = collect($profile['parts'])->firstWhere('key', 'peer');

        // ?embed=1 is the sheet without the app's menus, shown inside the team page's score sheet panel.
        return view($request->boolean('embed') ? 'evaluations.embed' : 'evaluations.show', [
            'defense' => $defense,
            'team' => $defense->team,
            'profile' => $profile,
            'review' => $review,
            'panelist' => $panelist,
            'scorers' => $this->grading->scorers($defense)->sortBy(fn ($s) => $s->role === 'chair' ? 0 : 1)->values(),
            'progress' => $review ? $this->grading->progress($defense) : [],
            'summary' => $panelist ? $this->grading->summaryFor($defense, $panelist->user) : $this->grading->summary($defense),
            'myParts' => collect($profile['parts'])->filter(fn ($p) => in_array($p['key'], $mine, true))->values(),
            'rubric' => $this->grading->rubric($defense),
            'scale' => IsoQualityCriteria::SCALE,
            'questions' => IsoQualityCriteria::QUESTIONS,
            'findings' => $defense->findings()->with(['author', 'verifier'])->get(),
            'values' => $this->grading->mine($defense, $panelist ? $panelist->user : $user),
            'isChair' => ! $review && $defense->panel->firstWhere('role', 'chair')?->user_id === $user->id,
            'panelCount' => $this->grading->scorers($defense)->count(),
            'canScore' => ! $review && $user->can('score', $defense),
            'isPanelist' => ! $review && $this->grading->scorers($defense)->contains('user_id', $user->id),
            // What the students gave each other, beside the peer part it feeds.
            'peer' => $peerPart && $user->can('viewPeerEvaluations', $defense->team) ? $peers->results($defense->team, $peerPart['max']) : null,
        ]);
    }

    public function save(Request $request, Defense $defense): RedirectResponse
    {
        $this->authorize('evaluate', $defense);

        if ($this->reviewing($request)) {
            return back()->withErrors(['evaluation' => 'This view is read-only. Switch to panel mode to fill in your own scores.']);
        }

        try {
            $this->grading->save($defense, $request->user(), $request->input('scores', []));
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['evaluation' => $e->getMessage()]);
        }

        return back()->with('status', 'Your scores were saved.');
    }

    public function addFinding(Request $request, Defense $defense, FindingService $findings): RedirectResponse
    {
        $this->authorize('score', $defense);
        abort_if($this->reviewing($request), 403, 'This view is read-only.');
        $data = $request->validate([
            'characteristic' => ['nullable', 'string', 'max:160'], 'finding' => ['required', 'string', 'max:2000'],
            'severity' => ['required', 'in:minor,major,critical'], 'corrective_action' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $findings->add($defense, $request->user(), $data['characteristic'] ?? null, $data['finding'], $data['severity'], $data['corrective_action']);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['finding' => $e->getMessage()]);
        }

        return back()->with('status', 'Finding recorded.');
    }

    public function updateFinding(Request $request, Finding $finding, FindingService $findings): RedirectResponse
    {
        $this->authorize('score', $finding->defense);
        abort_if($this->reviewing($request), 403, 'This view is read-only.');
        $data = $request->validate([
            'characteristic' => ['nullable', 'string', 'max:160'], 'finding' => ['required', 'string', 'max:2000'],
            'severity' => ['required', 'in:minor,major,critical'], 'corrective_action' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $findings->update($finding, $request->user(), $data['characteristic'] ?? null, $data['finding'], $data['severity'], $data['corrective_action']);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['finding_edit' => $e->getMessage()]);
        }

        return back()->with('status', 'Finding updated.');
    }

    public function verifyFinding(Request $request, Finding $finding, FindingService $findings): RedirectResponse
    {
        $this->authorize('score', $finding->defense);
        abort_if($this->reviewing($request), 403, 'This view is read-only.');
        $findings->verify($finding, $request->user());

        return back()->with('status', 'Finding marked as verified.');
    }

    public function issue(Request $request, Defense $defense): RedirectResponse
    {
        $this->authorize('evaluate', $defense);

        if ($this->reviewing($request)) {
            return back()->withErrors(['evaluation' => 'This view is read-only. Only the panel chair issues the verdict.']);
        }

        try {
            $this->grading->issue($defense, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['evaluation' => $e->getMessage()]);
        }

        return back()->with('status', 'Verdict issued. The grades are now final.');
    }
}
