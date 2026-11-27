<?php

use App\Enums\ProjectStatus;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->coordinator = User::factory()->coordinator()->create(['name' => 'Cora Ordinator']);
});

test('the dashboard is real: no sample data and no fake numbers', function () {
    $this->actingAs($this->coordinator)->get('/dashboard')
        ->assertOk()->assertSee('Capstone Coordinator Dashboard')->assertSee('Cora')
        ->assertDontSee('Sample data')->assertDontSee('vs last term')->assertDontSee('New project')->assertDontSee('turnaround');
});

test('an empty term says so honestly', function () {
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Nothing needs you right now')->assertSee('Teams appear here as students create them.')->assertSee('No files uploaded yet.');
});

test('teams without an adviser or with a waiting proposal need the coordinator', function () {
    $noAdviser = teamWith($this->term, 3);
    $waiting = teamWith($this->term, 3);
    $adviser = User::factory()->faculty()->create();
    $project = app(ProjectService::class)->forTeam($waiting);
    $project->update(['status' => ProjectStatus::Proposed, 'title' => 'Waiting Proposal']);
    ProjectStaff::create(['project_id' => $project->id, 'user_id' => $adviser->id, 'type' => 'adviser']);

    $this->actingAs($this->coordinator)->get('/dashboard')
        ->assertSee('No adviser yet')->assertSee($noAdviser->alias)->assertSee('Assign adviser')
        ->assertSee('Proposal submitted, waiting for the adviser')->assertSee('Waiting Proposal')
        ->assertSee('Assign advisers')->assertSee('Without an adviser');
});

test('a small draft team is told how many members it still needs', function () {
    teamWith($this->term, 2);

    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Needs 1 more member before it can propose');
});

test('numbers, pipeline, uploads and activity come from real data', function () {
    $team = teamWith($this->term, 3);
    $this->actingAs($team->activeMembers()->first()->user);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('manuscript.pdf', '%PDF-1.4 x'));

    $this->actingAs($this->coordinator)->get('/dashboard')
        ->assertSee('Files this week')->assertSee('manuscript.pdf')->assertSee('Download')->assertSee('uploaded a file')->assertSee('D4, version 1')
        ->assertSee('Pipeline')->assertSee('Draft');
});

test('an adviser gets their own dashboard instead of the coordinator one', function () {
    $mine = teamWith($this->term, 3);
    $other = teamWith($this->term, 3);
    $adviser = User::factory()->faculty()->create();
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($mine)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);

    $this->actingAs($adviser)->get('/dashboard')
        ->assertOk()->assertSee('Adviser Dashboard')->assertSee('Teams you advise')->assertSee($mine->alias)
        ->assertDontSee('Capstone Coordinator Dashboard')->assertDontSee('Assign advisers')->assertDontSee($other->alias);
});
