<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\Term;
use App\Support\FacultyMode;
use Illuminate\Http\Request;

/**
 * Diagrams a staff member may read. They pick a team (project) first, then see that team's diagrams:
 * a coordinator or admin can pick any team, an adviser or panelist the teams they advise or sit on the panel of. Read only.
 */
class DiagramBrowserController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $term = Term::viewing();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->with(['diagrams.editor', 'project'])->orderBy('alias')->get()
                ->filter(fn (Team $t) => $user->can('view', $t))->values()
            : collect();
        $teams = FacultyMode::filterTeams($user, $teams);

        $only = $teams->firstWhere('id', $request->integer('team'));

        return view('diagrams.index', [
            'term' => $term,
            'teams' => $teams,
            'only' => $only,
            'total' => $teams->sum(fn (Team $t) => $t->diagrams->count()),
        ]);
    }
}
