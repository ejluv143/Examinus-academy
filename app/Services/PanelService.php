<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PanelMember;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Defenses and their panels. The guidelines' rules live here: a chair and at least two members, up to ten
 * people in all, faculty only. The team's adviser may sit on its panel too.
 */
class PanelService
{
    /** The most people who can be invited to one panel. */
    public const MAX_PANEL = 10;

    /** The fewest members (besides the chair) a panel needs before it is complete. */
    public const MIN_MEMBERS = 2;

    /** Seats per role: one chair and up to nine members make the ten. */
    public const SEATS = ['chair' => 1, 'member' => 9];

    /**
     * Schedule a defense slot for a term (or straight for a team) and, if a panel is given, seat it in the same go (all or nothing).
     *
     * @param  list<int|string|null>  $memberIds
     */
    public function schedule(Team|Term $for, string $kind, CarbonInterface $at, string $venue, User $actor, int|string|null $chairId = null, array $memberIds = []): Defense
    {
        $team = $for instanceof Team ? $for : null;
        $term = $for instanceof Team ? $for->term_id : $for->id;

        if (! array_key_exists($kind, Defense::schedulableKinds($for instanceof Team ? $for->term : $for))) {
            throw new RuleViolation('Choose a defense that this term can hold.');
        }

        if ($team && Defense::query()->where('team_id', $team->id)->where('kind', $kind)->exists()) {
            throw new RuleViolation('This team already has a '.strtolower(Defense::allKinds()[$kind]).' scheduled.');
        }

        if ($this->venueClash($venue, $at)) {
            throw new RuleViolation($venue.' is already booked around that time. Pick another venue or time.');
        }

        return DB::transaction(function () use ($team, $term, $kind, $at, $venue, $actor, $chairId, $memberIds) {
            $defense = Defense::create(['term_id' => $term, 'team_id' => $team?->id, 'kind' => $kind, 'scheduled_at' => $at, 'venue' => trim($venue)]);
            Event::record('defense.scheduled', $defense, $actor, null, ['team' => $team?->alias, 'kind' => $kind, 'at' => $at->toDateTimeString()]);
            $this->savePanel($defense->load('team'), $chairId, $memberIds, $actor);

            return $defense;
        });
    }

    /** Attach a team to a defense slot that has none yet. */
    public function assignTeam(Defense $defense, Team $team, User $actor): Defense
    {
        return DB::transaction(function () use ($defense, $team, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);

            if ($defense->team_id !== null) {
                throw new RuleViolation('This defense already has a team.');
            }

            if ($team->term_id !== $defense->term_id) {
                throw new RuleViolation('That team belongs to another term.');
            }

            if (Defense::query()->where('team_id', $team->id)->where('kind', $defense->kind)->exists()) {
                throw new RuleViolation('This team already has a '.strtolower($defense->kindLabel()).' scheduled.');
            }

            $defense->update(['team_id' => $team->id]);
            Event::record('defense.team_assigned', $defense, $actor, null, ['team' => $team->alias, 'team_id' => $team->id]);

            return $defense;
        });
    }

    /** Moving a defense must not double-book anyone already on its panel. */
    public function reschedule(Defense $defense, CarbonInterface $at, string $venue, User $actor): Defense
    {
        return DB::transaction(function () use ($defense, $at, $venue, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);

            if ($this->venueClash($venue, $at, $defense)) {
                throw new RuleViolation($venue.' is already booked around that time. Pick another venue or time.');
            }

            foreach ($defense->panel()->with('user')->get() as $seat) {
                if ($this->clash($seat->user, $at, $defense)) {
                    throw new RuleViolation($seat->user->name.' already sits on another panel at that time.');
                }
            }

            $before = ['at' => $defense->scheduled_at->toDateTimeString(), 'venue' => $defense->venue];
            $defense->update(['scheduled_at' => $at, 'venue' => trim($venue)]);
            Event::record('defense.updated', $defense, $actor, $before, ['at' => $at->toDateTimeString(), 'venue' => $defense->venue]);

            return $defense;
        });
    }

    /** Archiving hides a defense but keeps its panel and scores. It frees the team's slot so the defense can be scheduled again. Refused once a verdict is out. */
    public function archive(Defense $defense, User $actor): void
    {
        DB::transaction(function () use ($defense, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);

            if ($defense->isIssued()) {
                throw new RuleViolation('A verdict was already issued for this defense, so it cannot be archived.');
            }

            Event::record('defense.archived', $defense, $actor, [
                'kind' => $defense->kind,
                'team_id' => $defense->team_id,
                'at' => $defense->scheduled_at->toDateTimeString(),
                'venue' => $defense->venue,
            ], null);
            $defense->update(['archived_team_id' => $defense->team_id, 'team_id' => null]);
            $defense->delete();
        });
    }

    public function assign(Defense $defense, User $user, string $role, User $actor): PanelMember
    {
        if (! array_key_exists($role, self::SEATS)) {
            throw new RuleViolation('Choose chair or member.');
        }

        return DB::transaction(function () use ($defense, $user, $role, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);

            if ($reason = $this->ineligibleReason($defense, $user)) {
                throw new RuleViolation($reason);
            }

            if ($defense->panel()->count() >= self::MAX_PANEL) {
                throw new RuleViolation('A panel can have at most '.self::MAX_PANEL.' people.');
            }

            if ($defense->panel()->where('role', $role)->count() >= self::SEATS[$role]) {
                throw new RuleViolation('That seat is already taken. Remove the current '.strtolower(PanelMember::ROLES[$role]).' first.');
            }

            $seat = PanelMember::create(['defense_id' => $defense->id, 'user_id' => $user->id, 'role' => $role]);
            Event::record('panel.assigned', $defense, $actor, null, ['user' => $user->name, 'user_id' => $user->id, 'role' => $role]);

            return $seat;
        });
    }

    /**
     * Save the whole panel in one go: the chair and the members, each a user id (blank seats are skipped). Whoever is
     * already seated in the same role stays untouched; the rest are removed or added. All or nothing.
     *
     * @param  list<int|string|null>  $memberIds
     */
    public function savePanel(Defense $defense, int|string|null $chairId, array $memberIds, User $actor): void
    {
        $desired = [];
        foreach ([[$chairId, 'chair'], ...array_map(fn ($id) => [$id, 'member'], $memberIds)] as [$id, $role]) {
            if ($id === null || $id === '') {
                continue;
            }
            if (isset($desired[(int) $id])) {
                throw new RuleViolation('Each person can take only one seat on the panel.');
            }
            $desired[(int) $id] = $role;
        }

        if (count($desired) > self::MAX_PANEL) {
            throw new RuleViolation('A panel can have at most '.self::MAX_PANEL.' people.');
        }

        DB::transaction(function () use ($defense, $desired, $actor) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);
            $current = $defense->panel()->with('user')->get();

            foreach ($current as $seat) {
                if (($desired[$seat->user_id] ?? null) !== $seat->role) {
                    $this->remove($seat, $actor);
                }
            }

            $kept = $current->filter(fn (PanelMember $s) => ($desired[$s->user_id] ?? null) === $s->role)->pluck('user_id')->all();
            foreach ($desired as $userId => $role) {
                if (in_array($userId, $kept, true)) {
                    continue;
                }

                $user = User::find($userId) ?? throw new RuleViolation('Choose faculty from the list.');
                if ($reason = $this->ineligibleReason($defense, $user)) {
                    throw new RuleViolation($user->name.': '.$reason);
                }

                PanelMember::create(['defense_id' => $defense->id, 'user_id' => $userId, 'role' => $role]);
                Event::record('panel.assigned', $defense, $actor, null, ['user' => $user->name, 'user_id' => $userId, 'role' => $role]);
            }
        });
    }

    public function remove(PanelMember $seat, User $actor): void
    {
        DB::transaction(function () use ($seat, $actor) {
            $defense = $seat->defense;
            $seat->delete();
            Event::record('panel.removed', $defense, $actor, ['user' => $seat->user->name, 'user_id' => $seat->user_id, 'role' => $seat->role], null);
        });
    }

    /** Why this person cannot join the panel, or null if they can. */
    public function ineligibleReason(Defense $defense, User $user): ?string
    {
        if (! $user->hasRole(UserRole::Faculty)) {
            return 'Only faculty can sit on a panel.';
        }

        if ($defense->panel()->where('user_id', $user->id)->exists()) {
            return 'Already on this panel.';
        }

        if ($this->clash($user, $defense->scheduled_at, $defense)) {
            return 'Already on another panel at that time.';
        }

        if ($this->load($user, $defense->term_id) >= config('academy.panel_max_load')) {
            return 'Already on the maximum of '.config('academy.panel_max_load').' panels this term.';
        }

        return null;
    }

    /**
     * Everyone who can sit on a panel, with their load this term (no date yet, so clashes are checked on save).
     *
     * @return Collection<int, array{user: User, load: int}>
     */
    public function roster(int $termId): Collection
    {
        return User::query()->panelists()->orderBy('name')->get()->map(fn (User $u) => ['user' => $u, 'load' => $this->load($u, $termId)]);
    }

    /** Panels a faculty member sits on in a term. */
    public function load(User $user, int $termId): int
    {
        return PanelMember::query()->where('user_id', $user->id)->whereHas('defense', fn ($q) => $q->forTerm($termId))->count();
    }

    /** Is another defense already held in this venue at an overlapping time? */
    public function venueClash(string $venue, CarbonInterface $at, ?Defense $ignore = null): bool
    {
        $window = Defense::MINUTES;

        return Defense::query()->whereRaw('lower(venue) = ?', [mb_strtolower(trim($venue))])->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))
            ->where('scheduled_at', '>', $at->copy()->subMinutes($window))->where('scheduled_at', '<', $at->copy()->addMinutes($window))->exists();
    }

    /** Is this person already on another defense that overlaps the given time? */
    public function clash(User $user, CarbonInterface $at, Defense $ignore): bool
    {
        $window = Defense::MINUTES;

        return PanelMember::query()->where('user_id', $user->id)->where('defense_id', '!=', $ignore->id)
            ->whereHas('defense', fn ($q) => $q->where('scheduled_at', '>', $at->copy()->subMinutes($window))->where('scheduled_at', '<', $at->copy()->addMinutes($window)))
            ->exists();
    }

    /**
     * Every faculty member with the reason they cannot join (null if they can) and their load this term.
     *
     * @return Collection<int, array{user: User, load: int, reason: ?string}>
     */
    public function candidates(Defense $defense): Collection
    {
        return User::query()->panelists()->orderBy('name')->get()
            ->map(fn (User $u) => ['user' => $u, 'load' => $this->load($u, $defense->term_id), 'reason' => $this->ineligibleReason($defense, $u)]);
    }
}
