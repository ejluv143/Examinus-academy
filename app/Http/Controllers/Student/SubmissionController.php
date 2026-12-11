<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\DocumentVersion;
use App\Models\Term;
use App\Services\ProjectService;
use App\Services\SubmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The submissions page and the private file download. The catalogue and uploads go through the
 * GraphQL API (see graphql/schema.graphql); a download is a plain GET because it returns a file.
 */
class SubmissionController extends Controller
{
    public function index(Request $request, ProjectService $projects)
    {
        $term = Term::viewing();
        $team = $term ? $request->user()->currentTeam($term) : null;

        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you submit deliverables.']);
        }

        $project = $projects->forTeam($team);
        $this->authorize('view', $project);

        return view('student.submissions', ['project' => $project, 'team' => $team, 'maxMb' => round(config('academy.upload_max_kb') / 1024)]);
    }

    public function download(DocumentVersion $version): StreamedResponse
    {
        $this->authorize('view', $version);

        abort_unless($version->fileExists(), 404);

        return Storage::disk('local')->download($version->path, $version->downloadName());
    }

    /** Everything the reviewers wrote on this file, as a printable report, or as a PDF download. */
    public function printComments(Request $request, DocumentVersion $version)
    {
        $this->authorize('view', $version);

        $version->load(['document.project.team']);
        $team = $version->document->project->team;

        if ($request->boolean('download')) {
            $section = ['document' => $version->document, 'version' => $version, 'comments' => $version->printableComments()];

            return $this->commentsPdf($team, collect([$section]), 'All reviewers', $version->document->deliverable->value);
        }

        return view('reviews.print', [
            'version' => $version,
            'document' => $version->document,
            'team' => $team,
            'comments' => $version->printableComments(),
            'own' => false,
            'viewer' => $request->user(),
        ]);
    }

    /** The reviewers' comments on every file the team has uploaded, as one PDF (each file's current version). */
    public function downloadAllComments(Request $request, ProjectService $projects)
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

        return $this->commentsPdf($team, $sections, 'All reviewers', 'all');
    }

    /** The uploader removes one version; the other versions stay. */
    public function destroy(Request $request, DocumentVersion $version, SubmissionService $submissions)
    {
        $this->authorize('delete', $version);

        $submissions->deleteVersion($version, $request->user());

        return response()->json(['deleted' => $version->number]);
    }
}
