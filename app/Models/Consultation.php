<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One meeting between an adviser and a team. Either the adviser logs it afterwards (a date and notes), or the team runs it live:
 * started_at and ended_at are stamped by the server when a member presses Start and End.
 */
class Consultation extends Model
{
    use HasUuids;

    /** The guidelines ask for at least this many a month. */
    public const PER_MONTH = 2;

    protected $fillable = ['project_id', 'adviser_id', 'held_on', 'started_at', 'ended_at', 'topic', 'started_by', 'notes', 'attendee_ids'];

    protected function casts(): array
    {
        return ['held_on' => 'date', 'started_at' => 'datetime', 'ended_at' => 'datetime', 'attendee_ids' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ConsultationAttendance::class);
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /** Started by the team and not ended yet. */
    public function isLive(): bool
    {
        return $this->started_at !== null && $this->ended_at === null;
    }

    /** Recorded by the team with a clock, as opposed to logged afterwards by the adviser. */
    public function isTimed(): bool
    {
        return $this->started_at !== null;
    }

    public function durationMinutes(): ?int
    {
        return $this->started_at && $this->ended_at ? (int) max(0, round($this->started_at->diffInSeconds($this->ended_at) / 60)) : null;
    }

    /** Only finished sessions and adviser-logged meetings count towards the monthly minimum. */
    public function scopeCounted($query)
    {
        return $query->where(fn ($q) => $q->whereNull('started_at')->orWhereNotNull('ended_at'));
    }

    /** "1 h 05 min", "12 min", "under a minute". */
    public static function formatMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '';
        }

        return match (true) {
            $minutes < 1 => 'under a minute',
            $minutes < 60 => $minutes.' min',
            default => intdiv($minutes, 60).' h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).' min',
        };
    }
}
