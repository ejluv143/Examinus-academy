<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['team_id', 'term_id', 'code', 'title', 'category', 'client', 'tech_framework', 'tech_database', 'tech_controllers', 'tech_sensors', 'scope', 'limitations', 'plan', 'review_note', 'revision_sections', 'status', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'category' => ProjectCategory::class,
            'revision_sections' => 'array',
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

    /** The parts of a proposal an adviser can ask the team to revise: key => label. */
    public const REVISION_SECTIONS = ['title' => 'Title', 'client' => 'Client', 'scope' => 'Scope', 'limitations' => 'Limitations', 'technology' => 'Technology'];

    /** The title, scope and limitations are filled in. */
    public function isComplete(): bool
    {
        foreach (['title', 'scope', 'limitations'] as $field) {
            if (blank($this->{$field})) {
                return false;
            }
        }

        return true;
    }

    /** The adviser approved the final manuscript, so the coordinator can put the team on the defense schedule. */
    public function readyForFinalDefense(): bool
    {
        return $this->documents()->whereIn('deliverable', ['D15', 'D16'])->where('status', Document::APPROVED)->exists();
    }
}
