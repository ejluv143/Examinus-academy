<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A proposal hearing or final defense: when, where and before which panel. A team is attached to the slot later. */
class Defense extends Model
{
    use SoftDeletes;

    /** How long a defense is assumed to take, for spotting a panelist booked twice. */
    public const MINUTES = 90;

    public const KINDS = ['proposal' => 'Proposal hearing', 'final' => 'Final defense'];

    /** Prefix of the defense kinds made from a project rubric: system_database, system_api, system_architecture, system_application. */
    public const SYSTEM = 'system_';

    /** The system defense that scores every switched-on rubric on one sheet. */
    public const COMBINED = 'system_combined';

    protected $fillable = ['term_id', 'team_id', 'archived_team_id', 'kind', 'scheduled_at', 'venue', 'rubric'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'rubric' => 'array'];
    }

    protected static function booted(): void
    {
        // A defense made for a team takes that team's term unless one is given.
        static::creating(function (Defense $d) {
            if ($d->term_id === null && $d->team_id !== null) {
                $d->term_id = Team::query()->whereKey($d->team_id)->value('term_id');
            }
        });
    }

    public function scopeForTerm($query, Term|int $term)
    {
        return $query->where('defenses.term_id', $term instanceof Term ? $term->id : $term);
    }

    /** Only the defenses that already have a team. Grading, approvals and reports work on these. */
    public function scopeAssigned($query)
    {
        return $query->whereNotNull('defenses.team_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function panel(): HasMany
    {
        return $this->hasMany(PanelMember::class)->orderByRaw("field(role, 'chair', 'member')")->orderBy('id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationScore::class);
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(ApprovalSignature::class);
    }

    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class)->orderBy('id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /** The defense date has passed (the slot, MINUTES long, is over). Past defenses are listed apart from the active ones; nothing is deleted. */
    public function hasPassed(): bool
    {
        return $this->scheduled_at->copy()->addMinutes(self::MINUTES)->isPast();
    }

    /** The verdict was issued, so no score can change any more. */
    public function isIssued(): bool
    {
        return $this->grades()->exists();
    }

    public function kindLabel(): string
    {
        return self::allKinds()[$this->kind] ?? $this->kind;
    }

    /** A system defense, scored with one of the project rubrics instead of a capstone form. */
    public function isSystem(): bool
    {
        return str_starts_with($this->kind, self::SYSTEM);
    }

    /** Every kind a defense can have, switched on or not, so older defenses keep their label. */
    public static function allKinds(): array
    {
        // One sheet that holds every switched-on rubric (Database, API, System Architecture, UI and Application) in a single team score.
        $system = [self::COMBINED => 'System defense · All rubrics (combined)'];
        foreach (config('project_rubrics') as $key => $rubric) {
            $system[self::SYSTEM.$key] = 'System defense · '.$rubric['name'];
        }

        return self::KINDS + $system;
    }

    /** The kinds that can be scheduled now: the two capstone defenses and the project rubrics a super admin switched on. */
    public static function schedulableKinds(?Term $term = null): array
    {
        $on = array_map(fn ($key) => self::SYSTEM.$key, ProjectRubric::enabledKeys());
        if ($on !== []) {
            $on[] = self::COMBINED;
        }

        // A system defense term holds system defenses only. A capstone term takes the proposal and final, and also
        // the switched-on system defenses, so a team already registered there can be scheduled for one.
        return array_filter(self::allKinds(), fn ($label, $kind) => match ($term?->track) {
            'system' => in_array($kind, $on, true),
            default => isset(self::KINDS[$kind]) || in_array($kind, $on, true),
        }, ARRAY_FILTER_USE_BOTH);
    }

    /** A chair and at least two members are what the guidelines require; more can be invited, up to ten. */
    public function isPanelComplete(): bool
    {
        $panel = $this->relationLoaded('panel') ? $this->panel : $this->panel()->get();

        return $panel->where('role', 'chair')->count() === 1 && $panel->where('role', 'member')->count() >= 2;
    }
}
