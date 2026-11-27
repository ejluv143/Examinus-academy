<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Defense;
use App\Models\Project;
use App\Models\Term;
use Illuminate\Http\Request;

/** Profile (who you are) and Settings (how the app behaves for you) are separate pages. */
class AccountController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user();
        $term = Term::current();
        $context = [];

        if ($term && $user->isStudent()) {
            $team = $user->currentTeam($term);
            $project = $team?->project;
            $context = [
                ['Team', $team ? 'Team '.$team->alias : 'Not on a team yet'],
                ['Project', $project?->title ?? 'No proposal yet'],
                ['Adviser', $project?->adviser()?->name ?? 'Not chosen yet'],
            ];
        } elseif ($term && $user->hasRole(UserRole::Faculty)) {
            $advised = Project::query()->where('term_id', $term->id)
                ->whereHas('staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'))->count();
            $seats = Defense::query()->whereHas('team', fn ($q) => $q->where('term_id', $term->id))
                ->whereHas('panel', fn ($q) => $q->where('user_id', $user->id))->count();
            $context = [
                ['Teams advised', (string) $advised],
                ['Panel seats', (string) $seats],
            ];
        }

        return view('profile', [
            'context' => $context,
            'termLabel' => $term?->label ?? config('academy.term_label'),
        ]);
    }

    public function settings(Request $request)
    {
        return view('settings');
    }
}
