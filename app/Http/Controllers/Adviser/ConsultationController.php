<?php

namespace App\Http\Controllers\Adviser;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Team;
use App\Models\Term;
use App\Services\ConsultationLog;
use App\Services\ConsultationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The adviser's consultation log: meetings with each team, with the monthly minimum in view. */
class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $consultations) {}

    public function index(Request $request)
    {
        $term = Term::current();
        $user = $request->user();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->whereHas('project.staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'))
                ->with(['activeMembers.user', 'project.consultations.adviser'])->orderBy('alias')->get()
            : collect();

        return view('adviser.consultations', [
            'term' => $term,
            'teams' => $teams,
            'month' => now(),
            'required' => Consultation::PER_MONTH,
            'counts' => $teams->mapWithKeys(fn (Team $t) => [$t->id => $this->consultations->countInMonth($t->project, now())]),
            'logs' => $teams->mapWithKeys(fn (Team $t) => [$t->id => new ConsultationLog($t)]),
            'live' => $teams->mapWithKeys(fn (Team $t) => [$t->id => $this->consultations->liveFor($t->project)]),
            'focus' => $request->integer('team'),
        ]);
    }

    public function store(Request $request, Team $team): RedirectResponse
    {
        $project = $team->project ?? abort(404);
        $data = $request->validate([
            'held_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'notes' => ['required', 'string', 'max:3000'],
            'attendees' => ['nullable', 'array'],
            'attendees.*' => ['integer'],
        ]);

        abort_unless($project->isAdvisedBy($request->user()), 403);

        try {
            $this->consultations->log($project, $request->user(), $data['held_on'], $data['notes'], $data['attendees'] ?? []);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['consultation' => $e->getMessage()]);
        }

        return redirect()->route('consultations.index', ['team' => $team->id])->with('status', 'Consultation logged for '.$team->alias.'.');
    }

    /** The adviser downloads a team's consultation log, for the teams they advise. */
    public function export(Request $request, Team $team, string $format)
    {
        $project = $team->project ?? abort(404);
        abort_unless($project->isAdvisedBy($request->user()), 403);

        return \App\Http\Controllers\Student\ConsultationController::download(new ConsultationLog($team), $format);
    }
}
