<?php

use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Models\Consultation;
use App\Models\Event;
use App\Models\Journal;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ProjectService;

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->member = $this->team->activeMembers()->first();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->other = User::factory()->faculty()->create();
    $this->coordinator = User::factory()->coordinator()->create();
});

// ---- dashboard and menu -------------------------------------------------------------------------------

test('the adviser dashboard lists what each team is waiting on', function () {
    $this->project->update(['status' => ProjectStatus::Proposed, 'title' => 'Crop Doctor']);
    Journal::create(['team_member_id' => $this->member->id, 'week_of' => now()->startOfWeek(), 'body' => 'Did things this week.', 'hours' => 3]);

    $this->actingAs($this->adviser)->get('/dashboard')
        ->assertOk()->assertSee('Adviser Dashboard')->assertSee('Proposal submitted, waiting for your decision')->assertSee('1 journal entry to acknowledge')
        ->assertSee('0 of 2 consultations this month')->assertSee($this->team->alias)->assertSee('Log consultation');
});

test('an adviser with no teams is told so', function () {
    $this->actingAs($this->other)->get('/dashboard')->assertSee('not the adviser of any team yet');
});

test('the adviser menu has only adviser tools', function () {
    $this->actingAs($this->adviser)->get('/dashboard')
        ->assertSee('Projects')->assertDontSee('Form Reviews')->assertDontSee('Journals')->assertSee('Consultations')->assertDontSee('Document Reviews')
        ->assertSee('Evaluations')->assertDontSee('Assign Advisers')->assertDontSee('Panel Assignments')->assertDontSee('Approvals')->assertDontSee('Reports');
});

// ---- proposal decision --------------------------------------------------------------------------------

test('the adviser approves a submitted proposal', function () {
    $this->project->update(['status' => ProjectStatus::Proposed]);

    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertSee('Your decision')->assertSee('Approve')->assertSee('Request revision');
    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'approve'])->assertRedirect()->assertSessionHas('status', 'Proposal approved.');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::ApprovedByAdviser);
    $event = Event::where('type', 'project.approved')->sole();
    expect($event->actor_id)->toBe($this->adviser->id);
});

test('an adviser can send a proposal back for specific parts, with or without a comment', function () {
    $this->project->update(['status' => ProjectStatus::Proposed]);

    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'revise', 'sections' => ['title', 'client'], 'note' => 'Title is too broad.'])->assertRedirect();

    $project = $this->project->fresh();
    expect($project->status)->toBe(ProjectStatus::RevisionRequested)->and($project->revision_sections)->toBe(['title', 'client']);
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk()->assertSee('Revise: Title, Client');

    $project->update(['status' => ProjectStatus::Proposed]);
    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'revise', 'sections' => ['scope']])->assertRedirect();
    expect($this->project->fresh()->revision_sections)->toBe(['scope']);

    $this->project->fresh()->update(['status' => ProjectStatus::Proposed]);
    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'revise', 'sections' => ['nonsense']])->assertSessionHasErrors('sections.0');
});

test('the adviser sees the whole proposal, the client and the team on the team page', function () {
    $this->project->update(['client' => 'City Health Office']);

    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk()
        ->assertSee('City Health Office')->assertSee('Client');
});

test('requesting revision needs a reason and unlocks the proposal for the team', function () {
    $this->project->update(['status' => ProjectStatus::Proposed]);

    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'revise'])->assertSessionHasErrors('decision');
    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'revise', 'note' => 'Narrow the scope to one campus.'])->assertRedirect();

    $project = $this->project->fresh();
    expect($project->status)->toBe(ProjectStatus::RevisionRequested)->and($project->review_note)->toBe('Narrow the scope to one campus.')
        ->and($project->status->isEditable())->toBeTrue();

    $student = $this->team->activeMembers()->first()->user;
    $this->actingAs($student);
    gql('{ project { status reviewNote canEdit } }')->assertJsonPath('data.project.reviewNote', 'Narrow the scope to one campus.')->assertJsonPath('data.project.canEdit', true);
});

test('resubmitting clears the note and puts the proposal back in the advisers queue', function () {
    $service = app(ProjectService::class);
    $pm = $this->team->activeMembers()->where('role', TeamRole::ProjectManager->value)->first()->user;
    $this->project->update(['status' => ProjectStatus::Proposed, 'title' => 'T', 'category' => 'web', 'scope' => 's', 'limitations' => 'l', 'plan' => 'p']);
    $service->requestRevision($this->project, $this->adviser, 'Please fix the plan.');

    $service->submit($this->project->fresh(), $pm);

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Proposed)->and($this->project->fresh()->review_note)->toBeNull();
});

test('only the teams adviser can decide, and only on a submitted proposal', function () {
    $this->project->update(['status' => ProjectStatus::Proposed]);

    $this->actingAs($this->other)->post(route('projects.decide', $this->team), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($this->coordinator)->post(route('projects.decide', $this->team), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($this->member->user)->post(route('projects.decide', $this->team), ['decision' => 'approve'])->assertForbidden();
    expect($this->project->fresh()->status)->toBe(ProjectStatus::Proposed);

    $this->project->update(['status' => ProjectStatus::Draft]);
    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'approve'])->assertSessionHasErrors('decision');
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertDontSee('Your decision');
});

test('the student sees the decision on the proposal page data', function () {
    $this->project->update(['status' => ProjectStatus::Proposed]);
    app(ProjectService::class)->approve($this->project, $this->adviser);

    $this->actingAs($this->member->user);
    gql('{ project { status statusLabel canEdit } }')->assertJsonPath('data.project.statusLabel', 'Approved by adviser')->assertJsonPath('data.project.canEdit', false);
});

// ---- consultations ------------------------------------------------------------------------------------

test('the adviser logs a consultation and the monthly count goes up', function () {
    $this->actingAs($this->adviser)->get(route('consultations.index'))->assertOk()->assertSee('0 of 2 this month')->assertSee($this->team->alias);

    $members = $this->team->activeMembers()->pluck('id')->take(2)->all();
    $this->actingAs($this->adviser)->post(route('consultations.store', $this->team), ['held_on' => now()->toDateString(), 'notes' => 'Reviewed the schema.', 'attendees' => $members])
        ->assertRedirect()->assertSessionHas('status');

    $c = Consultation::sole();
    expect($c->adviser_id)->toBe($this->adviser->id)->and($c->attendee_ids)->toHaveCount(2);
    expect(Event::where('type', 'consultation.logged')->count())->toBe(1);
    $this->actingAs($this->adviser)->get(route('consultations.index'))->assertSee('1 of 2 this month')->assertSee('Reviewed the schema.')->assertSee('2 of 3 present');
});

test('two consultations meet the monthly minimum', function () {
    foreach ([1, 2] as $i) {
        $this->actingAs($this->adviser)->post(route('consultations.store', $this->team), ['held_on' => now()->toDateString(), 'notes' => "Meeting $i"]);
    }

    $this->actingAs($this->adviser)->get('/dashboard')->assertDontSee('consultations this month');
    $this->actingAs($this->adviser)->get(route('consultations.index'))->assertSee('2 of 2 this month');
});

test('consultations are validated and limited to the advisers own teams', function () {
    $this->actingAs($this->adviser)->post(route('consultations.store', $this->team), ['held_on' => now()->addDay()->toDateString(), 'notes' => 'future'])->assertSessionHasErrors('held_on');
    $this->actingAs($this->adviser)->post(route('consultations.store', $this->team), ['held_on' => now()->toDateString(), 'notes' => ''])->assertSessionHasErrors('notes');
    $this->actingAs($this->other)->post(route('consultations.store', $this->team), ['held_on' => now()->toDateString(), 'notes' => 'not mine'])->assertForbidden();
    $this->actingAs($this->coordinator)->get(route('consultations.index'))->assertForbidden();
    $this->actingAs($this->member->user)->get(route('consultations.index'))->assertForbidden();

    expect(Consultation::count())->toBe(0);
});

test('attendees from another team are ignored', function () {
    $stranger = teamWith($this->term, 1)->activeMembers()->first();

    $this->actingAs($this->adviser)->post(route('consultations.store', $this->team), ['held_on' => now()->toDateString(), 'notes' => 'Meeting', 'attendees' => [$stranger->id, $this->member->id]]);

    expect(Consultation::sole()->attendee_ids)->toBe([$this->member->id]);
});

// ---- journals -----------------------------------------------------------------------------------------

test('the adviser reads the journals of their teams only and acknowledges them', function () {
    $mine = Journal::create(['team_member_id' => $this->member->id, 'week_of' => now()->startOfWeek(), 'body' => 'Wrote **the schema** this week.', 'hours' => 4]);
    $otherTeam = teamWith($this->term, 1);
    Journal::create(['team_member_id' => $otherTeam->activeMembers()->first()->id, 'week_of' => now()->startOfWeek(), 'body' => 'A secret entry elsewhere.', 'hours' => 1]);

    $this->actingAs($this->adviser)->get(route('journals.index'))
        ->assertOk()->assertSee('<strong>the schema</strong>', false)->assertDontSee('A secret entry elsewhere.')->assertSee('1 to acknowledge')->assertSee('Acknowledge');

    $this->actingAs($this->adviser)->post(route('journals.acknowledge', $mine))->assertRedirect();
    expect($mine->fresh()->isLocked())->toBeTrue();
    expect(Event::where('type', 'journal.acknowledged')->count())->toBe(1);

    $this->actingAs($this->adviser)->get(route('journals.index'))->assertSee('All acknowledged')->assertSee('Acknowledged');
    $this->actingAs($this->adviser)->get(route('journals.index', ['pending' => 1]))->assertSee('Nothing to acknowledge.');
});

test('an acknowledged journal entry can no longer be changed by the student', function () {
    $entry = Journal::create(['team_member_id' => $this->member->id, 'week_of' => now()->startOfWeek(), 'body' => 'Original text here.', 'hours' => 2]);
    $this->actingAs($this->adviser)->post(route('journals.acknowledge', $entry));

    $this->actingAs($this->member->user);
    gql('mutation($w: Date!) { saveJournal(weekOf: $w, body: "Changed after the fact.", hours: 9) { id } }', ['w' => now()->startOfWeek()->toDateString()])
        ->assertJsonPath('errors.0.message', 'Your adviser already acknowledged this entry, so it can no longer be changed.');
});

test('other advisers and others cannot read or acknowledge', function () {
    $entry = Journal::create(['team_member_id' => $this->member->id, 'week_of' => now()->startOfWeek(), 'body' => 'Private-ish entry.', 'hours' => 2]);

    $this->actingAs($this->other)->post(route('journals.acknowledge', $entry))->assertForbidden();
    $this->actingAs($this->other)->get(route('journals.index'))->assertOk()->assertDontSee('Private-ish entry.');
    $this->actingAs($this->coordinator)->get(route('journals.index'))->assertForbidden();
    $this->actingAs($this->member->user)->post(route('journals.acknowledge', $entry))->assertForbidden();
    expect($entry->fresh()->isLocked())->toBeFalse();
});

test('an adviser can approve a proposal with a comment the team can read', function () {
    $this->project->update(['status' => ProjectStatus::Proposed]);

    $this->actingAs($this->adviser)->post(route('projects.decide', $this->team), ['decision' => 'approve', 'note' => 'Good title. Proceed.'])->assertRedirect();

    $project = $this->project->fresh();
    expect($project->status)->toBe(ProjectStatus::ApprovedByAdviser)->and($project->review_note)->toBe('Good title. Proceed.');
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertSee('Approved with a comment')->assertSee('Good title. Proceed.');
});

test('the adviser reads the journals inside the project page', function () {
    $member = $this->team->activeMembers()->first();
    Journal::create(['team_member_id' => $member->id, 'week_of' => now()->startOfWeek()->toDateString(), 'hours' => 4, 'body' => 'Built the queue screen.']);

    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk()->assertSee('Built the queue screen.')->assertSee('Acknowledge');
});
