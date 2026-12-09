<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One team member's optional note about a teammate, given with the peer evaluation. */
class PeerNote extends Model
{
    protected $fillable = ['evaluator_id', 'subject_id', 'note'];

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'evaluator_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'subject_id');
    }
}
