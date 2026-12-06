<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A notice a coordinator posts for students, for faculty, or for everyone. It shows on their dashboards. */
class Announcement extends Model
{
    public const AUDIENCES = ['everyone' => 'Everyone', 'students' => 'Students', 'faculty' => 'Advisers, panelists and coordinators'];

    protected $fillable = ['title', 'body', 'audience', 'expires_on', 'created_by'];

    protected function casts(): array
    {
        return ['expires_on' => 'date'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Not past its last day. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', now()->toDateString()));
    }

    /** What this person should see: their own audience plus everyone. A super admin runs the system and sees none. */
    public function scopeFor(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('audience', ['everyone', $user->isStudent() ? 'students' : 'faculty']);
    }

    public function isLive(): bool
    {
        return $this->expires_on === null || $this->expires_on->gte(now()->startOfDay());
    }

    public function audienceLabel(): string
    {
        return self::AUDIENCES[$this->audience] ?? $this->audience;
    }

    /** Active accounts this announcement is meant for. */
    public function recipients()
    {
        return User::query()->whereNull('deactivated_at')
            ->when($this->audience === 'students', fn ($q) => $q->where('role', 'student'))
            ->when($this->audience === 'faculty', fn ($q) => $q->whereIn('role', ['faculty', 'coordinator', 'admin']))
            ->when($this->audience === 'everyone', fn ($q) => $q->where('role', '!=', 'super_admin'))
            ->get();
    }
}
