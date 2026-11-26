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

test('without an open term the team page says so', function () {
    $this->term->update(['is_current' => false]);

    $this->actingAs($this->student)->get(route('student.team.show'))
        ->assertOk()->assertSee('No term is open yet');
});

test('creating a team through the form shows the join code', function () {
    $this->actingAs($this->student)
        ->post(route('student.team.store'), ['alias' => 'Synapse Core', 'role' => 'pm'])
        ->assertRedirect(route('student.team.show'));

    $team = Team::first();
    $this->actingAs($this->student)->get(route('student.team.show'))
        ->assertOk()->assertSee('Synapse Core')->assertSee($team->join_code)->assertSee('1 of 5 members');
});

test('the team form validates its input', function () {
    $this->actingAs($this->student)->post(route('student.team.store'), ['alias' => 'ab', 'role' => 'king'])
        ->assertSessionHasErrors(['alias', 'role']);

    expect(Team::count())->toBe(0);
});

test('joining through the form needs a valid code and role', function () {
    $team = teamWith($this->term, 1);

    $this->actingAs($this->student)->post(route('student.team.join'), ['code' => $team->join_code, 'role' => 'developer'])
        ->assertRedirect(route('student.team.show'));
    expect($team->fresh()->hasMember($this->student))->toBeTrue();

    $other = User::factory()->create();
    $this->actingAs($other)->post(route('student.team.join'), ['code' => 'ZZZZZZZZ', 'role' => 'qa'])
        ->assertSessionHasErrors('team');
    $this->actingAs($other)->post(route('student.team.join'), ['code' => 'short', 'role' => 'qa'])
        ->assertSessionHasErrors('code');
});

test('a taken role shows a message and adds nobody', function () {
    $team = teamWith($this->term, 1);

    $this->actingAs($this->student)->post(route('student.team.join'), ['code' => $team->join_code, 'role' => 'pm'])
        ->assertSessionHasErrors('team');

    expect($team->fresh()->activeMembers()->count())->toBe(1);
});

test('a student changes their role and leaves from the team page', function () {
    $team = teamWith($this->term, 2);
    $member = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;

    $this->actingAs($member)->patch(route('student.team.role'), ['role' => 'documenter'])->assertRedirect();
    expect($team->fresh()->memberFor($member)->role)->toBe(TeamRole::Documenter);

    $this->actingAs($member)->delete(route('student.team.leave'))->assertRedirect(route('student.team.show'));
    expect($team->fresh()->hasMember($member))->toBeFalse();
});

test('role and leave need a team', function () {
    $this->actingAs($this->student)->patch(route('student.team.role'), ['role' => 'qa'])->assertNotFound();
    $this->actingAs($this->student)->delete(route('student.team.leave'))->assertNotFound();
});

test('the team page shows members, their roles and open seats', function () {
    $team = teamWith($this->term, 3);
    $me = $team->activeMembers->first()->user;

    $this->actingAs($me)->get(route('student.team.show'))
        ->assertOk()
        ->assertSee('Project Manager')->assertSee('Systems Analyst')->assertSee('Lead Programmer')
        ->assertSee('3 of 5 members')->assertSee('Ready to propose')->assertSee('Open seat');
});

test('a team with fewer than three members says how many more it needs', function () {
    $team = teamWith($this->term, 2);

    $this->actingAs($team->activeMembers->first()->user)->get(route('student.team.show'))
        ->assertSee('Needs 1 more');
});

test('a student cannot see another team', function () {
    $other = teamWith($this->term, 2);
    $mine = teamWith($this->term, 1);

    $this->actingAs($mine->activeMembers->first()->user)->get(route('student.team.show'))
        ->assertOk()->assertDontSee($other->alias)->assertDontSee($other->join_code);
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
