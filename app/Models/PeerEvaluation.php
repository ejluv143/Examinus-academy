<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One team member's 1 to 5 rating of another member of the same team. */
class PeerEvaluation extends Model
{
    use HasUuids;

    protected $fillable = ['evaluator_id', 'subject_id', 'score'];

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
