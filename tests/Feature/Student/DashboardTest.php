<?php

use App\Models\Defense;
use App\Models\User;
use App\Services\DiagramService;
use App\Services\ProjectService;

beforeEach(function () {
    $this->term = openTerm();
});

test('a new student sees the first step and no sample data', function () {
    $student = User::factory()->create(['name' => 'Maya Lin', 'student_no' => '2026-00042']);

    $this->actingAs($student)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSeeText('Hello, Maya')->assertSee('2026-00042')->assertSee($this->term->label)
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
        ->assertSee('Next: Fill in the project proposal')->assertSeeText('2 / 5')->assertSeeText('The team is formed. Write the proposal next.');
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

test('a project with a code but no submission date does not break the dashboard', function () {
    $team = teamWith($this->term, 3);
    $project = app(ProjectService::class)->forTeam($team);
    $project->forceFill(['code' => 'CP-2026-099', 'submitted_at' => null])->save();

    $this->actingAs($team->activeMembers()->first()->user)->get(route('student.dashboard'))
        ->assertOk()->assertSee('CP-2026-099')->assertSee('not submitted yet');
});

test('a returned proposal shows the adviser\'s note on the dashboard', function () {
    $team = teamWith($this->term, 3);
    $adviser = User::factory()->faculty()->create(['name' => 'Dr. Reyes']);
    $pm = $team->activeMembers->first()->user;
    $service = app(ProjectService::class);
    $project = $service->forTeam($team);
    $service->saveDraft($project, ['title' => 'T', 'category' => 'mobile', 'scope' => 's', 'limitations' => 'l', 'plan' => 'p'], $adviser, $pm);
    $service->submit($project, $pm);
    $service->requestRevision($project->fresh(), $adviser, 'Narrow the scope to one clinic.');

    $this->actingAs($pm)->get(route('student.dashboard'))->assertOk()
        ->assertSee('Dr. Reyes asked for changes')->assertSee('Narrow the scope to one clinic.')->assertSee('Sent back');
});

test('an upcoming hearing is counted down, and the week, documents and diagrams are summarised', function () {
    $team = teamWith($this->term, 3);
    $pm = $team->activeMembers->first()->user;
    Defense::create(['team_id' => $team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(5)->setTime(14, 0), 'venue' => 'Hall A']);
    app(DiagramService::class)->save($team, $pm, null, 'Flow', "flowchart TD\n A-->B");

    $this->actingAs($pm)->get(route('student.dashboard'))->assertOk()
        ->assertSeeText('5')->assertSeeText('days to go')->assertSee('Hall A')
        ->assertSee('No journal entry yet')->assertSee('0')->assertSee('uploaded')->assertSee('1 diagram');
});

test('a student reads the issued evaluation sheet and revision comments, read-only, and nothing before the verdict', function () {
    $team = teamWith($this->term, 3);
    $student = $team->activeMembers()->first()->user;
    $outsider = User::factory()->create();

    $this->actingAs($student)->get(route('student.evaluation.index'))->assertOk()->assertSee('No evaluation yet');

    $defense = \App\Models\Defense::create(['team_id' => $team->id, 'kind' => 'final', 'scheduled_at' => now()->subDay(), 'venue' => 'Hall A']);
    $author = User::factory()->faculty()->create(['name' => 'Chair C']);
    $defense->findings()->create(['raised_by' => $author->id, 'characteristic' => 'Security', 'finding' => 'Passwords are stored in plain text.', 'severity' => 'major', 'corrective_action' => 'Hash them.', 'status' => 'open']);
    $this->actingAs($student)->get(route('student.evaluation.show', $defense))->assertForbidden();   // no verdict yet

    foreach ($team->activeMembers as $m) {
        \App\Models\Grade::create(['defense_id' => $defense->id, 'team_member_id' => $m->id, 'kind' => 'final', 'components' => ['output' => 55, 'oral' => 10, 'skills' => 10], 'total' => 75, 'verdict' => 'Accepted', 'issued_by' => $author->id, 'issued_at' => now()]);
    }
    $this->actingAs($student)->get(route('student.evaluation.index'))->assertRedirect(route('student.evaluation.show', $defense));
    $this->actingAs($student)->get(route('student.evaluation.show', $defense))->assertOk()
        ->assertSee('EVALUATION FOR CAPSTONE FINAL DEFENSE')->assertSee('Panel total')->assertSee('Passwords are stored in plain text.')->assertSee('Hash them.')
        ->assertDontSee('Request a revision')->assertDontSee('Issue verdict')->assertDontSee('All evaluations');
    $this->actingAs($outsider)->get(route('student.evaluation.show', $defense))->assertForbidden();
});
