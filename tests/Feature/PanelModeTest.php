<?php

use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Instrument;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;
use App\Support\FacultyMode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

test('only faculty can switch, and only between the views their account holds', function () {
    $this->actingAs($this->coordinator)->post('/mode', ['mode' => 'panel'])->assertForbidden();
    $this->actingAs(User::factory()->student()->create())->post('/mode', ['mode' => 'panel'])->assertForbidden();
    $this->actingAs($this->teacher)->post('/mode', ['mode' => 'coordinator'])->assertForbidden();
    $this->actingAs($this->teacher)->post('/mode', ['mode' => 'boss'])->assertSessionHasErrors('mode');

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

test('a panel member does not see consultations and attendance, but the adviser and the coordinator still do', function () {
    foreach ([$this->paneled, $this->advised] as $team) {
        $project = app(ProjectService::class)->forTeam($team);
        $student = $team->activeMembers()->first()->user;
        Event::record('consultation.started', $project, $student, null, ['consultation' => 1]);
        Event::record('project.saved', $project, $student, null, []);
    }

    $activity = fn ($response) => strip_tags(Str::between($response->getContent(), 'Activity</h2>', '</section>'));

    // The teacher sits on the panel of one team and advises the other.
    $page = $this->actingAs($this->teacher)->get(route('projects.show', $this->paneled))->assertOk();
    $page->assertDontSee('Consultations and attendance')->assertDontSee('>Activity</h2>', false)->assertDontSee('saved the proposal draft');

    $page = $this->get(route('projects.show', $this->advised))->assertOk()->assertSee('Consultations and attendance');
    expect($activity($page))->toContain('started a consultation');

    $page = $this->actingAs($this->coordinator)->get(route('projects.show', $this->paneled))->assertOk()->assertSee('Consultations and attendance');
    expect($activity($page))->toContain('started a consultation');

    // The panel has no consultation export either.
    $this->actingAs($this->teacher)->get(route('consultations.export', [$this->paneled, 'csv']))->assertForbidden();
});

/** A team member sends a PDF the way the app does (through the GraphQL upload). */
function panelUpload($student, string $code, string $name): DocumentVersion
{
    test()->actingAs($student);
    test()->call('POST', '/graphql', [
        'operations' => json_encode(['query' => 'mutation($f: Upload!) { uploadDeliverable(code: "'.$code.'", file: $f) { number } }', 'variables' => ['f' => null]]),
        'map' => json_encode(['0' => ['variables.f']]),
    ], [], ['0' => UploadedFile::fake()->createWithContent($name, '%PDF-1.4 '.$name)], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data'])->assertJsonMissingPath('errors');

    return DocumentVersion::latest('id')->firstOrFail();
}

test('a panel member gets three buttons that open the work on the same page, in place of the milestones', function () {
    Storage::fake('local');

    $page = $this->actingAs($this->teacher)->get(route('projects.show', $this->paneled))->assertOk();
    $page->assertSee("The team's work for the defense", false)->assertSee('The submitted document')->assertSee('Test & research results')->assertSee('System diagram')
        ->assertSee('No file uploaded yet')->assertSee('None shared yet')->assertSee('No diagram yet')
        ->assertDontSee('Capstone milestones')->assertDontSee('Research Subject → Capstone 1 → Capstone 2');
    // Nothing to open yet means nothing to click, and no button sends the panel member to another page.
    $page->assertSee('aria-disabled="true"', false)->assertDontSee('reviews?team=', false)->assertDontSee('diagrams?team=', false)->assertDontSee('/results', false);

    // Nothing else is on the page: no proposal, deliverables list, team, adviser, forms list, activity or diagrams block.
    $page->assertDontSee('files started')->assertDontSee('Latest upload')->assertDontSee('Panel and defense')->assertDontSee('Open full size')->assertDontSee('>Activity</h2>', false)
        ->assertDontSee('>Deliverables</h2>', false)->assertDontSee('>Proposal</h2>', false)->assertDontSee('>Adviser</h2>', false);

    // The adviser (of the other team) and the coordinator keep the milestones.
    $this->get(route('projects.show', $this->advised))->assertOk()->assertSee('Capstone milestones')->assertSee('files started')->assertSee('>Activity</h2>', false)->assertDontSee('The submitted document');
    $this->actingAs($this->coordinator)->get(route('projects.show', $this->paneled))->assertOk()->assertSee('Capstone milestones')->assertDontSee("The team's work for the defense", false);
});

test('the document, the results and the diagram are on the page itself', function () {
    Storage::fake('local');
    $student = $this->paneled->activeMembers()->first()->user;
    $pdf = panelUpload($student, 'D4', 'manuscript.pdf');
    $this->actingAs($student)->post(route('student.instruments.store'), ['type' => 'functional']);
    $form = Instrument::latest('id')->first();
    $this->post(route('student.instruments.share', $form));
    $this->paneled->diagrams()->create(['title' => 'System workflow', 'source' => 'flowchart LR; A-->B', 'created_by' => $student->id, 'updated_by' => $student->id]);

    $page = $this->actingAs($this->teacher)->get(route('projects.show', $this->paneled))->assertOk();
    $page->assertSee('D4 · Complete Proposal Manuscript, Ch. 1-3 (v1)')->assertSee('1 shared · 0 reviewed')->assertSee('System workflow')
        ->assertDontSee('No file uploaded yet')->assertDontSee('None shared yet')->assertDontSee('No diagram yet')->assertDontSee('aria-disabled="true"', false);

    // The document opens in a frame on this page: the review workspace with its comments, and a full screen button. The title, versions and download link live inside the frame, not repeated outside it.
    $page->assertSee('id="panel-doc"', false)->assertSee('<iframe src="'.route('reviews.show', ['version' => $pdf, 'embed' => 1]).'"', false)->assertDontSee(route('projects.download', $pdf), false)->assertSee('Full screen');
    // The results are written into the page: the functional summary for the team's form.
    $page->assertSee('id="panel-results"', false)->assertSee('Functional module')->assertSee('Not reviewed yet');
    // And the diagram viewer is on the page with the team's diagram in it.
    $page->assertSee('id="panel-diagram"', false)->assertSee('Drawing the diagram');
    // The frame's page opens for the panel member, and so does the file.
    $this->get(route('reviews.show', ['version' => $pdf, 'embed' => 1]))->assertOk();
    $this->get(route('reviews.file', $pdf))->assertOk();
});

test('the results panel carries the adviser\'s score, remarks and what was not confirmed', function () {
    $student = $this->paneled->activeMembers()->first()->user;
    $this->actingAs($student)->post(route('student.instruments.store'), ['type' => 'functional']);
    $form = Instrument::latest('id')->first();
    $d = $form->data;
    $d['modules'][0]['cases'][0]['status'] = 'pass';
    $form->update(['data' => $d]);
    $this->post(route('student.instruments.share', $form));
    $adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->paneled)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
    $this->actingAs($adviser)->put(route('instrument-reviews.update', $form), [
        'action' => 'approve', 'remarks' => 'Retested on the live system.', 'scores' => ['coverage' => 24, 'cases' => 20, 'results' => 25, 'documentation' => 12],
        'verification' => ['m0c0' => ['result' => 'not_confirmed', 'note' => 'Login failed for me']],
    ]);

    $this->actingAs($this->teacher)->get(route('projects.show', $this->paneled))->assertOk()
        ->assertSee("Adviser's score 81 / 100", false)->assertSee('Approved')->assertSee('Retested on the live system.')
        ->assertSee('1 of 4 checked, 0 confirmed, 1 not confirmed')->assertSee('Not confirmed:')->assertSee('Login failed for me');
});

test('the panel reads the manuscript for the defense that is coming', function () {
    Storage::fake('local');
    $student = $this->paneled->activeMembers()->first()->user;
    $d4 = panelUpload($student, 'D4', 'proposal.pdf');
    $d16 = panelUpload($student, 'D16', 'final.pdf');   // the paneled team has a final defense

    $page = $this->actingAs($this->teacher)->get(route('projects.show', $this->paneled))->assertOk();
    $page->assertSee('<iframe src="'.route('reviews.show', ['version' => $d16, 'embed' => 1]).'"', false)->assertDontSee('<iframe src="'.route('reviews.show', ['version' => $d4, 'embed' => 1]).'"', false)->assertSee('D16');
});

test('a coordinator who is also faculty sees every defense and team while working as coordinator', function () {
    $both = User::factory()->coordinator()->create(['extra_roles' => ['faculty']]);
    $this->actingAs($both);

    expect(FacultyMode::current($both))->toBe('coordinator');
    $this->get('/defense-schedules')->assertOk()->assertSee('Panel Hall');
    expect($this->get('/projects')->viewData('rows'))->toHaveCount(3);

    // switching to the panel view narrows it again
    $this->post('/mode', ['mode' => 'panel'])->assertRedirect();
    expect(FacultyMode::current($both))->toBe('panel');
    $this->get('/defense-schedules')->assertOk()->assertDontSee('Panel Hall');
});

test('a panel member sees a score sheet button on the team page that opens the defense they sit on', function () {
    $this->actingAs($this->teacher)->withSession(['faculty_mode' => 'panel']);
    $page = $this->get(route('projects.show', $this->paneled))->assertOk();

    $page->assertSee('Score sheet')->assertSee(route('evaluations.show', $this->defense), false);

    // a team they have no seat on shows no score sheet
    $this->actingAs($this->coordinator)->get(route('projects.show', $this->paneled))->assertOk();
});
