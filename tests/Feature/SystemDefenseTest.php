<?php

use App\Models\Defense;
use App\Models\ProjectRubric;
use App\Models\Term;
use App\Models\User;
use App\Services\GradingService;
use App\Services\PanelService;

function systemPanel(Defense $defense, $coordinator): array
{
    $service = app(PanelService::class);
    $users = [User::factory()->faculty()->create(), User::factory()->faculty()->create(), User::factory()->faculty()->create()];
    $service->assign($defense, $users[0], 'chair', $coordinator);
    $service->assign($defense, $users[1], 'member', $coordinator);
    $service->assign($defense, $users[2], 'member', $coordinator);

    return $users;
}

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
});

test('a system defense can only be scheduled once its rubric is switched on', function () {
    $sys = Term::create(['school_year' => '2034-2035', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2034–2035 • Term 1', 'is_current' => false]);
    $when = now()->addDays(3)->format('Y-m-d\TH:i');
    $data = ['kind' => 'system_database', 'scheduled_at' => $when, 'venue' => 'Lab 1'];
    $this->actingAs($this->coordinator)->withSession(['viewing_term_id' => $sys->id]);

    $this->post('/panel-assignments', $data)->assertSessionHasErrors('kind');
    expect(Defense::count())->toBe(0);

    ProjectRubric::create(['key' => 'database', 'enabled' => true]);
    $this->post('/panel-assignments', $data)->assertSessionDoesntHaveErrors();
    expect(Defense::where('kind', 'system_database')->count())->toBe(1);
    expect(Defense::first()->kindLabel())->toBe('System defense · Database Design and Development');
});

test('a team can have a proposal, a final and a system defense in the same term', function () {
    ProjectRubric::create(['key' => 'api', 'enabled' => true]);
    foreach (['proposal', 'final', 'system_api'] as $i => $kind) {
        Defense::create(['team_id' => $this->team->id, 'kind' => $kind, 'scheduled_at' => now()->addDays($i + 1), 'venue' => 'Hall']);
    }
    expect(Defense::where('team_id', $this->team->id)->count())->toBe(3);
    $this->actingAs($this->coordinator)->get('/panel-assignments')->assertOk()->assertSee('System defense · API Development and Integration');
});

test('a system defense is scored on the rubric criteria and totals 100', function () {
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_database', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $panel = systemPanel($defense, $this->coordinator);
    $grading = app(GradingService::class);

    $profile = $grading->profile('system_database');
    expect($profile['parts'][0]['max'])->toBe(100)->and(collect($profile['parts'][0]['items'])->sum('max'))->toBe(100)->and($profile['parts'][0]['items'])->toHaveCount(8);

    $full = collect($profile['parts'][0]['items'])->mapWithKeys(fn ($i) => [$i['key'] => $i['max']])->all();
    foreach ($panel as $user) {
        $grading->save($defense, $user, ['rubric' => $full]);
    }
    $summary = $grading->summary($defense);
    expect($summary['ready'])->toBeTrue();
    $grading->issue($defense->fresh(), $panel[0]);

    expect($defense->fresh()->grades()->count())->toBe(3)->and($defense->grades()->first()->total)->toEqual(100.0)->and($defense->grades()->first()->verdict)->toBe('Accepted');
    $this->actingAs($panel[0])->get('/evaluations')->assertOk()->assertSee('System defense');
});

test('system defenses stay out of the capstone approval sheets', function () {
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_api', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $panel = systemPanel($defense, $this->coordinator);
    $grading = app(GradingService::class);
    $full = collect($grading->profile('system_api')['parts'][0]['items'])->mapWithKeys(fn ($i) => [$i['key'] => $i['max']])->all();
    foreach ($panel as $user) {
        $grading->save($defense, $user, ['rubric' => $full]);
    }
    $grading->issue($defense->fresh(), $panel[0]);

    $this->actingAs($this->coordinator)->get('/approvals')->assertOk()->assertDontSee('System defense');
});

test('a system defense uses the paper form layout, without the capstone print link', function () {
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_architecture', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $panel = systemPanel($defense, $this->coordinator);

    $this->actingAs($panel[0])->get(route('evaluations.show', $defense))->assertOk()
        ->assertSee('EVALUATION FOR SYSTEM DEFENSE')->assertSee('System Architecture Diagram and Completeness')->assertSee('GRAND TOTAL SCORE')
        ->assertDontSee('EVALUATION FOR CAPSTONE FINAL DEFENSE');
    $this->actingAs($panel[0])->get(route('evaluations.form', $defense))->assertNotFound();
});

test('the term page shows the current system defense term and its defenses', function () {
    $sys = Term::create(['school_year' => '2035-2036', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2035–2036 • Term 1', 'is_current' => false]);
    $sys->makeCurrent();
    Defense::create(['term_id' => $sys->id, 'kind' => 'system_api', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $boss = User::factory()->superAdmin()->create();
    $this->actingAs($boss)->get('/super-admin/terms')->assertOk()->assertSee('Current system defense term')->assertSee('1 defense');
    $this->actingAs($this->coordinator)->withSession(['viewing_term_id' => $sys->id])->get('/panel-assignments')->assertOk()->assertSee('System defense')->assertSee('(switched off)');
});

test('a system defense term is its own term with its own teams and current marker', function () {
    $sys = Term::create(['school_year' => $this->term->school_year, 'semester' => $this->term->semester, 'track' => 'system', 'label' => $this->term->label, 'is_current' => false]);
    $sys->makeCurrent();

    // Making the system term current leaves the capstone term current too: each track has its own.
    expect(Term::current()->id)->toBe($this->term->id)->and(Term::currentFor('system')->id)->toBe($sys->id);
    expect($sys->fullLabel())->toContain('System Defense');

    $boss = User::factory()->superAdmin()->create();
    // 2029-2030 is a year the term factory (2030 and later) never picks, so it cannot collide with $this->term.
    $this->actingAs($boss)->post('/super-admin/terms', ['school_year' => '2029-2030', 'semester' => 1, 'track' => 'system'])->assertSessionDoesntHaveErrors();
    expect(Term::where('school_year', '2029-2030')->first()->track)->toBe('system');
    $this->post('/super-admin/terms', ['school_year' => '2029-2030', 'semester' => 1, 'track' => 'system'])->assertSessionHasErrors('semester');
    $this->post('/super-admin/terms', ['school_year' => '2029-2030', 'semester' => 1, 'track' => 'capstone'])->assertSessionDoesntHaveErrors();
});

test('a system term schedules system defenses only and a capstone term takes the capstone ones plus system', function () {
    ProjectRubric::create(['key' => 'database', 'enabled' => true]);
    $sys = Term::create(['school_year' => '2032-2033', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2032–2033 • Term 1', 'is_current' => false]);
    $when = now()->addDays(3)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->withSession(['viewing_term_id' => $sys->id]);
    $this->post('/panel-assignments', ['kind' => 'final', 'scheduled_at' => $when, 'venue' => 'A'])->assertSessionHasErrors('kind');
    $this->post('/panel-assignments', ['kind' => 'system_database', 'scheduled_at' => $when, 'venue' => 'A'])->assertSessionDoesntHaveErrors();
    expect(Defense::where('kind', 'system_database')->first()->term_id)->toBe($sys->id);

    // A capstone term takes its own two defenses and also a system defense, for a team already registered there.
    $this->withSession(['viewing_term_id' => $this->term->id]);
    $this->post('/panel-assignments', ['kind' => 'system_database', 'scheduled_at' => $when, 'venue' => 'B'])->assertSessionDoesntHaveErrors();
    expect(Defense::where('kind', 'system_database')->where('term_id', $this->term->id)->exists())->toBeTrue();
});

test('the term picker lists the system defense term and the banner names it', function () {
    $sys = Term::create(['school_year' => '2033-2034', 'semester' => 2, 'track' => 'system', 'label' => 'AY 2033–2034 • Term 2', 'is_current' => false]);
    $this->actingAs($this->coordinator)->withSession(['viewing_term_id' => $sys->id])->get('/dashboard')->assertOk()->assertSee('AY 2033–2034 • Term 2 · System Defense');
});

test('a panelist types a score for every criterion right on the form, and the team gets one total', function () {
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_database', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $panel = systemPanel($defense, $this->coordinator);

    $html = $this->actingAs($panel[0])->get(route('evaluations.show', $defense))->assertOk()->getContent();
    expect(substr_count($html, 'name="scores[rubric]['))->toBe(8)->and($html)->toContain('<form method="POST" action="'.route('evaluations.save', $defense));

    $scores = ['c1' => 15, 'c2' => 10, 'c3' => 15, 'c4' => 15, 'c5' => 10, 'c6' => 10, 'c7' => 10, 'c8' => 15];
    $this->actingAs($panel[0])->post(route('evaluations.save', $defense), ['scores' => ['rubric' => $scores]])->assertSessionHasNoErrors();
    $this->actingAs($panel[0])->get(route('evaluations.show', $defense))->assertOk()->assertSee('value="15"', false);
});

test('a coordinator can turn a scheduled capstone proposal into a system defense until scoring starts', function () {
    ProjectRubric::create(['key' => 'database', 'enabled' => true]);
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $when = now()->addDays(3)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->put(route('panels.update', $defense), ['scheduled_at' => $when, 'venue' => 'Lab', 'kind' => 'system_database'])->assertSessionDoesntHaveErrors();
    expect($defense->fresh()->kind)->toBe('system_database');

    $this->put(route('panels.update', $defense), ['scheduled_at' => $when, 'venue' => 'Lab', 'kind' => 'system_nonsense'])->assertSessionHasErrors('panel');
    expect($defense->fresh()->kind)->toBe('system_database');

    $panel = systemPanel($defense, $this->coordinator);
    app(GradingService::class)->save($defense, $panel[0], ['rubric' => ['c1' => 10]]);
    $this->put(route('panels.update', $defense), ['scheduled_at' => $when, 'venue' => 'Lab', 'kind' => 'proposal'])->assertSessionHasErrors('panel');
    expect($defense->fresh()->kind)->toBe('system_database');
});

test('one combined system defense holds every rubric on one sheet and gives the team a single average score', function () {
    foreach (['database', 'api', 'architecture', 'application'] as $key) {
        ProjectRubric::create(['key' => $key, 'enabled' => true]);
    }
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_combined', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $panel = systemPanel($defense, $this->coordinator);
    $grading = app(GradingService::class);

    $parts = $grading->profile('system_combined')['parts'];
    expect($parts)->toHaveCount(4)->and((float) collect($parts)->sum('max'))->toBe(100.0);

    $html = $this->actingAs($panel[0])->get(route('evaluations.show', $defense))->assertOk()
        ->assertSee('ERD accuracy and completeness')->assertSee('API Endpoint and consistency')
        ->assertSee('System Architecture Diagram and Completeness')->assertSee('Application Planning And Requirements Analysis')->getContent();
    expect(substr_count($html, 'data-pts'))->toBeGreaterThanOrEqual(33);

    $full = fn ($part) => collect($part['items'])->mapWithKeys(fn ($i) => [$i['key'] => $i['max']])->all();
    $half = fn ($part) => collect($part['items'])->mapWithKeys(fn ($i) => [$i['key'] => $i['max'] / 2])->all();
    foreach ($panel as $user) {
        $grading->save($defense, $user, collect($parts)->mapWithKeys(fn ($p, $i) => [$p['key'] => $i < 2 ? $full($p) : $half($p)])->all());
    }

    // Two rubrics at 100 and two at 50 make an average of 75 for the whole team.
    $row = $grading->summary($defense->fresh())['students'][0];
    expect((float) $row['total'])->toBe(75.0);
});

test('the score box on the system sheet stops at the criterion weight, and the server refuses more', function () {
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'system_database', 'scheduled_at' => now()->addDays(2), 'venue' => 'Lab']);
    $panel = systemPanel($defense, $this->coordinator);

    $html = $this->actingAs($panel[0])->get(route('evaluations.show', $defense))->assertOk()->getContent();
    expect($html)->toContain('> 15) { $el.value = 15; }')->and($html)->toContain('max="15"');

    $this->actingAs($panel[0])->post(route('evaluations.save', $defense), ['scores' => ['rubric' => ['c1' => 16]]])->assertSessionHasErrors();
});
