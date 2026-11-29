<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Services\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

// `role` is not fillable on purpose: it is set explicitly (registration makes students).
#[Fillable(['name', 'email', 'password', 'student_no'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'deactivated_at' => 'datetime',
            'role' => UserRole::class,
        ];
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, UserRole::staff(), true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** What this role may do, as set on the super admin's Permissions page. */
    public function hasPermission(Permission $permission): bool
    {
        return app(Permissions::class)->allows($this->role, $permission);
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function aiSetting(): HasOne
    {
        return $this->hasOne(UserAiSetting::class);
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** The team this student is in during the given term, if any. */
    public function currentTeam(Term $term): ?Team
    {
        return Team::query()
            ->where('term_id', $term->id)
            ->whereHas('members', fn ($q) => $q->where('user_id', $this->id)->whereNull('left_at'))
            ->first();
    }

    /**
     * Why this account cannot delete itself, or null when it can.
     * Grades, approvals, reviews and the audit log point at people, so an account with academic
     * records is kept; the coordinator handles those.
     */
    public function deletionBlocker(): ?string
    {
        if ($this->hasRole(UserRole::Coordinator, UserRole::Admin, UserRole::SuperAdmin)) {
            return 'Coordinator, admin and super admin accounts can only be removed by another administrator.';
        }

        $hasRecords = DB::table('team_members')->where('user_id', $this->id)->exists()
            || DB::table('teams')->where('created_by', $this->id)->exists()
            || DB::table('project_staff')->where('user_id', $this->id)->exists()
            || DB::table('panel_members')->where('user_id', $this->id)->exists()
            || DB::table('evaluation_scores')->where('scorer_id', $this->id)->exists()
            || DB::table('grades')->where('issued_by', $this->id)->exists()
            || DB::table('comments')->where('author_id', $this->id)->exists()
            || DB::table('consultations')->where('adviser_id', $this->id)->exists()
            || DB::table('events')->where('actor_id', $this->id)->exists();

        return $hasRecords
            ? 'This account is part of capstone records (a team, reviews, grades or the audit log), so it cannot be deleted here. Ask the coordinator if it must be removed.'
            : null;
    }
}
