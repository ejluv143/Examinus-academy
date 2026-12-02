<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\Term;
use App\Services\PeerEvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A student rates every member of their team, themselves included. The page only ever carries the ratings they gave. */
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
            'me' => $me,
            // The student first, then the teammates.
            'members' => $team->activeMembers()->with('user')->orderBy('id')->get()->sortBy(fn ($m) => $m->id !== $me->id)->values(),
            'criteria' => $this->peers->criteria(),
            'given' => $this->peers->given($me),
            'scale' => PeerEvaluationService::SCALE,
            'locked' => $this->peers->isLocked($team),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $team = $this->team($request) ?? abort(404);
        $data = $request->validate(['ratings' => ['required', 'array']]);

        try {
            $this->peers->save($team->memberFor($request->user()), $data['ratings'], $request->user());
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['ratings' => $e->getMessage()]);
        }

        return back()->with('status', 'Your ratings were saved. Your teammates cannot see them.');
    }

    private function team(Request $request): ?Team
    {
        $term = Term::current();

        return $term ? $request->user()->currentTeam($term) : null;
    }
}
