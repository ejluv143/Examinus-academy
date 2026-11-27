<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One logged meeting between an adviser and a team. */
class Consultation extends Model
{
    /** The guidelines ask for at least this many a month. */
    public const PER_MONTH = 2;

    protected $fillable = ['project_id', 'adviser_id', 'held_on', 'notes', 'attendee_ids'];

    protected function casts(): array
    {
        return ['held_on' => 'date', 'attendee_ids' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_id');
    }
}
