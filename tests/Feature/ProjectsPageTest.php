<?php

use App\Enums\ProjectStatus;
use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
});

test('guests are sent to login', function () {
    $this->get('/projects')->assertRedirect('/login');
    $this->get(route('projects.show', $this->team))->assertRedirect('/login');
});

test('the coordinator sees every real team in the registry', function () {
    $other = teamWith($this->term, 2);
    $this->project->update(['title' => 'Crop Doctor', 'status' => ProjectStatus::Proposed, 'code' => 'CP-2026-001']);

    $this->actingAs($this->coordinator)->get('/projects')
        ->assertOk()->assertSeeText('Capstone Projects')->assertSee('Crop Doctor')->assertSee('CP-2026-001')
        ->assertSee($this->team->alias)->assertSee($other->alias)->assertSee('No adviser')->assertDontSee('Sample data');
});

test('the registry keeps capstone and system defenses in separate tabs', function () {
    $systemTeam = teamWith($this->term, 2);
    $both = teamWith($this->term, 2);
    Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    Defense::create(['team_id' => $systemTeam->id, 'kind' => 'system_database', 'scheduled_at' => now()->addDays(3), 'venue' => 'Lab']);
    Defense::create(['team_id' => $both->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(4), 'venue' => 'Hall A']);
    Defense::create(['team_id' => $both->id, 'kind' => 'system_combined', 'scheduled_at' => now()->addDays(5), 'venue' => 'Lab']);

    $this->actingAs($this->coordinator)->get('/projects')
        ->assertOk()->assertSee('Capstone defense')->assertSee('System defense')
        ->assertViewHas('trackCounts', ['capstone' => 2, 'system' => 2])
        ->assertViewHas('rows', fn ($rows) => $rows->firstWhere('team.id', $systemTeam->id)['tracks'] === ['system']
            && $rows->firstWhere('team.id', $both->id)['tracks'] === ['capstone', 'system']
            && $rows->firstWhere('team.id', $this->team->id)['tracks'] === ['capstone']);
});

test('a team with no defense yet is listed under the capstone defense tab', function () {
    $this->actingAs($this->coordinator)->get('/projects')
        ->assertViewHas('trackCounts', ['capstone' => 1, 'system' => 0]);
});

test('the registry links each team to its detail page', function () {
    $this->actingAs($this->coordinator)->get('/projects')->assertSee(route('projects.show', $this->team), false);
});

test('an adviser sees only the teams they advise', function () {
    $other = teamWith($this->term, 2);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);

    $this->actingAs($this->adviser)->get('/projects')->assertOk()->assertSee($this->team->alias)->assertDontSee($other->alias);
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk();
    $this->actingAs($this->adviser)->get(route('projects.show', $other))->assertForbidden();
});

test('students cannot open the registry or a project page', function () {
    $member = $this->team->activeMembers()->first()->user;

    $this->actingAs($member)->get('/projects')->assertForbidden();
    $this->actingAs($member)->get(route('projects.show', $this->team))->assertForbidden();
});

test('the detail page shows the proposal, team, adviser and deliverables', function () {
    $this->project->update(['title' => 'Crop Doctor', 'category' => 'web', 'scope' => 'Covers the farm.', 'limitations' => 'No drones.', 'plan' => 'Laravel and a camera.', 'status' => ProjectStatus::Proposed]);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))
        ->assertOk()->assertSee('Crop Doctor')->assertSee('Covers the farm.')->assertSee('Dr. Ada Adviser')->assertSee('Change adviser')
        ->assertSee('Project Manager')->assertDontSee('>Deliverables</h2>', false)->assertDontSee('files started');
});

test('the latest upload shows up and the coordinator can download it', function () {
    $member = $this->team->activeMembers()->first()->user;
    $this->actingAs($member);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('thesis.pdf', '%PDF-1.4 hi'));
    $version = DocumentVersion::sole();

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))
        ->assertSee('thesis.pdf')->assertDontSee('files started')->assertDontSee('>Activity</h2>', false);
    $this->get(route('projects.download', $version))->assertOk();
});

test('outsiders cannot download a project file', function () {
    $member = $this->team->activeMembers()->first()->user;
    $this->actingAs($member);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('thesis.pdf', '%PDF-1.4 hi'));
    $version = DocumentVersion::sole();

    $this->actingAs(User::factory()->faculty()->create())->get(route('projects.download', $version))->assertForbidden();
});

test('without an open term the registry says so', function () {
    $this->term->update(['is_current' => false]);

    $this->actingAs($this->coordinator)->get('/projects')->assertOk()->assertSee('No term is open yet');
});

test('the sidebar marks Projects as the current page', function () {
    $this->actingAs($this->coordinator)->get('/projects')->assertSee('aria-current="page"', false);
});

test('the detail page shows milestone progress from the uploaded files', function () {
    $member = $this->team->activeMembers()->first()->user;
    $this->actingAs($member);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4 a'));
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D22", file: $f) { number } }', UploadedFile::fake()->createWithContent('proto.pdf', '%PDF-1.4 b'));
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D23", file: $f) { number } }', UploadedFile::fake()->createWithContent('tech.pdf', '%PDF-1.4 c'));

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))
        ->assertSee('Proposal defense')->assertSee('Letter of approval with signatures, needs assessment and Chapters 1–3')->assertSee('1 of 3 files')->assertSee('Chapter 4')->assertSee('Done')
        ->assertSee('proto.pdf')->assertSee('files from the team')->assertSee('not uploaded yet')->assertSee('embed=1', false);
});

test('a submitted proposal completes the first milestone and a fresh team has none done', function () {
    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertDontSee('Latest upload')->assertDontSee('>Done<', false);

    $this->project->update(['status' => ProjectStatus::Proposed]);
    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertSee('Done');
});

test('My Capstone and the staff Submissions page are gone from the staff menu', function () {
    $this->actingAs($this->coordinator)->get('/projects')->assertDontSee('My Capstone')->assertDontSee('upload_file')->assertSee('Assign Advisers');
    $this->actingAs($this->coordinator)->get('/submissions')->assertNotFound();
    $this->actingAs($this->coordinator)->get('/my-capstone')->assertNotFound();
});

test('a coordinator moves a team, with its project and defenses, into the System Defense term from the registry', function () {
    $sys = Term::create(['school_year' => '2035-2036', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2035–2036 • Term 1', 'is_current' => false]);
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall']);

    $this->actingAs($this->coordinator)->get('/projects')->assertOk()->assertSee('Move to term')->assertSee('AY 2035–2036 • Term 1');
    $this->actingAs($this->coordinator)->post(route('projects.move', $this->team), ['term_id' => $sys->id])->assertRedirect(route('projects.index'))->assertSessionHas('status');

    expect($this->team->fresh()->term_id)->toBe($sys->id)->and($defense->fresh()->term_id)->toBe($sys->id)
        ->and($this->project->fresh()->term_id)->toBe($sys->id)
        ->and(Event::where('type', 'team.moved')->count())->toBe(1);
});

test('the move is refused for a taken team name, and only a coordinator can do it', function () {
    $other = Term::create(['school_year' => '2035-2036', 'semester' => 2, 'track' => 'system', 'label' => 'AY 2035–2036 • Term 2', 'is_current' => false]);
    Team::create(['term_id' => $other->id, 'alias' => $this->team->alias, 'join_code' => 'ZZZZZZZZ', 'created_by' => $this->coordinator->id]);

    $this->actingAs($this->coordinator)->post(route('projects.move', $this->team), ['term_id' => $other->id])->assertSessionHasErrors('move');
    expect($this->team->fresh()->term_id)->toBe($this->term->id);

    $this->actingAs($this->adviser)->post(route('projects.move', $this->team), ['term_id' => $other->id])->assertForbidden();
});

test('moving a team returns to the defense tab the coordinator was on', function () {
    $sys = Term::create(['school_year' => '2036-2037', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2036–2037 • Term 1', 'is_current' => false]);

    $this->actingAs($this->coordinator)->post(route('projects.move', $this->team), ['term_id' => $sys->id, 'track' => 'system'])->assertRedirect(route('projects.index', ['track' => 'system']));
    $this->actingAs($this->coordinator)->get('/projects?track=system')->assertOk()->assertSee("track: 'system'", false);
    $this->actingAs($this->coordinator)->post(route('projects.move', $this->team), ['term_id' => $sys->id, 'track' => 'nonsense'])->assertSessionHasErrors('track');
});
