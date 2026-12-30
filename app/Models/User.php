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
            'reference_watch_checked_at' => 'datetime',
            'reference_watch_email' => 'boolean',
            'role' => UserRole::class,
            'extra_roles' => 'array',
        ];
    }

    /** With email confirmation switched off (config/academy.php) every account counts as confirmed. */
    public function hasVerifiedEmail(): bool
    {
        return ! config('academy.require_email_verification') || $this->email_verified_at !== null;
    }

    /** The extra roles a super admin can give on top of the main one. "panel" lets a person sit on defense panels. */
    public const EXTRA_ROLES = ['coordinator' => 'Coordinator', 'faculty' => 'Faculty (adviser)', 'panel' => 'Panel'];

    /** @return list<string> the extra roles on this account, only the known ones */
    public function extraRoles(): array
    {
        return array_values(array_intersect(array_keys(self::EXTRA_ROLES), (array) $this->extra_roles));
    }

    /**
     * Every role this account holds: the main one and the extras. A panel-only extra counts as faculty for what
     * faculty may open and do, but it does not make the person an adviser (see canAdvise).
     *
     * @return list<UserRole>
     */
    public function heldRoles(): array
    {
        $held = [$this->role];
        foreach ($this->extraRoles() as $extra) {
            $role = $extra === 'coordinator' ? UserRole::Coordinator : UserRole::Faculty;
            if (! in_array($role, $held, true)) {
                $held[] = $role;
            }
        }

        return $held;
    }

    /** Can this person be a team's adviser? The main role or an extra must be faculty, not just panel. */
    public function canAdvise(): bool
    {
        return $this->role === UserRole::Faculty || in_array('faculty', $this->extraRoles(), true);
    }

    /** Faculty people who can advise teams. */
    public function scopeAdvisers($query)
    {
        return $query->where(fn ($q) => $q->where('role', UserRole::Faculty->value)->orWhereJsonContains('extra_roles', 'faculty'));
    }

    /** People who can sit on a defense panel: faculty, or anyone given the panel role. */
    public function scopePanelists($query)
    {
        return $query->where(fn ($q) => $q->where('role', UserRole::Faculty->value)->orWhereJsonContains('extra_roles', 'faculty')->orWhereJsonContains('extra_roles', 'panel'));
    }

    /** Two letters for a seat or a badge: "Dr. Sofia Al-Hassan" is SA. Titles that end in a dot are skipped. */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim(preg_replace('/^(\p{L}+\.\s*)+/u', '', $this->name)) ?: $this->name);

        return mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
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
        foreach ($roles as $role) {
            if (in_array($role, $this->heldRoles(), true)) {
                return true;
            }
        }

        return false;
    }

    /** What this role may do, as set on the super admin's Permissions page. */
    public function hasPermission(Permission $permission): bool
    {
        foreach ($this->heldRoles() as $role) {
            if (app(Permissions::class)->allows($role, $permission)) {
                return true;
            }
        }

        return false;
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
