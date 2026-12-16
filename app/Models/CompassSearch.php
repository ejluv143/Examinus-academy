<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One Research Compass search by a student, saved with its answer. Also counted against the daily limit. */
class CompassSearch extends Model
{
    protected $fillable = ['user_id', 'mode', 'query', 'total', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    /** Searched today (Manila time): such a row stays, emptied, because it counts toward the day's limit. */
    public function isToday(): bool
    {
        return $this->created_at->timezone(config('academy.timezone'))->isToday();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
