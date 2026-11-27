<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Comment;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Review comments on uploaded files: threads anchored to a page, with replies and open/resolved status. */
class ReviewService
{
    public function comment(DocumentVersion $version, User $author, string $body, ?int $page = null): Comment
    {
        $body = trim($body);
        if ($body === '') {
            throw new RuleViolation('Write a comment first.');
        }

        if ($page !== null && ! $version->isPdf()) {
            throw new RuleViolation('Page numbers only apply to PDF files.');
        }

        return DB::transaction(function () use ($version, $author, $body, $page) {
            $comment = Comment::create(['document_version_id' => $version->id, 'author_id' => $author->id, 'page' => $page, 'body' => $body, 'status' => 'open']);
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
}
