<?php

use App\Enums\TeamRole;
use App\Exceptions\RuleViolation;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamService;

beforeEach(function () {
    $this->term = openTerm();
    $this->teams = app(TeamService::class);
});

test('a student creates a team and becomes its first member with a join code', function () {
    $student = User::factory()->create();

    $team = $this->teams->create($student, $this->term, 'Synapse Core', TeamRole::ProjectManager);

    expect($team->join_code)->toHaveLength(8)->toMatch('/^[A-HJ-KM-NP-Z2-9]{8}$/')
        ->and($team->activeMembers)->toHaveCount(1)
        ->and($team->memberFor($student)->role)->toBe(TeamRole::ProjectManager)
        ->and($team->term_id)->toBe($this->term->id);
});

test('a student joins with the code and takes a free role', function () {
    $team = teamWith($this->term, 1);
    $student = User::factory()->create();

    $this->teams->join($student, $this->term, strtolower($team->join_code), TeamRole::Developer);

    expect($team->activeMembers()->count())->toBe(2)
        ->and($team->memberFor($student)->role)->toBe(TeamRole::Developer);
});

test('a role can only be taken once per team', function () {
    $team = teamWith($this->term, 1);

    expect(fn () => $this->teams->join(User::factory()->create(), $this->term, $team->join_code, TeamRole::ProjectManager))
        ->toThrow(RuleViolation::class, 'already taken');
});

test('a team has at most five members', function () {
    $team = teamWith($this->term, 5);

    expect($team->activeMembers()->count())->toBe(5)
        ->and(fn () => $this->teams->join(User::factory()->create(), $this->term, $team->join_code, TeamRole::Developer))
        ->toThrow(RuleViolation::class);

    expect($team->fresh()->activeMembers()->count())->toBe(5);
});

test('a sixth student is refused even when a role looks free', function () {
    // Five roles exist, so a sixth student always meets "full" or "taken". Either way nobody is added.
    $team = teamWith($this->term, 5);
    $sixth = User::factory()->create();

    expect(fn () => $this->teams->join($sixth, $this->term, $team->join_code, TeamRole::Tester))->toThrow(RuleViolation::class);
    expect($team->hasMember($sixth))->toBeFalse();
});

test('a student can be in only one team per term', function () {
    $student = User::factory()->create();
    $this->teams->create($student, $this->term, 'First', TeamRole::ProjectManager);
    $other = teamWith($this->term, 1);

    expect(fn () => $this->teams->create($student, $this->term, 'Second', TeamRole::ProjectManager))->toThrow(RuleViolation::class, 'already in a team');
    expect(fn () => $this->teams->join($student, $this->term, $other->join_code, TeamRole::Developer))->toThrow(RuleViolation::class, 'already in a team');
});

test('a student can be in a team in a different term', function () {
    $student = User::factory()->create();
    $this->teams->create($student, $this->term, 'Old term', TeamRole::ProjectManager);

    $next = openTerm();

    expect($this->teams->create($student, $next, 'New term', TeamRole::ProjectManager))->toBeInstanceOf(Team::class);
});

test('a wrong join code is refused', function () {
    expect(fn () => $this->teams->join(User::factory()->create(), $this->term, 'ZZZZZZZZ', TeamRole::Developer))
        ->toThrow(RuleViolation::class, 'does not match');
});

test('a code from another term does not work', function () {
    $team = teamWith($this->term, 1);
    $next = openTerm();

    expect(fn () => $this->teams->join(User::factory()->create(), $next, $team->join_code, TeamRole::Developer))->toThrow(RuleViolation::class);
});

test('team names are unique within a term', function () {
    $this->teams->create(User::factory()->create(), $this->term, 'Nexus Labs', TeamRole::ProjectManager);

    expect(fn () => $this->teams->create(User::factory()->create(), $this->term, 'Nexus Labs', TeamRole::ProjectManager))
        ->toThrow(RuleViolation::class, 'already exists');
});

test('leaving frees the role and the seat', function () {
    $team = teamWith($this->term, 3);
    $leaver = $team->activeMembers()->where('role', TeamRole::Developer->value)->first()->user;

    $this->teams->leave($leaver, $team);

    expect($team->fresh()->activeMembers()->count())->toBe(2)
        ->and($team->hasMember($leaver))->toBeFalse();

    $newcomer = User::factory()->create();
    $this->teams->join($newcomer, $this->term, $team->join_code, TeamRole::Developer);
    expect($team->fresh()->activeMembers()->count())->toBe(3);
});

test('a student who left can rejoin', function () {
    $team = teamWith($this->term, 2);
    $student = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;

    $this->teams->leave($student, $team);
    $this->teams->join($student, $this->term, $team->join_code, TeamRole::Tester);

    expect($team->fresh()->memberFor($student)->role)->toBe(TeamRole::Tester)
        ->and($team->members()->where('user_id', $student->id)->count())->toBe(1);
});

test('a team with no members left is removed', function () {
    $student = User::factory()->create();
    $team = $this->teams->create($student, $this->term, 'Solo', TeamRole::ProjectManager);

    $this->teams->leave($student, $team);

    expect(Team::find($team->id))->toBeNull()
        ->and($student->currentTeam($this->term))->toBeNull();
});

test('a member can change to a free role but not to a taken one', function () {
    $team = teamWith($this->term, 2);
    $member = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;

    $this->teams->changeRole($member, $team, TeamRole::Documenter);
    expect($team->fresh()->memberFor($member)->role)->toBe(TeamRole::Documenter);

    expect(fn () => $this->teams->changeRole($member, $team, TeamRole::ProjectManager))->toThrow(RuleViolation::class, 'already taken');
});

test('team events are written to the audit log', function () {
    $student = User::factory()->create();
    $team = $this->teams->create($student, $this->term, 'Audited', TeamRole::ProjectManager);
    $this->teams->changeRole($student, $team, TeamRole::Developer);
    $this->teams->leave($student, $team);

    $types = Event::where('subject_type', $team->getMorphClass())->where('subject_id', $team->id)->orderBy('id')->pluck('type')->all();

    expect($types)->toBe(['team.created', 'team.role_changed', 'team.left', 'team.disbanded'])
        ->and(Event::where('type', 'team.created')->first()->actor_id)->toBe($student->id);
});

test('audit events cannot be edited or deleted', function () {
    $student = User::factory()->create();
    $this->teams->create($student, $this->term, 'Locked', TeamRole::ProjectManager);
    $event = Event::first();

    expect(fn () => $event->update(['type' => 'changed']))->toThrow(LogicException::class)
        ->and(fn () => $event->delete())->toThrow(LogicException::class);
});
