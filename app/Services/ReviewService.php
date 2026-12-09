<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Comment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Review comments on uploaded files: threads anchored to a page, with replies and open/resolved status. */
class ReviewService
{
    /** @param array{page: int, quote: string, rects: list<list<float>>}|null $anchor the selected text and where it sits on the page */
    public function comment(DocumentVersion $version, User $author, string $body, ?int $page = null, ?array $anchor = null): Comment
    {
        $body = trim($body);
        if ($body === '') {
            throw new RuleViolation('Write a comment first.');
        }

        if ($page !== null && ! $version->isPdf()) {
            throw new RuleViolation('Page numbers only apply to PDF files.');
        }

        if ($anchor !== null && ($page === null || ! $version->isPdf())) {
            throw new RuleViolation('A selection needs a PDF page.');
        }

        return DB::transaction(function () use ($version, $author, $body, $page, $anchor) {
            $comment = Comment::create(['document_version_id' => $version->id, 'author_id' => $author->id, 'page' => $page, 'anchor' => $anchor, 'body' => $body, 'status' => 'open']);
            Event::record('comment.added', $version->document, $author, null, ['deliverable' => $version->document->deliverable->value, 'version' => $version->number, 'page' => $page]);

            return $comment;
        });
    }

    public function reply(Comment $thread, User $author, string $body): Comment
    {
        $body = trim($body);
        if ($body === '') {
            throw new RuleViolation('Write a reply first.');
        }

        if ($thread->parent_id !== null) {
            throw new RuleViolation('Reply to the first comment of the thread.');
        }

        return DB::transaction(function () use ($thread, $author, $body) {
            $reply = Comment::create(['document_version_id' => $thread->document_version_id, 'author_id' => $author->id, 'parent_id' => $thread->id, 'page' => $thread->page, 'body' => $body, 'status' => 'open']);
            Event::record('comment.replied', $thread->version->document, $author, null, ['deliverable' => $thread->version->document->deliverable->value, 'version' => $thread->version->number]);

            return $reply;
        });
    }

    /** Resolve an open thread, or reopen a resolved one. */
    public function toggle(Comment $thread, User $actor): Comment
    {
        if ($thread->parent_id !== null) {
            throw new RuleViolation('Resolve the thread, not a reply.');
        }

        return DB::transaction(function () use ($thread, $actor) {
            $resolve = ! $thread->isResolved();
            $thread->update(['status' => $resolve ? 'resolved' : 'open', 'resolved_by' => $resolve ? $actor->id : null, 'resolved_at' => $resolve ? now() : null]);
            Event::record($resolve ? 'comment.resolved' : 'comment.reopened', $thread->version->document, $actor, null, ['deliverable' => $thread->version->document->deliverable->value, 'version' => $thread->version->number]);

            return $thread;
        });
    }

    /**
     * The team's adviser sends the latest version back with a note. The team's document that produced it is unlocked
     * so they can revise it. An approved deliverable is reopened the same way.
     */
    public function returnForRevision(DocumentVersion $version, User $adviser, string $note): Document
    {
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw new RuleViolation('Tell the team what to change (at least a few words).');
        }

        return $this->decide($version, $adviser, Document::REVISION_REQUESTED, $note);
    }

    public function approve(DocumentVersion $version, User $adviser): Document
    {
        return $this->decide($version, $adviser, Document::APPROVED, null);
    }

    private function decide(DocumentVersion $version, User $adviser, string $to, ?string $note): Document
    {
        return DB::transaction(function () use ($version, $adviser, $to, $note) {
            $document = Document::query()->lockForUpdate()->with('project')->findOrFail($version->document_id);

            if (! $document->project->isAdvisedBy($adviser)) {
                throw new RuleViolation('Only the team\'s adviser can decide on its deliverables.');
            }
            if ($document->versions()->max('number') !== $version->number) {
                throw new RuleViolation('Decide on the latest version, '.$document->versions()->max('number').'.');
            }
            if ($to === Document::APPROVED && $document->status === Document::APPROVED) {
                throw new RuleViolation('This deliverable is already approved.');
            }
            if ($to === Document::REVISION_REQUESTED && $document->status === Document::REVISION_REQUESTED) {
                throw new RuleViolation('This deliverable was already returned. The team has not sent a new version yet.');
            }

            $before = $document->status;
            $document->update(['status' => $to, 'review_note' => $note, 'reviewed_by' => $adviser->id, 'reviewed_at' => now()]);

            if ($to === Document::REVISION_REQUESTED) {
                // Give the document it came from back to the student who sent it in.
                StudentDocument::query()
                    ->where(['user_id' => $version->uploaded_by, 'submitted_code' => $document->deliverable->value, 'submitted_version' => $version->number])
                    ->update(['submitted_code' => null, 'submitted_version' => null, 'submitted_at' => null, 'returned_note' => $note]);
            }

            Event::record($to === Document::APPROVED ? 'document.approved' : 'document.revision_requested', $document, $adviser, ['status' => $before], [
                'deliverable' => $document->deliverable->value, 'version' => $version->number, 'status' => $to, 'note' => $note,
            ]);

            return $document;
        });
    }
}
