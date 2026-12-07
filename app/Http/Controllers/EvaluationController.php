<?php

namespace App\Http\Controllers;

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Finding;
use App\Models\Term;
use App\Services\FindingService;
use App\Services\GradingService;
use App\Services\PeerEvaluationService;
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

    public function index(Request $request)
    {
        $user = $request->user();
        $term = Term::current();

        $defenses = $term
            ? Defense::query()->forTerm($term)->assigned()
                ->with(['team.project.staff', 'team.activeMembers', 'panel.user', 'grades'])->orderBy('scheduled_at')->get()
                ->filter(fn (Defense $d) => $user->can('evaluate', $d))->values()
            : collect();
        $defenses = FacultyMode::filterDefenses($user, $defenses);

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
        abort_unless($defense->kind === 'final', 404);
        $defense->load(['team.term', 'team.project', 'team.activeMembers.user']);

        return view('evaluations.form', [
            'defense' => $defense,
            'team' => $defense->team,
            'project' => $defense->team->project,
            'students' => $defense->team->activeMembers->values(),
            'bands' => $this->grading->profile('final')['bands'],
            // The page's scores, so the printed form shows what the page shows: the viewer's own item scores and the panel's totals.
            'profile' => $this->grading->profile('final'),
            'summary' => $this->grading->summary($defense),
            'values' => $this->grading->mine($defense, $request->user()),
        ]);
    }

    /** The blank official form for the students on the team. Panel scores stay private until the coordinator releases the grades. */
    public function studentForm(Defense $defense)
    {
        abort_unless($defense->kind === 'final', 404);
        $this->authorize('downloadForm', $defense);
        $defense->load(['team.term', 'team.project', 'team.activeMembers.user']);
        $profile = $this->grading->profile('final');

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

    public function show(Request $request, Defense $defense, PeerEvaluationService $peers)
    {
        $this->authorize('evaluate', $defense);
        $user = $request->user();
        $defense->load(['team.project.staff.user', 'team.activeMembers.user', 'panel.user']);

        $profile = $this->grading->profile($defense->kind);
        $mine = $this->grading->partsFor($defense, $user);
        $peerPart = collect($profile['parts'])->firstWhere('key', 'peer');

        // ?embed=1 is the sheet without the app's menus, shown inside the team page's score sheet panel.
        return view($request->boolean('embed') ? 'evaluations.embed' : 'evaluations.show', [
            'defense' => $defense,
            'team' => $defense->team,
            'profile' => $profile,
            'summary' => $this->grading->summary($defense),
            'myParts' => collect($profile['parts'])->filter(fn ($p) => in_array($p['key'], $mine, true))->values(),
            'rubric' => $this->grading->rubric($defense),
            'scale' => IsoQualityCriteria::SCALE,
            'questions' => IsoQualityCriteria::QUESTIONS,
            'findings' => $defense->findings()->with(['author', 'verifier'])->get(),
            'values' => $this->grading->mine($defense, $user),
            'isChair' => $defense->panel->firstWhere('role', 'chair')?->user_id === $user->id,
            'panelCount' => $this->grading->scorers($defense)->count(),
            'canScore' => $user->can('score', $defense),
            'isPanelist' => $this->grading->scorers($defense)->contains('user_id', $user->id),
            // What the students gave each other, beside the peer part it feeds.
            'peer' => $peerPart && $user->can('viewPeerEvaluations', $defense->team) ? $peers->results($defense->team, $peerPart['max']) : null,
        ]);
    }

    public function save(Request $request, Defense $defense): RedirectResponse
    {
        $this->authorize('evaluate', $defense);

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
        $findings->verify($finding, $request->user());

        return back()->with('status', 'Finding marked as verified.');
    }

    public function issue(Request $request, Defense $defense): RedirectResponse
    {
        $this->authorize('evaluate', $defense);

        try {
            $this->grading->issue($defense, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['evaluation' => $e->getMessage()]);
        }

        return back()->with('status', 'Verdict issued. The grades are now final.');
    }
}
