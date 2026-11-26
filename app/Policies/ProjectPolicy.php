<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        if ($user->hasRole(UserRole::Coordinator, UserRole::Admin)) {
            return true;
        }

        if ($user->hasRole(UserRole::Faculty)) {
            return $project->staff()->where('user_id', $user->id)->where('type', 'adviser')->exists();
        }

        return $project->team->hasMember($user);
    }

    /** Any team member edits the draft while it is still editable. */
    public function update(User $user, Project $project): bool
    {
        return $user->isStudent() && $project->team->hasMember($user) && $project->status->isEditable();
    }

    /** Only the Project Manager submits. */
    public function submit(User $user, Project $project): bool
    {
        return $user->isStudent()
            && $project->status->isEditable()
            && $project->team->memberFor($user)?->role === TeamRole::ProjectManager;
    }
}
