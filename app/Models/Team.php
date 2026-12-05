<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Team extends Model
{
    use HasUuids;
    use SoftDeletes;

    /** The guidelines allow at most five members. */
    public const MAX_MEMBERS = 5;

    /** A team needs three members before it can propose a project. */
    public const MIN_TO_PROPOSE = 3;

    protected $fillable = ['term_id', 'alias', 'join_code', 'created_by'];

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function diagrams(): HasMany
    {
        return $this->hasMany(Diagram::class)->orderBy('title');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Members who have not left. */
    public function activeMembers(): HasMany
    {
        return $this->members()->whereNull('left_at');
    }

    public function instruments(): HasMany
    {
        return $this->hasMany(Instrument::class);
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function isFull(): bool
    {
        return $this->activeMembers()->count() >= self::MAX_MEMBERS;
    }

    public function hasMember(User $user): bool
    {
        return $this->activeMembers()->where('user_id', $user->id)->exists();
    }

    public function memberFor(User $user): ?TeamMember
    {
        return $this->activeMembers()->where('user_id', $user->id)->first();
    }
}
