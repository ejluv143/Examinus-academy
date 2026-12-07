<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Defense;
use App\Models\User;

class DefensePolicy
{
    /** Who may enter scores and findings: the panelists and the team's adviser. Coordinators and admins only read. */
    public function score(User $user, Defense $defense): bool
    {
        return $user->hasRole(UserRole::Faculty)
            && ($defense->panel()->where('user_id', $user->id)->exists() || (bool) $defense->team->project?->isAdvisedBy($user));
    }

    /** Who may open a defense's evaluation: coordinators and admins, its panelists and the team's adviser. */
    public function evaluate(User $user, Defense $defense): bool
    {
        if ($user->hasPermission(Permission::TeamsViewAll)) {
            return true;
        }

        if (! $user->hasRole(UserRole::Faculty)) {
            return false;
        }

        return $defense->panel()->where('user_id', $user->id)->exists() || (bool) $defense->team->project?->isAdvisedBy($user);
    }

    /** Who may download the blank evaluation form from the student area: the students on the defense's team. */
    public function downloadForm(User $user, Defense $defense): bool
    {
        return $user->hasRole(UserRole::Student)
            && $defense->team !== null
            && $defense->team->activeMembers()->where('user_id', $user->id)->exists();
    }
}
