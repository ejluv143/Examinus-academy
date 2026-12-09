<?php

use App\Models\Defense;
use App\Models\Term;
use App\Models\User;
use App\Services\ProjectService;

beforeEach(function () {
    $this->cap = openTerm();
    $this->sys = Term::create(['school_year' => '2026-2027', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2026–2027 • Term 1', 'is_current' => true]);
    $this->team = teamWith($this->cap, 3);
    $this->defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_database', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
});

test('a dry run lists the move and changes nothing', function () {
    $this->artisan('academy:move-teams', ['term' => $this->sys->id, 'aliases' => [$this->team->alias], '--dry-run' => true])
        ->expectsOutputToContain($this->team->alias)->assertSuccessful();

    expect($this->team->fresh()->term_id)->toBe($this->cap->id);
});

test('moving a team takes its project and defenses with it', function () {
    $project = app(ProjectService::class)->forTeam($this->team);

    $this->artisan('academy:move-teams', ['term' => $this->sys->id, 'aliases' => [$this->team->alias]])->assertSuccessful();

    expect($this->team->fresh()->term_id)->toBe($this->sys->id)
        ->and($project->fresh()->term_id)->toBe($this->sys->id)
        ->and($this->defense->fresh()->term_id)->toBe($this->sys->id);
    $coordinator = User::factory()->coordinator()->create();
    $this->actingAs($coordinator)->withSession(['viewing_term_id' => $this->sys->id])->get('/projects')->assertOk()->assertSee($this->team->alias);
});

test('it refuses an unknown team, a missing term, or a name already used in the target term', function () {
    $this->artisan('academy:move-teams', ['term' => $this->sys->id, 'aliases' => ['No Such Team']])->assertFailed();
    $this->artisan('academy:move-teams', ['term' => 9999, 'aliases' => [$this->team->alias]])->assertFailed();

    $clash = teamWith($this->sys, 1);
    $clash->forceFill(['alias' => $this->team->alias])->save();
    $this->artisan('academy:move-teams', ['term' => $this->sys->id, 'aliases' => [$this->team->alias]])->assertFailed();
    expect($this->team->fresh()->term_id)->toBe($this->cap->id);
});
