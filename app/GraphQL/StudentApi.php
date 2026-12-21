<?php

namespace App\GraphQL;

use App\Enums\Deliverable;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Exceptions\RuleViolation;
use App\Models\Comment;
use App\Models\Diagram;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Journal;
use App\Models\Project;
use App\Models\StudentDocument;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\DiagramService;
use App\Services\JournalService;
use App\Services\ProjectService;
use App\Services\ReviewService;
use App\Services\SubmissionService;
use App\Services\TeamService;
use App\Support\Markdown;
use GraphQL\Error\Error;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Resolvers for the student screens. Thin: the rules live in the services and policies. */
class StudentApi
{
    public function __construct(
        private TeamService $teams,
        private ProjectService $projects,
        private SubmissionService $submissions,
        private JournalService $journals,
        private DiagramService $diagrams,
        private ReviewService $reviews,
    ) {}

    public function me($root, array $args): array
    {
        $u = $this->user();

        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role->value];
    }

    public function team($root, array $args): ?array
    {
        $team = $this->myTeam($this->student());

        return $team ? $this->presentTeam($team, $this->student()) : null;
    }

    public function teamRoles(): array
    {
        return array_map(fn (TeamRole $r) => ['value' => $r->value, 'label' => $r->label(), 'summary' => $r->summary()], TeamRole::cases());
    }

    public function projectCategories(): array
    {
        return array_map(fn (ProjectCategory $c) => ['value' => $c->value, 'label' => $c->label(), 'summary' => null], ProjectCategory::cases());
    }

    public function faculty(): array
    {
        $this->student();

        return User::query()->advisers()->orderBy('name')->get()->map(fn (User $u) => $this->person($u))->all();
    }

    public function createTeam($root, array $args): array
    {
        $user = $this->student();
        $team = $this->run(fn () => $this->teams->create($user, $this->term(), $args['alias'], TeamRole::from($args['role'])));

        return $this->presentTeam($team, $user);
    }

    public function joinTeam($root, array $args): array
    {
        $user = $this->student();
        $team = $this->run(fn () => $this->teams->join($user, $this->term(), $args['code'], TeamRole::from($args['role'])));

        return $this->presentTeam($team, $user);
    }

    public function changeTeamRole($root, array $args): array
    {
        $user = $this->student();
        $team = $this->myTeam($user) ?? throw new Error('You are not in a team.');
        $this->run(fn () => $this->teams->changeRole($user, $team, TeamRole::from($args['role'])));

        return $this->presentTeam($team->fresh(), $user);
    }

    public function leaveTeam(): bool
    {
        $user = $this->student();
        $team = $this->myTeam($user) ?? throw new Error('You are not in a team.');
        $this->run(fn () => $this->teams->leave($user, $team));

        return true;
    }

    public function project(): ?array
    {
        $user = $this->student();
        $team = $this->myTeam($user);

        return $team ? $this->presentProject($this->projects->forTeam($team), $user) : null;
    }

    public function saveProposal($root, array $args): array
    {
        $user = $this->student();
        $project = $this->myProject($user);
        $this->authorizeOrFail('update', $project);

        $input = $args['input'];
        // The coordinator assigns advisers; a student save keeps whoever is assigned.
        $adviser = $project->adviser();
        $this->run(fn () => $this->projects->saveDraft($project, array_intersect_key($input, array_flip(['title', 'category', 'client', 'framework', 'database', 'controllers', 'sensors', 'scope', 'limitations', 'plan'])), $adviser, $user));

        return $this->presentProject($project->fresh(), $user);
    }

    public function submitProposal(): array
    {
        $user = $this->student();
        $project = $this->myProject($user);
        $this->authorizeOrFail('submit', $project);
        $this->run(fn () => $this->projects->submit($project, $user));

        return $this->presentProject($project->fresh(), $user);
    }

    public function deliverables(): array
    {
        $user = $this->student();
        $team = $this->myTeam($user);
        $documents = $team
            ? $this->projects->forTeam($team)->documents()->with('versions.uploader')->get()->keyBy(fn ($d) => $d->deliverable->value)
            : collect();

        $project = $team ? $this->projects->forTeam($team) : null;

        return array_map(fn (Deliverable $d) => [
            'locked' => $project && $this->submissions->lockedReason($project, $d) !== null, 'lockedReason' => $project ? $this->submissions->lockedReason($project, $d) : null,
            'code' => $d->value, 'title' => $d->title(), 'stage' => $d->stage(), 'kind' => $d->kind(), 'format' => $d->format(),
            'extensions' => $d->isUpload() ? $d->extensions() : [], 'isUpload' => $d->isUpload(),
            'status' => $documents->get($d->value)?->status, 'statusLabel' => $documents->get($d->value)?->statusLabel(), 'reviewNote' => $documents->get($d->value)?->review_note,
            'versions' => ($documents->get($d->value)?->versions ?? collect())->map(fn (DocumentVersion $v) => $this->presentVersion($v))->all(),
        ], Deliverable::catalogue($project?->term?->track === 'system'));
    }

    public function uploadDeliverable($root, array $args): array
    {
        $user = $this->student();
        $project = $this->myProject($user);
        $this->authorizeOrFail('upload', $project);

        $deliverable = Deliverable::tryFrom($args['code']) ?? throw new Error('Unknown deliverable.');
        $system = $project->term?->track === 'system';
        if ($system !== ($deliverable === Deliverable::D24)) {
            throw new Error($system ? 'A system defense project hands in the System Defense Document only.' : 'The System Defense Document is only for system defense projects.');
        }
        /** @var UploadedFile $file */
        $file = $args['file'];
        if ($file->getSize() > config('academy.upload_max_kb') * 1024) {
            throw new Error('The file is larger than '.rtrim(rtrim(number_format(config('academy.upload_max_kb') / 1024, 1), '0'), '.').' MB.');
        }

        return $this->presentVersion($this->run(fn () => $this->submissions->upload($project, $deliverable, $file, $user, $args['note'] ?? null)));
    }

    public function myDocuments(): array
    {
        $user = $this->student();

        return StudentDocument::query()->where('user_id', $user->id)->orderByDesc('updated_at')->orderByDesc('id')->get()
            ->map(fn (StudentDocument $d) => $this->presentDocument($d, false))->all();
    }

    public function myDocument($root, array $args): ?array
    {
        $document = StudentDocument::query()->where('user_id', $this->student()->id)->find($args['id']);

        return $document ? $this->presentDocument($document, true) : null;
    }

    public function saveMyDocument($root, array $args): array
    {
        $user = $this->student();
        $content = str_replace(["\r\n", "\r"], "\n", (string) ($args['content'] ?? ''));
        if (mb_strlen($content) > SubmissionService::MAX_WRITTEN_CHARS) {
            throw new Error('The document is too long to keep here.');
        }
        $title = trim((string) ($args['title'] ?? '')) ?: 'Untitled document';

        if (! empty($args['id'])) {
            $document = StudentDocument::query()->where('user_id', $user->id)->find($args['id']) ?? throw new Error('That document was not found.');
            $this->assertUnlocked($document);
            // A word document's text lives in its .docx; only the title can change here.
            $document->update($document->isWord() ? ['title' => $title] : ['title' => $title, 'content' => $content]);
        } else {
            $kind = ($args['kind'] ?? 'text') === 'word' ? 'word' : 'text';
            $document = StudentDocument::create(['user_id' => $user->id, 'title' => $title, 'kind' => $kind, 'content' => $kind === 'word' ? '' : $content]);
        }

        return $this->presentDocument($document->fresh(), true);
    }

    public function deleteMyDocument($root, array $args): bool
    {
        $document = StudentDocument::query()->where('user_id', $this->student()->id)->find($args['id']);
        if (! $document) {
            return false;
        }
        $this->assertUnlocked($document);
        if ($document->docx_path) {
            Storage::disk('local')->delete($document->docx_path);
        }

        return (bool) $document->delete();
    }

    public function submitMyDocument($root, array $args): array
    {
        $user = $this->student();
        $document = StudentDocument::query()->where('user_id', $user->id)->find($args['id']) ?? throw new Error('That document was not found.');
        if ($document->isWord()) {
            throw new Error('Export this document as a PDF from the editor, then send that PDF in.');
        }
        $project = $this->myProject($user);
        $this->authorizeOrFail('upload', $project);
        $deliverable = Deliverable::tryFrom($args['code']) ?? throw new Error('Unknown deliverable.');

        $this->assertUnlocked($document);
        $version = $this->run(fn () => $this->submissions->write($project, $deliverable, $document->content, $user, $args['note'] ?? null));
        $document->update(['submitted_code' => $deliverable->value, 'submitted_version' => $version->number, 'submitted_at' => now(), 'returned_note' => null]);

        return $this->presentVersion($version);
    }

    /** A Word document is sent in as an exported PDF (an upload); this locks it to the version the server now holds, never to a number from the browser. */
    public function lockMyDocument($root, array $args): array
    {
        $user = $this->student();
        $document = StudentDocument::query()->where('user_id', $user->id)->find($args['id']) ?? throw new Error('That document was not found.');
        $this->assertUnlocked($document);
        $project = $this->myProject($user);
        $deliverable = Deliverable::tryFrom($args['code']) ?? throw new Error('Unknown deliverable.');
        $latest = Document::query()->where(['project_id' => $project->id, 'deliverable' => $deliverable->value])->first()?->versions()->first()
            ?? throw new Error('Send the file in first.');
        if ($latest->uploaded_by !== $user->id || $latest->created_at->lt(now()->subMinutes(10))) {
            throw new Error('Send the file in first, then lock the document.');
        }
        $document->update(['submitted_code' => $deliverable->value, 'submitted_version' => $latest->number, 'submitted_at' => now(), 'returned_note' => null]);

        return $this->presentDocument($document->fresh(), false);
    }

    /** An editable copy of a document, to revise it and send the next version in. The original stays as it was sent. */
    public function reviseMyDocument($root, array $args): array
    {
        $user = $this->student();
        $document = StudentDocument::query()->where('user_id', $user->id)->find($args['id']) ?? throw new Error('That document was not found.');
        $copy = StudentDocument::create(['user_id' => $user->id, 'title' => Str::limit($document->title.' (revision)', 200, ''), 'kind' => $document->kind, 'content' => $document->content]);
        if ($document->docx_path && Storage::disk('local')->exists($document->docx_path)) {
            $path = 'documents/'.$user->id.'/'.Str::uuid().'.docx';
            Storage::disk('local')->copy($document->docx_path, $path);
            $copy->update(['docx_path' => $path]);
        }

        return $this->presentDocument($copy->fresh(), false);
    }

    private function assertUnlocked(StudentDocument $document): void
    {
        if ($document->isLocked()) {
            throw new Error('This document was sent in as '.$document->submitted_code.' version '.$document->submitted_version.' and is locked. Make a copy to revise it.');
        }
    }

    public function journal(): array
    {
        $member = $this->member($this->student());

        return [
            'entries' => $member
                ? Journal::query()->where('team_member_id', $member->id)->orderByDesc('week_of')->get()->map(fn (Journal $j) => $this->presentEntry($j))->all()
                : [],
            'weeks' => array_map(fn ($w) => $w->toDateString(), $this->journals->selectableWeeks()),
        ];
    }

    public function saveJournal($root, array $args): array
    {
        $user = $this->student();
        $member = $this->member($user) ?? throw new Error('Create or join a team before you keep a journal.');

        return $this->presentEntry($this->run(fn () => $this->journals->save($member, $args['weekOf'], $args['body'], (float) $args['hours'], $user)));
    }

    public function diagrams(): array
    {
        $team = $this->myTeam($this->student());

        return $team ? $team->diagrams()->with('editor')->get()->map(fn (Diagram $d) => $this->presentDiagram($d))->all() : [];
    }

    public function saveDiagram($root, array $args): array
    {
        $user = $this->student();
        $team = $this->myTeam($user) ?? throw new Error('Create or join a team first.');

        return $this->presentDiagram($this->run(fn () => $this->diagrams->save($team, $user, isset($args['id']) ? (int) $args['id'] : null, $args['title'], $args['source'] ?? null, $this->graphArg($args['graph'] ?? null))));
    }

    private function graphArg(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }
        $graph = json_decode($json, true);

        return is_array($graph) ? $graph : throw new Error('The drawing could not be read.');
    }

    public function deleteDiagram($root, array $args): bool
    {
        $user = $this->student();
        $team = $this->myTeam($user) ?? throw new Error('Create or join a team first.');
        $this->run(fn () => $this->diagrams->delete($team, $user, (int) $args['id']));

        return true;
    }

    // ---- helpers --------------------------------------------------------------------------------

    private function user(): User
    {
        $user = auth()->user() ?? throw new Error('Sign in first.');

        return $user->hasVerifiedEmail() ? $user : throw new Error('Verify your email first.');
    }

    private function student(): User
    {
        $user = $this->user();

        return $user->isStudent() ? $user : throw new Error('This is for students.');
    }

    private function term(): Term
    {
        // The term the student picked in the top bar (the current capstone or the current system defense term).
        return Term::viewing() ?? throw new Error('No term is open yet. Ask your coordinator.');
    }

    private function myTeam(User $user): ?Team
    {
        $term = Term::viewing();

        return $term ? $user->currentTeam($term) : null;
    }

    private function member(User $user)
    {
        return $this->myTeam($user)?->memberFor($user);
    }

    private function myProject(User $user): Project
    {
        return $this->projects->forTeam($this->myTeam($user) ?? throw new Error('Create or join a team first.'));
    }

    private function authorizeOrFail(string $ability, Project $project): void
    {
        if (! Gate::forUser($this->user())->allows($ability, $project)) {
            throw new Error('You are not allowed to do that.');
        }
    }

    /** Rule violations carry a message safe for the client; anything else stays an internal error. */
    private function run(callable $action): mixed
    {
        try {
            return $action();
        } catch (RuleViolation $e) {
            throw new Error($e->getMessage(), previous: $e);
        } catch (QueryException $e) {
            // Without this the page only says "Internal server error". Keep the real cause in the log.
            report($e);

            throw new Error(
                (string) $e->getCode() === '22001'
                    ? 'One of the fields is too long to save. Shorten the longest one and save again.'
                    : 'We could not save your changes. Please try again in a moment. If it keeps happening, tell your adviser or coordinator.',
            );
        }
    }

    private function person(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'role' => $u->role->label()];
    }

    private function presentTeam(Team $team, User $user): array
    {
        $team->load('activeMembers.user');
        $members = $team->activeMembers->map(fn ($m) => [
            'id' => $m->id, 'user' => $this->person($m->user), 'role' => $m->role->value, 'roleLabel' => $m->role->label(), 'roleSummary' => $m->role->summary(),
        ])->values();

        return [
            'id' => $team->id, 'alias' => $team->alias, 'joinCode' => $team->join_code, 'members' => $members->all(),
            'memberCount' => $members->count(), 'maxMembers' => Team::MAX_MEMBERS, 'minToPropose' => Team::MIN_TO_PROPOSE,
            'me' => $members->firstWhere('user.id', $user->id),
            'takenRoles' => $members->pluck('role')->all(),
        ];
    }

    private function presentProject(Project $project, User $user): array
    {
        $adviser = $project->adviser();
        $can = fn (string $ability) => Gate::forUser($user)->allows($ability, $project);

        return [
            'id' => $project->id, 'code' => $project->code, 'title' => $project->title, 'category' => $project->category?->value, 'client' => $project->client, 'framework' => $project->tech_framework, 'database' => $project->tech_database, 'controllers' => $project->tech_controllers, 'sensors' => $project->tech_sensors,
            'scope' => $project->scope, 'limitations' => $project->limitations, 'plan' => $project->plan,
            'reviewNote' => $project->review_note, 'revisionSections' => $project->status === ProjectStatus::RevisionRequested ? array_map(fn ($k) => Project::REVISION_SECTIONS[$k] ?? $k, $project->revision_sections ?? []) : [], 'status' => $project->status->value, 'statusLabel' => $project->status->label(),
            'adviser' => $adviser ? $this->person($adviser) : null, 'isComplete' => $project->isComplete(),
            'canEdit' => $can('update'), 'canSubmit' => $can('submit'), 'submittedAt' => $project->submitted_at,
        ];
    }

    private function presentDocument(StudentDocument $d, bool $withText): array
    {
        return [
            'id' => $d->id, 'title' => $d->title, 'kind' => $d->kind, 'content' => $withText ? $d->content : '',
            'wordCount' => str_word_count(strip_tags(preg_replace('/[#*_>`|\\-]+/', ' ', $d->content) ?? '')),
            'createdAt' => $d->created_at, 'updatedAt' => $d->updated_at,
            'returnedNote' => $d->isLocked() ? null : $d->returned_note, 'locked' => $d->isLocked(), 'submittedAs' => $d->isLocked() ? $d->submitted_code.' v'.$d->submitted_version : null, 'submittedAt' => $d->submitted_at,
            'pdfUrl' => $d->isWord() ? null : route('student.documents.download', [$d, 'pdf']), 'docxUrl' => route('student.documents.download', [$d, 'docx']),
        ];
    }

    private function presentVersion(DocumentVersion $v): array
    {
        $v->loadMissing('uploader', 'document');

        return [
            'id' => $v->id, 'number' => $v->number, 'originalName' => $v->original_name, 'size' => $v->size, 'humanSize' => $v->humanSize(),
            'note' => $v->note, 'isWritten' => $v->isWritten(), 'uploadedBy' => $v->uploader->name, 'canDelete' => $v->uploaded_by === auth()->id() && $v->document->status !== Document::APPROVED, 'createdAt' => $v->created_at,
            'downloadUrl' => route('student.submissions.download', $v),
            'comments' => $this->presentComments($v),
        ];
    }

    /** The reviewers' comment threads on a version, so the team can read them and answer. */
    private function presentComments(DocumentVersion $v): array
    {
        $v->loadMissing(['comments.author', 'comments.replies.author']);
        $me = $this->user();

        return $v->comments->whereNull('parent_id')->sortBy('id')->map(fn (Comment $c) => $this->presentComment($c, $me))->values()->all();
    }

    private function presentComment(Comment $c, User $me): array
    {
        $c->loadMissing(['author', 'replies.author']);

        return [
            'id' => $c->id, 'author' => $c->author->name, 'role' => $c->author->role->label(), 'mine' => $c->author_id === $me->id,
            'page' => $c->page, 'quote' => $c->anchor['quote'] ?? null, 'body' => $c->body, 'resolved' => $c->isResolved(), 'createdAt' => $c->created_at,
            'replies' => $c->replies->map(fn (Comment $r) => [
                'id' => $r->id, 'author' => $r->author->name, 'role' => $r->author->role->label(), 'mine' => $r->author_id === $me->id,
                'body' => $r->body, 'createdAt' => $r->created_at,
            ])->all(),
        ];
    }

    /** A team member answers a reviewer's comment. The adviser is told. */
    public function replyToComment($root, array $args): array
    {
        $user = $this->student();
        $comment = Comment::with('version.document.project.team')->find($args['commentId']) ?? throw new Error('That comment was not found.');
        $this->authorizeOrFail('view', $comment->version->document->project);

        $reply = $this->run(fn () => $this->reviews->reply($comment, $user, $args['body']));

        return $this->presentComment($comment->fresh(), $user);
    }

    private function presentDiagram(Diagram $d): array
    {
        $d->loadMissing('editor');

        return ['id' => $d->id, 'title' => $d->title, 'source' => $d->source, 'graph' => $d->graph ? json_encode($d->graph) : null, 'updatedBy' => $d->editor->name, 'updatedAt' => $d->updated_at->toIso8601String()];
    }

    private function presentEntry(Journal $j): array
    {
        return ['id' => $j->id, 'weekOf' => $j->week_of->toDateString(), 'body' => $j->body, 'bodyHtml' => (string) Markdown::html($j->body), 'hours' => $j->hours, 'locked' => $j->isLocked()];
    }
}
