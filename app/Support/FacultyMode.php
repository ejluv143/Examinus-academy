<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Defense;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A teacher is often both an adviser (of some teams) and a panelist (on other teams' defenses).
 * Adviser mode shows the teams they advise; panel mode shows the defenses they sit on and the teams behind them.
 * The choice is kept in the session. Only faculty have modes; coordinators and admins are not affected.
 */
class FacultyMode
{
    public const ADVISER = 'adviser';

    public const PANEL = 'panel';

    public const COORDINATOR = 'coordinator';

    public const MODES = [self::ADVISER, self::PANEL, self::COORDINATOR];

    /**
     * The views this person can work in. A teacher has adviser and panel; one given the panel role only has
     * panel; one who also holds the coordinator role gets the coordinator view too.
     *
     * @return list<string>
     */
    public static function available(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $modes = [];
        if ($user->canAdvise()) {
            $modes[] = self::ADVISER;
        }
        if ($user->hasRole(UserRole::Faculty)) {
            $modes[] = self::PANEL;
        }
        if ($user->hasRole(UserRole::Coordinator)) {
            $modes[] = self::COORDINATOR;
        }

        return $modes;
    }

    /** The mode in use. Starts as the main role's view, or as panel for a teacher who advises nobody but sits on a panel. */
    public static function current(?User $user): string
    {
        $available = self::available($user);
        if (! $user || $available === []) {
            return self::ADVISER;
        }

        $chosen = session('faculty_mode');
        if (in_array($chosen, $available, true)) {
            return $chosen;
        }

        if ($user->role === UserRole::Coordinator) {
            return self::COORDINATOR;
        }

        if (! in_array(self::ADVISER, $available, true)) {
            return $available[0];
        }

        $term = Term::current();

        return self::advisedTeamIds($user, $term)->isEmpty() && self::panelTeamIds($user, $term)->isNotEmpty() ? self::PANEL : self::ADVISER;
    }

    public static function isPanel(?User $user): bool
    {
        return $user?->hasRole(UserRole::Faculty) && self::current($user) === self::PANEL;
    }

    /** Working as a teacher who advises teams. */
    public static function isAdviser(?User $user): bool
    {
        return $user !== null && $user->canAdvise() && self::current($user) === self::ADVISER;
    }

    public static function set(string $mode): void
    {
        session(['faculty_mode' => in_array($mode, self::MODES, true) ? $mode : self::ADVISER]);
    }

    /** @return Collection<int, int> */
    public static function advisedTeamIds(User $user, ?Term $term): Collection
    {
        if (! $term) {
            return collect();
        }

        return Team::query()->where('term_id', $term->id)
            ->whereHas('project.staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'))->pluck('id');
    }

    /** @return Collection<int, int> teams whose defense the user sits on the panel of */
    public static function panelTeamIds(User $user, ?Term $term): Collection
    {
        return self::panelDefenses($user, $term)->pluck('team_id')->unique()->values();
    }

    /** The defenses of this term the user sits on the panel of. */
    public static function panelDefenses(User $user, ?Term $term)
    {
        return Defense::query()->assigned()->when($term, fn ($q) => $q->forTerm($term), fn ($q) => $q->whereRaw('1 = 0'))
            ->whereHas('panel', fn ($q) => $q->where('user_id', $user->id));
    }

    /** Keep only the teams that belong to the mode in use. Anyone who is not faculty, or who is working as coordinator, keeps all of them. */
    public static function filterTeams(User $user, Collection $teams): Collection
    {
        if (! $user->hasRole(UserRole::Faculty) || self::current($user) === self::COORDINATOR) {
            return $teams;
        }

        $term = Term::current();
        $ids = self::isPanel($user) ? self::panelTeamIds($user, $term) : self::advisedTeamIds($user, $term);

        return $teams->filter(fn (Team $t) => $ids->contains($t->id))->values();
    }

    /** Keep only the defenses that belong to the mode in use. */
    public static function filterDefenses(User $user, Collection $defenses): Collection
    {
        if (! $user->hasRole(UserRole::Faculty) || self::current($user) === self::COORDINATOR) {
            return $defenses;
        }

        $term = Term::current();
        $ids = self::isPanel($user) ? self::panelTeamIds($user, $term) : self::advisedTeamIds($user, $term);

        return $defenses->filter(fn (Defense $d) => $ids->contains($d->team_id))->values();
    }

    /** What each side of the switch shows, for the badges. @return array{adviser: int, panel: int} */
    public static function counts(User $user): array
    {
        $term = Term::current();

        return ['adviser' => self::advisedTeamIds($user, $term)->count(), 'panel' => self::panelDefenses($user, $term)->count()];
    }
}
