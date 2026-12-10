<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Term;
use App\Services\ProjectService;
use Illuminate\Http\Request;

/** The proposal page. The proposal is read, saved and submitted through the GraphQL API (see graphql/schema.graphql). */
class ProjectController extends Controller
{
    public function show(Request $request, ProjectService $projects)
    {
        $term = Term::viewing();
        $team = $term ? $request->user()->currentTeam($term) : null;

        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you write a proposal.']);
        }

        $project = $projects->forTeam($team);
        $this->authorize('view', $project);

        // Technology to use is asked in a system defense proposal only.
        return view('student.project', ['team' => $team, 'system' => $project->term?->track === 'system']);
    }
}
