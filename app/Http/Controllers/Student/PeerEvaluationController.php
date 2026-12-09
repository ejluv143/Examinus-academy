<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\Term;
use App\Services\PeerEvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A student rates each teammate, never themselves, and may leave a note about each. The page only ever carries what they gave. */
class PeerEvaluationController extends Controller
{
    public function __construct(private PeerEvaluationService $peers) {}

    public function index(Request $request)
    {
        $team = $this->team($request);
        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you answer the peer evaluation.']);
        }

        $me = $team->memberFor($request->user());

        return view('student.peer-evaluation', [
            'team' => $team,
            // The teammates only: a student is rated by the others, not by themselves.
            'members' => $team->activeMembers()->with('user')->where('id', '!=', $me->id)->orderBy('id')->get(),
            'criteria' => $this->peers->criteria(),
            'given' => $this->peers->given($me),
            'notes' => $this->peers->givenNotes($me),
            'noteMax' => PeerEvaluationService::NOTE_MAX,
            'scale' => PeerEvaluationService::SCALE,
            'locked' => $this->peers->isLocked($team),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $team = $this->team($request) ?? abort(404);
        $data = $request->validate([
            'ratings' => ['required', 'array'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:'.PeerEvaluationService::NOTE_MAX],
        ]);

        try {
            $this->peers->save($team->memberFor($request->user()), $data['ratings'], $request->user(), $data['notes'] ?? []);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['ratings' => $e->getMessage()]);
        }

        return back()->with('status', 'Your ratings were saved. Your teammates cannot see them.');
    }

    private function team(Request $request): ?Team
    {
        $term = Term::viewing();

        return $term ? $request->user()->currentTeam($term) : null;
    }
}
