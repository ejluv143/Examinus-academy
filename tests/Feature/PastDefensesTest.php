<?php

use App\Models\Defense;
use App\Models\User;
use App\Services\PanelService;

beforeEach(function () {
    $this->term = openTerm();
    $this->coordinator = User::factory()->coordinator()->create();
    $this->upcoming = Defense::create(['team_id' => teamWith($this->term, 3)->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    $this->past = Defense::create(['team_id' => teamWith($this->term, 3)->id, 'kind' => 'proposal', 'scheduled_at' => now()->subDays(3), 'venue' => 'Hall B']);
    $panel = app(PanelService::class);
    foreach ([$this->upcoming, $this->past] as $d) {
        $panel->assign($d, User::factory()->faculty()->create(), 'chair', $this->coordinator);
    }
});

test('a defense counts as past once its slot is over', function () {
    expect($this->past->hasPassed())->toBeTrue()->and($this->upcoming->hasPassed())->toBeFalse();
    $running = Defense::create(['kind' => 'proposal', 'scheduled_at' => now()->subMinutes(30), 'venue' => 'Hall C', 'term_id' => $this->term->id]);
    expect($running->hasPassed())->toBeFalse();
});

test('panel assignments keep past defenses apart, after the active ones', function () {
    $html = $this->actingAs($this->coordinator)->get('/panel-assignments')->assertOk()->assertSee('1 past defense')->assertSee('Show past defenses')->getContent();

    expect(strpos($html, 'Hall A'))->toBeLessThan(strpos($html, 'Hall B'));
    expect(Defense::count())->toBe(2);
});

test('evaluations keep past defenses apart and nothing is removed', function () {
    $panelist = $this->past->panel()->first()->user;
    $this->actingAs($this->coordinator)->get('/evaluations')->assertOk()->assertSee('1 past defense');
    expect($this->past->fresh())->not->toBeNull()->and($this->past->fresh()->deleted_at)->toBeNull();
});

test('with no past defenses there is no past section', function () {
    $this->past->forceDelete();
    $this->actingAs($this->coordinator)->get('/panel-assignments')->assertOk()->assertDontSee('Show past defenses');
});

test('a panelist keeps a team whose defense passed under past defenses, and sees the others as usual', function () {
    $panelist = User::factory()->faculty()->create();
    $panel = app(PanelService::class);
    $panel->assign($this->upcoming, $panelist, 'member', $this->coordinator);
    $panel->assign($this->past, $panelist, 'member', $this->coordinator);

    $this->actingAs($panelist)->withSession(['faculty_mode' => 'panel']);
    $html = $this->get('/projects')->assertOk()->assertSee('whose defense date has passed')->assertSee('Show past defenses')->getContent();
    expect($html)->toContain('(showPast || true)')->and($html)->toContain('(showPast || false)');

    $this->get('/dashboard')->assertOk()->assertSee('1 past defense archived');
});

test('a coordinator still sees every team on the projects list', function () {
    $this->actingAs($this->coordinator)->get('/projects')->assertOk()->assertDontSee('whose defense date has passed');
});
