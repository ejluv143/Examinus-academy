<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A test or research form a team fills in here (source "app") or uploads as a finished file (source "upload"). */
class Instrument extends Model
{
    use HasUuids;

    public const TYPES = [
        'functional' => 'Functional Test Case Form',
        'usability' => 'Usability Test',
        'research' => 'Appendix E: Research Instruments',
    ];

    protected $fillable = ['team_id', 'type', 'title', 'source', 'status', 'data', 'file_path', 'original_name', 'size', 'created_by', 'updated_by', 'finalized_at'];

    protected function casts(): array
    {
        return ['data' => 'array', 'finalized_at' => 'datetime'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function review(): HasOne
    {
        return $this->hasOne(InstrumentReview::class);
    }

    /** Approved by the adviser: the team can no longer change it. */
    public function isLocked(): bool
    {
        return $this->review?->isApproved() === true;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function isUpload(): bool
    {
        return $this->source === 'upload';
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }
}
