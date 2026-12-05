<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentVersion extends Model
{
    use HasUuids;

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
}
