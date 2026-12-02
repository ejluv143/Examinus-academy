<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One team member's 1 to 5 rating of a member of the same team, or of themselves, on one criterion ('' for an overall rating). */
class PeerEvaluation extends Model
{
    protected $fillable = ['evaluator_id', 'subject_id', 'criterion', 'score'];

    protected function casts(): array
    {
        return ['score' => 'integer'];
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'evaluator_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'subject_id');
    }
}
