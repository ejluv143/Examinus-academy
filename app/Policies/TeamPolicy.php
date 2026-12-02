<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Defense;
use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    /** Members see their team. Coordinators and admins see all. Faculty see the teams they advise or sit on the panel of. */
    public function view(User $user, Team $team): bool
    {
        if ($user->hasPermission(Permission::TeamsViewAll)) {
            return true;
        }

        if ($user->hasRole(UserRole::Faculty)) {
            return (bool) $team->project?->staff()->where('user_id', $user->id)->where('type', 'adviser')->exists()
                || Defense::query()->where('team_id', $team->id)->whereHas('panel', fn ($q) => $q->where('user_id', $user->id))->exists();
        }

        return $team->hasMember($user);
    }

    /** Only members change their own team. */
    public function update(User $user, Team $team): bool
    {
        return $user->isStudent() && $team->hasMember($user);
    }

    /** What the members gave each other in the peer evaluation: the team's adviser, coordinators and admins. Never a student, never a panelist. */
    public function viewPeerEvaluations(User $user, Team $team): bool
    {
        if ($user->hasPermission(Permission::TeamsViewAll)) {
            return true;
        }

        return $user->hasRole(UserRole::Faculty) && (bool) $team->project?->isAdvisedBy($user);
    }
}
