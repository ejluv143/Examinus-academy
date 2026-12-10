<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Team rules from the SIC guidelines: at most 5 members, one role each,
 * and a student is in one team per term.
 */
class TeamService
{
    /** Why a team cannot move into a term, or null when it can. */
    public function moveRefusal(Team $team, Term $to): ?string
    {
        if ($team->term_id === $to->id) {
            return '"'.$team->alias.'" is already in '.$to->fullLabel().'.';
        }
        if (Team::withTrashed()->where('term_id', $to->id)->where('alias', $team->alias)->exists()) {
            return $to->fullLabel().' already has a team named "'.$team->alias.'".';
        }
        // A student is in one team per term: refuse when a member already has a team there.
        $busy = $team->activeMembers()->with('user')->get()->first(fn ($m) => $m->user->currentTeam($to));

        return $busy ? $busy->user->name.' is already in a team in '.$to->fullLabel().'.' : null;
    }

    /** Move a team, with its project and defenses, into another term (for example from the capstone term into the System Defense term). */
    public function moveToTerm(Team $team, Term $to, ?User $actor = null): void
    {
        if ($reason = $this->moveRefusal($team, $to)) {
            throw new RuleViolation($reason);
        }

        DB::transaction(function () use ($team, $to, $actor) {
            $from = $team->term_id;
            Team::query()->whereKey($team->id)->update(['term_id' => $to->id]);
            Project::query()->where('team_id', $team->id)->update(['term_id' => $to->id]);
            Defense::query()->where('team_id', $team->id)->update(['term_id' => $to->id]);
            Event::record('team.moved', $team, $actor, ['term_id' => $from], ['term_id' => $to->id]);
        });
    }

    public function create(User $user, Term $term, string $alias, TeamRole $role): Team
    {
        $alias = trim($alias);

        return DB::transaction(function () use ($user, $term, $alias, $role) {
            $this->assertNotInTeam($user, $term);

            if (Team::withTrashed()->where('term_id', $term->id)->where('alias', $alias)->exists()) {
                throw new RuleViolation('A team with that name already exists this term. Pick another name.');
            }

            $team = Team::create([
                'term_id' => $term->id,
                'alias' => $alias,
                'join_code' => $this->uniqueCode(),
                'created_by' => $user->id,
            ]);

            TeamMember::create([
                'team_id' => $team->id, 'user_id' => $user->id, 'role' => $role, 'joined_at' => now(),
            ]);

            Event::record('team.created', $team, $user, null, ['alias' => $alias, 'role' => $role->value]);

            return $team;
        });
    }

    public function join(User $user, Term $term, string $code, TeamRole $role): Team
    {
        return DB::transaction(function () use ($user, $term, $code, $role) {
            $this->assertNotInTeam($user, $term);

            $team = Team::query()
                ->where('term_id', $term->id)
                ->where('join_code', strtoupper(trim($code)))
                ->lockForUpdate()
                ->first();

            if (! $team) {
                throw new RuleViolation('That join code does not match a team this term.');
            }

            $this->assertCanTakeSeat($team, $role);

            $existing = TeamMember::query()->where('team_id', $team->id)->where('user_id', $user->id)->first();

            if ($existing) {
                $existing->update(['role' => $role, 'joined_at' => now(), 'left_at' => null]);
            } else {
                TeamMember::create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => $role, 'joined_at' => now()]);
            }

            Event::record('team.joined', $team, $user, null, ['role' => $role->value]);

            return $team;
        });
    }

    public function changeRole(User $user, Team $team, TeamRole $role): void
    {
        DB::transaction(function () use ($user, $team, $role) {
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $member = $team->memberFor($user) ?? throw new RuleViolation('You are not a member of this team.');

            if ($member->role === $role) {
                return;
            }

            $this->assertRoleFree($team, $role);

            $before = $member->role;
            $member->update(['role' => $role]);

            Event::record('team.role_changed', $team, $user, ['role' => $before->value], ['role' => $role->value]);
        });
    }

    public function leave(User $user, Team $team): void
    {
        DB::transaction(function () use ($user, $team) {
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $member = $team->memberFor($user) ?? throw new RuleViolation('You are not a member of this team.');

            $project = $team->project;
            if ($project && $project->status !== ProjectStatus::Draft) {
                throw new RuleViolation('The proposal was already submitted, so the team can no longer change. Ask your coordinator.');
            }

            $member->update(['left_at' => now()]);

            Event::record('team.left', $team, $user, ['role' => $member->role->value], null);

            if ($team->activeMembers()->count() === 0) {
                $team->delete();
                Event::record('team.disbanded', $team, $user);
            }
        });
    }

    private function assertNotInTeam(User $user, Term $term): void
    {
        if ($user->currentTeam($term)) {
            throw new RuleViolation('You are already in a team this term. Leave it first.');
        }
    }

    private function assertCanTakeSeat(Team $team, TeamRole $role): void
    {
        if ($team->activeMembers()->count() >= Team::MAX_MEMBERS) {
            throw new RuleViolation('This team already has '.Team::MAX_MEMBERS.' members, the most the guidelines allow.');
        }

        $this->assertRoleFree($team, $role);
    }

    private function assertRoleFree(Team $team, TeamRole $role): void
    {
        if ($team->activeMembers()->where('role', $role->value)->exists()) {
            throw new RuleViolation('The role "'.$role->label().'" is already taken in this team. Pick another role.');
        }
    }

    /** Eight characters without look-alikes (no 0/O or 1/I/L). */
    private function uniqueCode(): string
    {
        do {
            $code = '';
            $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Team::withTrashed()->where('join_code', $code)->exists());

        return $code;
    }
}
