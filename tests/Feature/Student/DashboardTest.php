<?php

use App\Models\User;
use App\Services\ProjectService;

beforeEach(function () {
    $this->term = openTerm();
});

test('a new student sees the first step and no sample data', function () {
    $student = User::factory()->create(['name' => 'Maya Lin', 'student_no' => '2026-00042']);

    $this->actingAs($student)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Hello, Maya')->assertSee('2026-00042')->assertSee($this->term->label)
        ->assertSee('No team yet')->assertSee('Not started')->assertSee('Not chosen')
        ->assertSee('Next: Create a team or join one with a code')->assertSeeText('0 / 5')
        ->assertDontSee('Sample data');
});

test('with no open term the dashboard explains it', function () {
    $this->term->update(['is_current' => false]);

    $this->actingAs(User::factory()->create())->get(route('student.dashboard'))
        ->assertOk()->assertSee('No term is open yet');
});

test('a team of two is told to find a third member', function () {
    $team = teamWith($this->term, 2);

    $this->actingAs($team->activeMembers->first()->user)->get(route('student.dashboard'))
        ->assertSee($team->alias)->assertSee('2 of 5 members')
        ->assertSee('Next: Have at least 3 members in your team')->assertSeeText('1 / 5');
});

test('a team of three with an empty draft is told to write the proposal', function () {
    $team = teamWith($this->term, 3);

    $this->actingAs($team->activeMembers->first()->user)->get(route('student.dashboard'))
        ->assertSee('Next: Fill in the project proposal')->assertSeeText('2 / 5')->assertSee('Draft');
});

test('after submitting the dashboard shows the code and the adviser', function () {
    $team = teamWith($this->term, 3);
    $adviser = User::factory()->faculty()->create(['name' => 'Prof. Tariq Mansoor']);
    $pm = $team->activeMembers->first()->user;
    $service = app(ProjectService::class);
    $project = $service->forTeam($team);
    $service->saveDraft($project, ['title' => 'My Capstone Title', 'category' => 'mobile', 'scope' => 's', 'limitations' => 'l', 'plan' => 'p'], $adviser, $pm);
    $service->submit($project, $pm);

    $this->actingAs($pm)->get(route('student.dashboard'))
        ->assertSee('CP-'.now()->year.'-001')->assertSee('Prof. Tariq Mansoor')->assertSee('My Capstone Title')
        ->assertSee('Proposed')->assertSeeText('5 / 5')->assertDontSee('Next:');
});

test('the top bar shows the open term from the database', function () {
    $this->actingAs(User::factory()->create())->get(route('student.team.show'))
        ->assertSee($this->term->label);
});

test('each student sees only their own team on the dashboard', function () {
    $mine = teamWith($this->term, 1);
    $other = teamWith($this->term, 1);

    $this->actingAs($mine->activeMembers->first()->user)->get(route('student.dashboard'))
        ->assertSee($mine->alias)->assertDontSee($other->alias);
});
