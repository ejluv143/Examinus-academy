<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

beforeEach(function () {
    $this->term = openTerm();
    $this->student = User::factory()->create();
});

test('a student with no team sees the create and join forms', function () {
    $this->actingAs($this->student)->get(route('student.team.show'))
        ->assertOk()->assertSee('Create a team')->assertSee('Join with a code');
});

const TEAM = '{ team { alias joinCode memberCount maxMembers minToPropose takenRoles me { role } members { roleLabel user { name } } } }';

test('creating a team through the api returns it with its join code', function () {
    $this->actingAs($this->student);
    gql('mutation { createTeam(alias: "Synapse Core", role: "pm") { alias } }')->assertJsonPath('data.createTeam.alias', 'Synapse Core');

    $team = Team::first();
    gql(TEAM)->assertJsonPath('data.team.alias', 'Synapse Core')->assertJsonPath('data.team.joinCode', $team->join_code)
        ->assertJsonPath('data.team.memberCount', 1)->assertJsonPath('data.team.maxMembers', 5);
});

test('the team input is validated', function () {
    $this->actingAs($this->student);

    expect(gql('mutation { createTeam(alias: "ab", role: "pm") { id } }')->json('errors.0.message'))->toContain('Validation failed');
    expect(gql('mutation { createTeam(alias: "Fine name", role: "king") { id } }')->json('errors.0.message'))->toContain('Validation failed');
    expect(Team::count())->toBe(0);
});

test('joining needs a valid code and role', function () {
    $team = teamWith($this->term, 1);

    $this->actingAs($this->student);
    gql('mutation($c: String!) { joinTeam(code: $c, role: "developer") { memberCount } }', ['c' => $team->join_code])->assertJsonPath('data.joinTeam.memberCount', 2);
    expect($team->fresh()->hasMember($this->student))->toBeTrue();

    $this->actingAs(User::factory()->create());
    gql('mutation { joinTeam(code: "ZZZZZZZZ", role: "qa") { id } }')->assertJsonPath('errors.0.message', 'That join code does not match a team this term.');
    expect(gql('mutation { joinTeam(code: "short", role: "qa") { id } }')->json('errors.0.message'))->toContain('Validation failed');
});

test('a taken role shows a message and adds nobody', function () {
    $team = teamWith($this->term, 1);

    $this->actingAs($this->student);
    gql('mutation($c: String!) { joinTeam(code: $c, role: "pm") { id } }', ['c' => $team->join_code])
        ->assertJsonPath('errors.0.message', 'The role "Project Manager" is already taken in this team. Pick another role.');

    expect($team->fresh()->activeMembers()->count())->toBe(1);
});

test('a student changes their role and leaves', function () {
    $team = teamWith($this->term, 2);
    $member = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;

    $this->actingAs($member);
    gql('mutation { changeTeamRole(role: "documenter") { me { role } } }')->assertJsonPath('data.changeTeamRole.me.role', 'documenter');
    expect($team->fresh()->memberFor($member)->role)->toBe(TeamRole::Documenter);

    gql('mutation { leaveTeam }')->assertJsonPath('data.leaveTeam', true);
    expect($team->fresh()->hasMember($member))->toBeFalse();
});

test('role and leave need a team', function () {
    $this->actingAs($this->student);

    gql('mutation { changeTeamRole(role: "qa") { id } }')->assertJsonPath('errors.0.message', 'You are not in a team.');
    gql('mutation { leaveTeam }')->assertJsonPath('errors.0.message', 'You are not in a team.');
});

test('the team shows members, their roles and the seat counts', function () {
    $team = teamWith($this->term, 3);

    $this->actingAs($team->activeMembers->first()->user);
    $data = gql(TEAM)->json('data.team');

    expect(collect($data['members'])->pluck('roleLabel')->all())->toContain('Project Manager', 'Systems Analyst', 'Lead Programmer / Developer')
        ->and($data['memberCount'])->toBe(3)->and($data['minToPropose'])->toBe(3)->and($data['takenRoles'])->toHaveCount(3);
});

test('a team below the minimum reports the gap', function () {
    $team = teamWith($this->term, 2);

    $this->actingAs($team->activeMembers->first()->user);
    $data = gql(TEAM)->json('data.team');

    expect($data['minToPropose'] - $data['memberCount'])->toBe(1);
});

test('a student cannot see another team', function () {
    $other = teamWith($this->term, 2);
    $mine = teamWith($this->term, 1);

    $this->actingAs($mine->activeMembers->first()->user);
    $json = gql(TEAM)->assertOk()->getContent();

    expect($json)->not->toContain($other->alias)->not->toContain($other->join_code);
});

test('the team page loads through the api and prefills a code from an invite link', function () {
    $this->actingAs($this->student)->get(route('student.team.show'))->assertOk()->assertSee('teamApp(', false);

    $team = teamWith($this->term, 1);
    $this->actingAs($this->student)->get(route('student.team.show', ['code' => strtolower($team->join_code)]))
        ->assertOk()->assertSee($team->join_code);
});

test('without an open term the team page says so', function () {
    $this->term->update(['is_current' => false]);

    $this->actingAs($this->student)->get(route('student.team.show'))->assertOk()->assertSee('No term is open yet');
});

test('team policy: members only for students, coordinators see all, faculty only advised teams', function () {
    $team = teamWith($this->term, 2);
    $member = $team->activeMembers->first()->user;
    $outsider = User::factory()->create();

    expect($member->can('view', $team))->toBeTrue()
        ->and($member->can('update', $team))->toBeTrue()
        ->and($outsider->can('view', $team))->toBeFalse()
        ->and($outsider->can('update', $team))->toBeFalse()
        ->and(User::factory()->coordinator()->create()->can('view', $team))->toBeTrue()
        ->and(User::factory()->faculty()->create()->can('view', $team))->toBeFalse()
        ->and(User::factory()->coordinator()->create()->can('update', $team))->toBeFalse();
});
