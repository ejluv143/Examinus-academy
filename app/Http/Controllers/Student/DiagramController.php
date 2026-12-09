<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Term;
use Illuminate\Http\Request;

/** The diagrams page. Diagrams are read and written through the GraphQL API (see graphql/schema.graphql). */
class DiagramController extends Controller
{
    public function index(Request $request)
    {
        $term = Term::viewing();
        $team = $term ? $request->user()->currentTeam($term) : null;

        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you make diagrams.']);
        }

        return view('student.diagrams', ['team' => $team]);
    }
}
