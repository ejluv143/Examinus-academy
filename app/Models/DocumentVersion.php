<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DocumentVersion extends Model
{
    protected $fillable = ['document_id', 'number', 'path', 'original_name', 'mime', 'size', 'sha256', 'uploaded_by', 'note', 'source'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** The name a file is saved under on download: SIT-year-project title-document, e.g. SIT-2026-Synapse-Core-Chapter-4.pdf */
    public function downloadName(): string
    {
        $document = $this->document;
        $project = Str::slug((string) ($document->project->title ?? 'Project'), '-');
        $doc = Str::slug(preg_replace('/\s*\(.*$/', '', $document->deliverable->title()), '-');

        return implode('-', array_filter(['SIT', $this->created_at?->format('Y'), $project !== '' ? $project : 'Project', $doc])).'.'.strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    /** Only PDFs can be read in the browser; other files are downloaded. */
    public function isPdf(): bool
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION)) === 'pdf';
    }

    /** Written in the app (the PDF was generated from `source`) rather than uploaded as a file. */
    public function isWritten(): bool
    {
        return $this->source !== null;
    }

    public function humanSize(): string
    {
        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1).' MB'
            : number_format(max(1, $this->size / 1024), 0).' KB';
    }

    /**
     * Is the file in storage? A storage service that cannot be reached or refuses the request counts as "no", with the
     * real reason logged, so one bad setting shows a message on the page and not a server error.
     */
    public function fileExists(): bool
    {
        try {
            return Storage::disk('local')->exists($this->path);
        } catch (Throwable $e) {
            Log::error('Could not check the document file in storage', ['version' => $this->id, 'path' => $this->path, 'reason' => Str::limit(preg_replace('/\s+/', ' ', ($e->getPrevious() ?? $e)->getMessage()), 900), 'chain' => collect([$e, $e->getPrevious(), $e->getPrevious()?->getPrevious()])->filter()->map(fn (Throwable $t) => class_basename($t).': '.Str::limit(preg_replace('/\s+/', ' ', $t->getMessage()), 300))->all()]);

            return false;
        }
    }

    /**
     * The comments for the printed report: the first comment of each thread, grouped by whoever wrote it, then in page order.
     * Pass an author to get only their own comments (a panelist prints their own; students and advisers print everyone's).
     */
    public function printableComments(?int $onlyAuthorId = null): Collection
    {
        return $this->comments()->whereNull('parent_id')
            ->when($onlyAuthorId, fn ($q) => $q->where('author_id', $onlyAuthorId))
            ->with('author:id,name')->orderByRaw('page is null')->orderBy('page')->orderBy('id')->get()
            ->sortBy(fn ($c) => mb_strtolower($c->author->name ?? ''))->values();
    }
}
