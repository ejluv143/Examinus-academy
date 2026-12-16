<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Defense;
use App\Models\Term;
use App\Services\ProjectService;
use Illuminate\Http\Request;

/**
 * Everything the reviewers wrote for the student's team in one report: the comments on every uploaded file and the
 * revision comments (findings) from each issued defense score sheet. Opens as a printable page, or downloads as a PDF.
 */
class PanelCommentsController extends Controller
{
    public function __invoke(Request $request, ProjectService $projects)
    {
        $term = Term::viewing();
        $team = $term ? $request->user()->currentTeam($term) : null;
        abort_unless($team, 404);

        $project = $projects->forTeam($team);
        $this->authorize('view', $project);

        $sections = $project->documents()->with('versions')->get()
            ->sortBy(fn ($d) => $d->deliverable->value, SORT_NATURAL)
            ->map(fn ($d) => ['document' => $d, 'version' => $d->versions->first(), 'comments' => $d->versions->first()?->printableComments() ?? collect()])
            ->filter(fn ($sec) => $sec['version'] && $sec['comments']->isNotEmpty())
            ->values();

        // Only defenses with an issued verdict: the same rule as the evaluation page.
        $defenses = Defense::query()->where('team_id', $team->id)->whereHas('grades')
            ->with(['findings' => fn ($q) => $q->with('author:id,name')->orderBy('id')])
            ->orderBy('scheduled_at')->get();

        if ($request->boolean('download')) {
            return $this->commentsPdf($team, $sections, 'All reviewers and score sheets', 'panel', $defenses);
        }

        return view('student.panel-comments', compact('team', 'project', 'sections', 'defenses'));
    }
}
