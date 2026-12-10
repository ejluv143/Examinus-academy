<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Term;
use App\Services\ProjectService;
use Illuminate\Http\Request;

/** The student's Projects page: the team's projects as cards, with a New project button. */
class ProjectsController extends Controller
{
    public function index(Request $request, ProjectService $projects)
    {
        $term = Term::viewing();
        $team = $term ? $request->user()->currentTeam($term) : null;

        // The student's own issued results, with how each was made up: the score card on the project.
        $member = $team?->memberFor($request->user());
        $grades = $member ? Grade::query()->where('team_member_id', $member->id)->with('defense')->latest('issued_at')->get() : collect();

        return view('student.projects', [
            'grades' => $grades,
            'term' => $term,
            'team' => $team,
            // A team always has its first project; it is made the first time the page opens, as on the other student pages.
            'projects' => $team ? collect([$projects->forTeam($team)]) : collect(),
        ]);
    }
}
