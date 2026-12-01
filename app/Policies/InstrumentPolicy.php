<?php

namespace App\Policies;

use App\Models\Instrument;
use App\Models\User;

/** A team's instruments are read by whoever may see its project, and changed only by the team's own members. */
class InstrumentPolicy
{
    public function view(User $user, Instrument $instrument): bool
    {
        $project = $instrument->team->project;

        return $project !== null && $user->can('view', $project);
    }

    /** The team changes its form, until the adviser approves it. */
    public function manage(User $user, Instrument $instrument): bool
    {
        $project = $instrument->team->project;

        return $project !== null && $user->can('upload', $project) && ! $instrument->isLocked();
    }

    /** Only the team's adviser tests and scores a form, and only once the team has shared it. */
    public function review(User $user, Instrument $instrument): bool
    {
        $project = $instrument->team->project;

        return $project !== null && $instrument->isFinal() && $user->can('review', $project);
    }
}
