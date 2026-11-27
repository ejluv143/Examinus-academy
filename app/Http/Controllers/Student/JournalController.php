<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Term;
use Illuminate\Http\Request;

/** The journal page. Entries are read and written through the GraphQL API (see graphql/schema.graphql). */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        $term = Term::current();
        $team = $term ? $request->user()->currentTeam($term) : null;

        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you keep a journal.']);
        }

        return view('student.journal', ['team' => $team]);
    }
}
