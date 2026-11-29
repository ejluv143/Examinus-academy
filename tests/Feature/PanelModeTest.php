<?php

use App\Models\Defense;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;
use App\Support\FacultyMode;

function defenseFor($team, $when = null, string $venue = 'Room 1')
{
    return Defense::create(['team_id' => $team->id, 'kind' => 'final', 'scheduled_at' => $when ?? now()->addDays(3)->setTime(9, 0), 'venue' => $venue]);
}

beforeEach(function () {
    $this->term = openTerm();
    $this->coordinator = User::factory()->coordinator()->create();
    $this->teacher = User::factory()->faculty()->create(['name' => 'Prof Both']);

    // A team the teacher advises
    $this->advised = teamWith($this->term, 3);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->advised)->id, 'user_id' => $this->teacher->id, 'type' => 'adviser']);

    // Another team whose defense the teacher sits on
    $this->paneled = teamWith($this->term, 3);
    app(ProjectService::class)->forTeam($this->paneled)->update(['title' => 'Paneled Project Title']);
    $this->defense = defenseFor($this->paneled, null, 'Panel Hall');
    app(PanelService::class)->assign($this->defense, $this->teacher, 'chair', $this->coordinator);

    // A team that has nothing to do with the teacher
    $this->other = teamWith($this->term, 3);
});

test('a teacher starts in adviser mode and the top bar offers both modes with counts', function () {
    expect(FacultyMode::current($this->teacher))->toBe('adviser');

    $this->actingAs($this->teacher)->get('/dashboard')
        ->assertOk()->assertSee('Adviser Dashboard')->assertSee('Working as', false)->assertSee('1 teams you advise')->assertSee('1 defenses on your panel');
});

test('switching to panel mode changes the dashboard and the menu, and back again', function () {
    $this->actingAs($this->teacher)->post('/mode', ['mode' => 'panel'])->assertRedirect(route('dashboard'));

    $this->actingAs($this->teacher)->get('/dashboard')
        ->assertOk()->assertSee('Panel mode')->assertSee('Defenses on your panel')->assertSee('Panel Overview')->assertSee('Score Sheets')->assertSee('Panel Teams')
        ->assertDontSee('Journals')->assertDontSee('Log consultation');

    $this->actingAs($this->teacher)->post('/mode', ['mode' => 'adviser']);
    $this->actingAs($this->teacher)->get('/dashboard')->assertSee('Adviser Dashboard')->assertSee('Journals');
});

test('a teacher who advises nobody but sits on a panel starts in panel mode', function () {
    $panelOnly = User::factory()->faculty()->create();
    app(PanelService::class)->assign(defenseFor($this->other, now()->addDays(5)->setTime(9, 0)), $panelOnly, 'member', $this->coordinator);

    expect(FacultyMode::current($panelOnly))->toBe('panel');
    $this->actingAs($panelOnly)->get('/dashboard')->assertSee('Panel mode');

    $nobody = User::factory()->faculty()->create();
    expect(FacultyMode::current($nobody))->toBe('adviser');
});

test('the panel dashboard lists the defense, the role, what needs the teacher and counts', function () {
    $later = defenseFor($this->other, now()->addDays(20)->setTime(10, 0), 'Far Room');
    app(PanelService::class)->assign($later, $this->teacher, 'member', $this->coordinator);

    $response = $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel'])->get('/dashboard')->assertOk();
    $response->assertSee('Panel Hall')->assertSee('you are chair')->assertSee('Team '.$this->paneled->alias)
        ->assertSee('Your score sheet is not started')->assertSee('from now: read the manuscript first')->assertSee('Open score sheet');

    expect($response->viewData('rows'))->toHaveCount(2)->and($response->viewData('scoreSheets'))->toBe(2)->and($response->viewData('upcoming'))->toHaveCount(2);
});

test('lists follow the mode: advised teams in adviser mode, panel teams in panel mode', function () {
    foreach (['/projects', '/document-reviews', '/diagrams'] as $url) {
        $adviserView = $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'adviser'])->get($url);
        $adviserView->assertOk();
    }

    $projects = $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'adviser'])->get('/projects')->viewData('rows');
    expect($projects->pluck('team.id')->all())->toBe([$this->advised->id]);

    $projects = $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel'])->get('/projects')->viewData('rows');
    expect($projects->pluck('team.id')->all())->toBe([$this->paneled->id]);

    $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel'])->get('/projects')->assertSee('Paneled Project Title')->assertDontSee('Team '.$this->other->alias);
    expect($this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel'])->get('/diagrams')->viewData('teams')->pluck('id')->all())->toBe([$this->paneled->id]);
});

test('evaluations follow the mode too', function () {
    $adviserRows = $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'adviser'])->get('/evaluations')->assertOk()->viewData('rows');
    $panelRows = $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel'])->get('/evaluations')->assertOk()->viewData('rows');

    expect($adviserRows)->toHaveCount(0)->and($panelRows)->toHaveCount(1)->and($panelRows[0]['defense']->id)->toBe($this->defense->id)->and($panelRows[0]['chair'])->toBeTrue();
});

test('both kinds of team stay reachable by address whatever the mode', function () {
    $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'adviser'])->get("/projects/{$this->paneled->id}")->assertOk();
    $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel'])->get("/projects/{$this->advised->id}")->assertOk();
    $this->actingAs($this->teacher)->get("/projects/{$this->other->id}")->assertForbidden();
});

test('only faculty can switch, and only between the two modes', function () {
    $this->actingAs($this->coordinator)->post('/mode', ['mode' => 'panel'])->assertForbidden();
    $this->actingAs(User::factory()->student()->create())->post('/mode', ['mode' => 'panel'])->assertForbidden();
    $this->actingAs($this->teacher)->post('/mode', ['mode' => 'coordinator'])->assertSessionHasErrors('mode');

    $this->actingAs($this->coordinator)->get('/projects')->assertOk()->assertDontSee('Working as', false);
    expect(FacultyMode::isPanel($this->coordinator))->toBeFalse();
});

test('a coordinator still sees every team whatever happens to modes', function () {
    $rows = $this->actingAs($this->coordinator)->withSession(['faculty_mode' => 'panel'])->get('/projects')->viewData('rows');

    expect($rows)->toHaveCount(3);
});

test('an empty panel mode says so', function () {
    $nobody = User::factory()->faculty()->create();

    $this->actingAs($nobody)->withSession(['faculty_mode' => 'panel'])->get('/dashboard')->assertSee('You are not on any panel yet');
});
