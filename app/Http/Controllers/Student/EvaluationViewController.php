<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Defense;
use App\Models\Term;
use App\Services\GradingService;
use App\Support\IsoQualityCriteria;
use Illuminate\Http\Request;

/**
 * The student's read-only view of the defense evaluation, the same sheet a coordinator reads (the panel's total, or
 * one panelist's own form) with the revision comments. Nothing shows before the verdict is issued, and nothing can be edited.
 */
class EvaluationViewController extends Controller
{
    public function __construct(private GradingService $grading) {}

    public function index(Request $request)
    {
        $team = $this->team($request);
        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team to see your evaluation.']);
        }

        $latest = Defense::query()->where('team_id', $team->id)->whereHas('grades')->orderByDesc('scheduled_at')->first();

        return $latest
            ? redirect()->route('student.evaluation.show', $latest)
            : view('student.evaluation', ['defense' => null, 'defenses' => collect()]);
    }

    public function show(Request $request, Defense $defense)
    {
        $this->authorize('viewResults', $defense);
        $defense->load(['team.project.staff.user', 'team.activeMembers.user', 'panel.user']);

        $profile = $this->grading->profile($defense->kind);
        $scorers = $this->grading->scorers($defense)->sortBy(fn ($s) => $s->role === 'chair' ? 0 : 1)->values();
        $panelist = $request->filled('panelist') ? ($scorers->firstWhere('user_id', (int) $request->query('panelist')) ?? abort(404)) : null;

        return view('student.evaluation', [
            'defenses' => Defense::query()->where('team_id', $defense->team_id)->whereHas('grades')->orderByDesc('scheduled_at')->get(),
            'defense' => $defense,
            'team' => $defense->team,
            'profile' => $profile,
            'review' => true,
            'studentView' => true,
            'panelist' => $panelist,
            'scorers' => $scorers,
            'progress' => $this->grading->progress($defense),
            'summary' => $panelist ? $this->grading->summaryFor($defense, $panelist->user) : $this->grading->summary($defense),
            'myParts' => collect(),
            'rubric' => $this->grading->rubric($defense),
            'scale' => IsoQualityCriteria::SCALE,
            'questions' => IsoQualityCriteria::QUESTIONS,
            'findings' => $defense->findings()->with(['author', 'verifier'])->get(),
            'values' => $this->grading->mine($defense, $panelist ? $panelist->user : $request->user()),
            'isChair' => false,
            'panelCount' => $scorers->count(),
            'canScore' => false,
            'isPanelist' => false,
            'peer' => null,
            'myResult' => $this->result($defense, $request),
        ]);
    }

    /** The student's own issued result, and how many revision comments the panel left on this defense. */
    private function result(Defense $defense, Request $request): ?array
    {
        $grade = $defense->grades()->whereHas('member', fn ($q) => $q->where('user_id', $request->user()->id))->first();
        if (! $grade) {
            return null;
        }
        $findings = $defense->findings()->get();

        return ['verdict' => $grade->verdict, 'total' => $grade->total, 'comments' => $findings->count(), 'open' => $findings->filter->isOpen()->count()];
    }

    private function team(Request $request)
    {
        $term = Term::viewing();

        return $term ? $request->user()->currentTeam($term) : null;
    }
}
