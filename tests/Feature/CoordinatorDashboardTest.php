<?php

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
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('No teams yet.')->assertSee('No files uploaded yet.');
});

test('the dashboard says how many teams still lack an adviser and links to the coordinator jobs', function () {
    teamWith($this->term, 3);
    $waiting = teamWith($this->term, 3);
    $project = app(ProjectService::class)->forTeam($waiting);
    ProjectStaff::create(['project_id' => $project->id, 'user_id' => User::factory()->faculty()->create()->id, 'type' => 'adviser']);

    $this->actingAs($this->coordinator)->get('/dashboard')
        ->assertSee('still without an adviser')->assertSee('Assign advisers')->assertSee('Without an adviser')
        ->assertDontSee('Needs you')->assertDontSee('Activity')
        ->assertSee('To do')->assertSee('Upcoming defenses')->assertSee('Where the teams are')->assertSee('Files uploaded, last 14 days')->assertSee('Defenses, planned vs done')->assertDontSee('@if');
});

test('numbers, pipeline, and uploads come from real data', function () {
    $team = teamWith($this->term, 3);
    $this->actingAs($team->activeMembers()->first()->user);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('manuscript.pdf', '%PDF-1.4 x'));

    $this->actingAs($this->coordinator)->get('/dashboard')
        ->assertSee('Files this week')->assertSee('manuscript.pdf')->assertSee('Download')->assertSee('Complete Proposal Manuscript')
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
