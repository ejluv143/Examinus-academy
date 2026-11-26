<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['team_id', 'term_id', 'code', 'title', 'category', 'scope', 'limitations', 'plan', 'status', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'category' => ProjectCategory::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(ProjectStaff::class);
    }

    /** The adviser the team chose, if any. */
    public function adviser(): ?User
    {
        return $this->staff()->where('type', 'adviser')->with('user')->first()?->user;
    }

    /** Every text field of the proposal is filled in. */
    public function isComplete(): bool
    {
        foreach (['title', 'scope', 'limitations', 'plan'] as $field) {
            if (blank($this->{$field})) {
                return false;
            }
        }

        return $this->category !== null;
    }
}
