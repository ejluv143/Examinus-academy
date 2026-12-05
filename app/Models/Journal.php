<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One member's progress journal entry (D19) for one week. */
class Journal extends Model
{
    use HasUuids;

    protected $fillable = ['team_member_id', 'week_of', 'body', 'hours', 'adviser_ack_at'];

    protected function casts(): array
    {
        return ['week_of' => 'date', 'hours' => 'float', 'adviser_ack_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'team_member_id');
    }

    /** The author edits an entry until the adviser acknowledges it. */
    public function isLocked(): bool
    {
        return $this->adviser_ack_at !== null;
    }
}
