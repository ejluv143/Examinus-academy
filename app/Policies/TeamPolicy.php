<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    /** Members see their team. Coordinators and admins see all. Faculty see the teams they advise. */
    public function view(User $user, Team $team): bool
    {
        if ($user->hasRole(UserRole::Coordinator, UserRole::Admin)) {
            return true;
        }

        if ($user->hasRole(UserRole::Faculty)) {
            return (bool) $team->project?->staff()->where('user_id', $user->id)->where('type', 'adviser')->exists();
        }

        return $team->hasMember($user);
    }

    /** Only members change their own team. */
    public function update(User $user, Team $team): bool
    {
        return $user->isStudent() && $team->hasMember($user);
    }
}
