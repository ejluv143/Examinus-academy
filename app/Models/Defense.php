<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A team's proposal hearing or final defense. */
class Defense extends Model
{
    /** How long a defense is assumed to take, for spotting a panelist booked twice. */
    public const MINUTES = 90;

    public const KINDS = ['proposal' => 'Proposal hearing', 'final' => 'Final defense'];

    protected $fillable = ['team_id', 'kind', 'scheduled_at', 'venue', 'rubric'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'rubric' => 'array'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function panel(): HasMany
    {
        return $this->hasMany(PanelMember::class)->orderByRaw("field(role, 'chair', 'member', 'expert')")->orderBy('id');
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

    /** The verdict was issued, so no score can change any more. */
    public function isIssued(): bool
    {
        return $this->grades()->exists();
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    /** A chair and at least two members are what the guidelines require; more can be invited, up to ten. */
    public function isPanelComplete(): bool
    {
        $panel = $this->relationLoaded('panel') ? $this->panel : $this->panel()->get();

        return $panel->where('role', 'chair')->count() === 1 && $panel->where('role', 'member')->count() >= 2;
    }
}
