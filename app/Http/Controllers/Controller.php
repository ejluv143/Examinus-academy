<?php

namespace App\Http\Controllers;

use App\Models\Defense;
use App\Models\Project;
use App\Models\Team;
use App\Services\ProjectService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Everything the reviewers wrote for a team: the latest file's comments per document, and the findings of each defense
     * score sheet that has an issued verdict.
     *
     * @return array{project: Project, sections: Collection, defenses: Collection}
     */
    protected function panelCommentsFor(Team $team, ProjectService $projects): array
    {
        $project = $projects->forTeam($team);

        $sections = $project->documents()->with('versions')->get()
            ->sortBy(fn ($d) => $d->deliverable->value, SORT_NATURAL)
            ->map(fn ($d) => ['document' => $d, 'version' => $d->versions->first(), 'comments' => $d->versions->first()?->printableComments() ?? collect()])
            ->filter(fn ($sec) => $sec['version'] && $sec['comments']->isNotEmpty())
            ->values();

        $defenses = Defense::query()->where('team_id', $team->id)->whereHas('grades')
            ->with(['findings' => fn ($q) => $q->with('author:id,name')->orderBy('id')])
            ->orderBy('scheduled_at')->get();

        return compact('project', 'sections', 'defenses');
    }

    /**
     * The review comments as one downloaded PDF. Each section is one file's comments:
     * ['document' => Document, 'version' => DocumentVersion, 'comments' => Collection].
     */
    protected function commentsPdf(Team $team, Collection $sections, string $scope, string $fileLabel, ?Collection $defenses = null): Response
    {
        $project = $team->project;

        return Pdf::setOption(['enable_remote' => false, 'enable_php' => false, 'default_font' => 'DejaVu Sans'])
            ->loadView('pdf.review-comments', [
                'team' => $team,
                'project' => $project,
                'sections' => $sections,
                'scope' => $scope,
                'defenses' => $defenses ?? collect(),
            ])->setPaper('a4')
            ->download(Str::slug('comments '.$fileLabel.' '.$team->alias).'.pdf');
    }
}
