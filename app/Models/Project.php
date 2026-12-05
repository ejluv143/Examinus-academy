<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasUuids;

    protected $fillable = ['team_id', 'term_id', 'code', 'title', 'category', 'scope', 'limitations', 'plan', 'review_note', 'status', 'submitted_at'];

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

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class)->orderByDesc('held_on')->orderByDesc('id');
    }

    /** Is this user the adviser of the project? */
    public function isAdvisedBy(User $user): bool
    {
        return $this->staff()->where('user_id', $user->id)->where('type', 'adviser')->exists();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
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
