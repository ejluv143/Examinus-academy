<?php

namespace App\Http\Controllers;

use App\Enums\Deliverable;
use App\Exceptions\RuleViolation;
use App\Models\Comment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Team;
use App\Models\Term;
use App\Services\AiService;
use App\Services\ReviewService;
use App\Support\FacultyMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Document review for staff. A coordinator or admin sees the documents of every team; an adviser only their own.
 * The list shows each team's latest file per deliverable; the workspace shows a file next to its comment threads.
 */
class DocumentReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function index(Request $request)
    {
        $term = Term::viewing();
        $user = $request->user();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->with('project.documents.versions.uploader')->orderBy('alias')->get()
                ->filter(fn (Team $t) => $user->can('view', $t))->values()
            : collect();
        $teams = FacultyMode::filterTeams($user, $teams);

        $rows = $teams->flatMap(fn (Team $t) => ($t->project?->documents ?? collect())->filter(fn (Document $d) => $d->versions->isNotEmpty())
            ->map(fn (Document $d) => ['team' => $t, 'document' => $d, 'latest' => $d->versions->first()]))
            ->sortByDesc(fn ($r) => $r['latest']->id)->values();

        $versionIds = $rows->flatMap(fn ($r) => $r['document']->versions->pluck('id'));
        $open = Comment::query()->whereIn('document_version_id', $versionIds)->whereNull('parent_id')->where('status', 'open')
            ->join('document_versions', 'document_versions.id', '=', 'comments.document_version_id')
            ->selectRaw('document_versions.document_id as document_id, count(*) as n')->groupBy('document_versions.document_id')->pluck('n', 'document_id');

        return view('reviews.index', [
            'term' => $term,
            'rows' => $rows,
            'openComments' => $open,
            'deliverables' => collect(Deliverable::uploads()),
            'teamCount' => $teams->count(),
        ]);
    }

    public function show(Request $request, DocumentVersion $version)
    {
        $this->authorize('view', $version);

        $version->load(['document.project.team', 'document.versions.uploader', 'uploader']);
        $threads = $version->comments()->whereNull('parent_id')->with(['author', 'replies.author', 'resolver:id,name'])->orderByRaw('status = "resolved"')->orderBy('page')->orderBy('id')->get();

        // ?embed=1 is the workspace without the app's menus, shown inside the team page's document panel.
        return view($request->boolean('embed') ? 'reviews.embed' : 'reviews.show', [
            'version' => $version,
            'document' => $version->document,
            'team' => $version->document->project->team,
            'threads' => $threads,
            'openCount' => $threads->where('status', 'open')->count(),
            'page' => max(1, $request->integer('p', 1)),
        ]);
    }

    /** The comments on a version as a printable report. A panelist prints only their own; an adviser or coordinator prints everyone's. */
    public function print(Request $request, DocumentVersion $version)
    {
        $this->authorize('view', $version);

        $own = FacultyMode::isPanel($request->user());
        $version->load(['document.project.team']);

        $data = [
            'version' => $version,
            'document' => $version->document,
            'team' => $version->document->project->team,
            'comments' => $version->printableComments($own ? $request->user()->id : null),
            'own' => $own,
            'viewer' => $request->user(),
        ];

        if ($request->boolean('download')) {
            $section = ['document' => $version->document, 'version' => $version, 'comments' => $data['comments']];

            return $this->commentsPdf($data['team'], collect([$section]), $own ? 'Comments by '.$request->user()->name : 'All reviewers', $version->document->deliverable->value);
        }

        return view('reviews.print', $data);
    }

    /** The PDF itself, shown inside the workspace. Only PDFs, only after the policy check. */
    public function file(DocumentVersion $version): StreamedResponse
    {
        $this->authorize('view', $version);
        abort_unless($version->isPdf(), 404);

        if (! $version->fileExists()) {
            Log::warning('Document file missing from storage', ['version' => $version->id, 'path' => $version->path]);
            abort(404);
        }

        return Storage::disk('local')->response($version->path, $version->downloadName(), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.addslashes($version->downloadName()).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Draft revision comments with the teacher's own AI. Returns suggestions only; nothing is posted. */
    public function suggest(Request $request, DocumentVersion $version, AiService $ai)
    {
        $this->authorize('view', $version);

        try {
            return response()->json(['suggestions' => $ai->suggestComments($request->user(), $version)]);
        } catch (RuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** The prompt to paste into the teacher's own chat. */
    public function prompt(DocumentVersion $version, AiService $ai)
    {
        $this->authorize('view', $version);
        abort_unless($version->isPdf(), 404);

        try {
            return response()->json(['prompt' => $ai->chatPrompt($version)]);
        } catch (RuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Turn the answer the teacher pasted back from their chat into suggestions. Nothing is posted. */
    public function parseAnswer(Request $request, DocumentVersion $version, AiService $ai)
    {
        $this->authorize('view', $version);
        $data = $request->validate(['answer' => ['required', 'string', 'max:30000']]);

        try {
            return response()->json(['suggestions' => $ai->parse($data['answer'])]);
        } catch (RuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Route parameters for going back to the workspace; a form sent from inside the team page's frame stays in the frame. */
    private function stay(Request $request, array $params): array
    {
        return $request->boolean('embed') ? $params + ['embed' => 1] : $params;
    }

    public function comment(Request $request, DocumentVersion $version): RedirectResponse
    {
        $this->authorize('view', $version);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'page' => ['nullable', 'integer', 'min:1', 'max:9999'],
            // The selection the comment points at, sent by the reader as JSON: the quoted text and its boxes as fractions of the page.
            'anchor' => ['nullable', 'json'],
        ]);
        $anchor = isset($data['anchor']) ? $this->cleanAnchor(json_decode($data['anchor'], true)) : null;
        if (isset($data['anchor']) && $anchor === null) {
            return back()->withInput()->withErrors(['review' => 'That selection could not be used. Select the text again.']);
        }

        // A comment on a selection belongs to the page the selection is on, whatever the Page box says by then.
        $page = $anchor !== null ? $anchor['page'] : ($data['page'] ?? null);

        try {
            $this->reviews->comment($version, $request->user(), $data['body'], $page, $anchor);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['review' => $e->getMessage()]);
        }

        return redirect()->route('reviews.show', $this->stay($request, ['version' => $version, 'p' => $data['page'] ?? 1]))->with('status', 'Comment added.');
    }

    /** Keep only what the reader is allowed to send: the page, the quote (trimmed) and up to 40 boxes, each four numbers from 0 to 1. Anything else is rejected. */
    private function cleanAnchor(mixed $raw): ?array
    {
        if (! is_array($raw) || ! is_string($raw['quote'] ?? null) || ! is_array($raw['rects'] ?? null)) {
            return null;
        }

        $quote = trim(preg_replace('/\s+/u', ' ', $raw['quote']));
        $rects = [];
        foreach (array_slice($raw['rects'], 0, 40) as $r) {
            if (! is_array($r) || count($r) !== 4) {
                return null;
            }
            [$x, $y, $w, $h] = array_values($r);
            foreach ([$x, $y, $w, $h] as $n) {
                if (! is_int($n) && ! is_float($n)) {
                    return null;
                }
            }
            if ($x < 0 || $y < 0 || $w <= 0 || $h <= 0 || $x + $w > 1.001 || $y + $h > 1.001) {
                return null;
            }
            $rects[] = [round($x, 5), round($y, 5), round($w, 5), round($h, 5)];
        }

        $page = $raw['page'] ?? null;
        if (! is_int($page) || $page < 1 || $page > 9999) {
            return null;
        }

        return $quote === '' || $rects === [] ? null : ['page' => $page, 'quote' => mb_substr($quote, 0, 500), 'rects' => $rects];
    }

    public function reply(Request $request, Comment $comment): RedirectResponse
    {
        $this->authorize('view', $comment->version);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        try {
            $this->reviews->reply($comment, $request->user(), $data['body']);
        } catch (RuleViolation $e) {
            return back()->withErrors(['review' => $e->getMessage()]);
        }

        return redirect()->route('reviews.show', $this->stay($request, ['version' => $comment->version, 'p' => $comment->page ?? 1]))->with('status', 'Reply added.');
    }

    public function resolve(Request $request, Comment $comment): RedirectResponse
    {
        $this->authorize('view', $comment->version);

        try {
            $comment = $this->reviews->toggle($comment, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['review' => $e->getMessage()]);
        }

        return redirect()->route('reviews.show', $this->stay($request, ['version' => $comment->version, 'p' => $comment->page ?? 1]))
            ->with('status', $comment->isResolved() ? 'Thread resolved.' : 'Thread reopened.');
    }

    public function returnForRevision(Request $request, DocumentVersion $version): RedirectResponse
    {
        $this->authorize('view', $version);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);

        try {
            $this->reviews->returnForRevision($version, $request->user(), $data['note']);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['review' => $e->getMessage()]);
        }

        return redirect()->route('reviews.show', $this->stay($request, ['version' => $version]))->with('status', 'Returned to the team for revision.');
    }

    public function approve(Request $request, DocumentVersion $version): RedirectResponse
    {
        $this->authorize('view', $version);

        try {
            $this->reviews->approve($version, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['review' => $e->getMessage()]);
        }

        return redirect()->route('reviews.show', $this->stay($request, ['version' => $version]))->with('status', 'Approved.');
    }
}
