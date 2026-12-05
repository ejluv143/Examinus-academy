<?php

namespace App\Models;

use App\Enums\Deliverable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One deliverable of one project. Its files are kept as numbered versions. */
class Document extends Model
{
    use HasUuids;

    public const SUBMITTED = 'submitted';

    public const REVISION_REQUESTED = 'revision_requested';

    public const APPROVED = 'approved';

    protected $fillable = ['project_id', 'deliverable', 'status', 'review_note', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['deliverable' => Deliverable::class, 'reviewed_at' => 'datetime'];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::REVISION_REQUESTED => 'Revision requested',
            self::APPROVED => 'Approved',
            default => 'Submitted',
        };
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('number');
    }
}
