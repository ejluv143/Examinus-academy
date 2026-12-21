<?php

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\GradingService;
use App\Services\PanelService;
use App\Services\ProjectService;

/** A final defense with no adviser on the team, so nothing here depends on one. */
beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall A']);
    $this->panels = app(PanelService::class);
});

test('up to ten people can be invited to a panel and the eleventh is refused', function () {
    $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'chair', $this->coordinator);
    foreach (range(1, 9) as $i) {
        $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'member', $this->coordinator);
    }

    expect($this->defense->panel()->count())->toBe(10)
        ->and(fn () => $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'member', $this->coordinator))->toThrow(RuleViolation::class, 'at most 10');
});

test('a chair and two members complete the panel, and more members keep it complete', function () {
    $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'chair', $this->coordinator);
    foreach (range(1, 3) as $i) {
        $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'member', $this->coordinator);
        expect($this->defense->fresh()->isPanelComplete())->toBe($i >= 2);
    }
});

test('a defense with a big panel opens on the calendar with all its seats', function () {
    $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'chair', $this->coordinator);
    foreach (range(1, 2) as $i) {
        $this->panels->assign($this->defense, User::factory()->faculty()->create(), 'member', $this->coordinator);
    }

    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->assertViewHas('events', fn ($e) => collect($e)->contains(fn ($x) => ($x['extendedProps']['edit']['url'] ?? null) === route('panels.edit', $this->defense)));
});

test('every invited member scores, and the verdict waits for all of them', function () {
    $svc = app(GradingService::class);
    $panel = collect(['chair', 'member', 'member', 'member'])->map(function ($role) {
        $user = User::factory()->faculty()->create();
        $this->panels->assign($this->defense, $user, $role, $this->coordinator);

        return $user;
    });
    $ids = $this->team->activeMembers()->pluck('id');
    $scores = ['output' => 50, 'oral' => $ids->mapWithKeys(fn ($id) => [$id => 15])->all(), 'skills' => $ids->mapWithKeys(fn ($id) => [$id => 15])->all()];

    foreach ($panel->take(3) as $user) {
        $svc->save($this->defense, $user, $scores);
    }
    expect($svc->summary($this->defense)['ready'])->toBeFalse()->and($svc->summary($this->defense)['missing'][0])->toContain('3 of 4 panelists');

    $svc->save($this->defense, $panel[3], $scores);
    $summary = $svc->summary($this->defense);
    expect($summary['ready'])->toBeTrue()->and($summary['students'][0]['total'])->toBe(80.0)->and($summary['students'][0]['verdict'])->toBe('Accepted');
});

test('the approval sheet works without an adviser and gives each extra member a line', function () {
    foreach (['chair', 'member', 'member', 'member', 'member'] as $role) {
        $this->panels->assign($this->defense, User::factory()->faculty()->create(), $role, $this->coordinator);
    }

    $keys = collect(app(ApprovalService::class)->chain($this->defense->fresh()))->pluck('key')->all();

    expect($keys)->toBe(['itso_manager', 'research_facilitator', 'panel_chair', 'panel_member_1', 'panel_member_2', 'panel_member_3', 'panel_member_4', 'program_head']);
});

test('the final defense evaluation form opens with the defense details and also opens for a proposal', function () {
    $this->actingAs($this->coordinator)->get(route('evaluations.form', $this->defense))->assertOk()
        ->assertSee('EVALUATION FOR CAPSTONE FINAL DEFENSE')->assertSee('Hall A')->assertSee($this->team->activeMembers()->first()->user->name)
        ->assertSee('Formula for 60% Contribution')->assertSee('NOT ACCEPTED')->assertSee('Below 65');

    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDay(), 'venue' => 'Hall B']);
    $this->actingAs($this->coordinator)->get(route('evaluations.form', $proposal))->assertOk()->assertSee('EVALUATION FOR CAPSTONE PROPOSAL DEFENSE');
    auth()->logout();
    $this->get(route('evaluations.form', $this->defense))->assertRedirect('/login');
});

test('the adviser can also sit on their own team\'s panel and keeps both sets of score parts and both signature lines', function () {
    legacyProposalParts();
    $adviser = User::factory()->faculty()->create(['name' => 'Dr. Both']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall P']);

    $this->panels->assign($proposal, $adviser, 'chair', $this->coordinator);

    expect(app(GradingService::class)->partsFor($proposal, $adviser))->toBe(['manuscript', 'adviser', 'peer'])
        ->and(collect(app(ApprovalService::class)->chain($proposal->fresh()))->whereIn('key', ['adviser', 'panel_chair'])->pluck('name')->all())->toBe(['Dr. Both', 'Dr. Both']);
});
