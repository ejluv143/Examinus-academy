<?php

use App\Models\Defense;
use App\Models\ProjectRubric;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;

function scheduleDefense($team, ?string $at = null, string $venue = 'Hall A', string $kind = 'proposal'): Defense
{
    return Defense::create(['team_id' => $team->id, 'kind' => $kind, 'scheduled_at' => $at ?? now()->addDays(10)->setTime(14, 0), 'venue' => $venue]);
}

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
});

test('guests are sent to login and students are refused', function () {
    $this->get('/defense-schedules')->assertRedirect('/login');
    $this->actingAs($this->team->activeMembers()->first()->user)->get('/defense-schedules')->assertForbidden();
});

test('an empty term says so and the coordinator is pointed to scheduling', function () {
    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->assertSee('Create')->assertSee('Teams to schedule');
});

test('the coordinator sees every defense of the term on the calendar and in the list', function () {
    $other = teamWith($this->term, 3);
    $mine = scheduleDefense($this->team);
    scheduleDefense($other, now()->addDays(12)->setTime(9, 30), 'Lab 402', 'final');

    $response = $this->actingAs($this->coordinator)->get('/defense-schedules')
        ->assertOk()->assertSeeText('Defense schedule')->assertSee('Coming up')->assertSee('Team '.$this->team->alias)->assertSee('Team '.$other->alias)
        ->assertSee('Lab 402')->assertSee('Final defense')->assertSee('Teams to schedule')->assertDontSee('Sample data');

    $events = $response->viewData('events');
    expect($events)->toHaveCount(2)->and($events[0]['id'])->toBe((string) $mine->id)
        ->and($events[0]['end'])->toBe($mine->scheduled_at->copy()->addMinutes(90)->format('Y-m-d\TH:i:s'))
        ->and($events[0]['extendedProps']['edit']['url'])->toBe(route('panels.edit', $mine));
});

test('calendar colors show whether the panel is complete or the defense is past', function () {
    $service = app(PanelService::class);
    $done = scheduleDefense($this->team, now()->addDays(3)->setTime(9, 0), 'Hall B');
    foreach ([['A', 'chair'], ['B', 'member'], ['C', 'member']] as [$n, $role]) {
        $service->assign($done, User::factory()->faculty()->create(['name' => $n]), $role, $this->coordinator);
    }
    $open = scheduleDefense(teamWith($this->term, 3), now()->addDays(4)->setTime(9, 0), 'Hall C');
    $past = scheduleDefense(teamWith($this->term, 3), now()->subDays(2)->setTime(9, 0), 'Hall D');

    $events = collect($this->actingAs($this->coordinator)->get('/defense-schedules')->viewData('events'))->keyBy('id');

    expect($events[(string) $done->id]['color'])->toBe('#2563eb')->and($events[(string) $done->id]['extendedProps']['complete'])->toBeTrue()
        ->and($events[(string) $open->id]['color'])->toBe('#b45309')
        ->and($events[(string) $past->id]['color'])->toBe('#737686')->and($events[(string) $past->id]['extendedProps']['past'])->toBeTrue();
});

test('an incomplete panel within two weeks is flagged for attention', function () {
    scheduleDefense($this->team, now()->addDays(5)->setTime(10, 0));
    scheduleDefense(teamWith($this->term, 3), now()->addDays(30)->setTime(10, 0), 'Far away');

    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertSee('Panel still incomplete within two weeks')->assertSee('Complete the panel');
    $attention = $this->actingAs($this->coordinator)->get('/defense-schedules')->viewData('attention');
    expect($attention)->toHaveCount(1);
});

test('an adviser sees the defenses of their teams, and in panel mode the panels they sit on', function () {
    $mine = scheduleDefense($this->team);
    $theirs = teamWith($this->term, 3);
    scheduleDefense($theirs, now()->addDays(11)->setTime(9, 0), 'Hidden Room');
    $paneled = teamWith($this->term, 3);
    $onPanel = scheduleDefense($paneled, now()->addDays(13)->setTime(9, 0), 'Panel Room');
    app(PanelService::class)->assign($onPanel, $this->adviser, 'member', $this->coordinator);

    $response = $this->actingAs($this->adviser)->get('/defense-schedules')
        ->assertOk()->assertSee('Team '.$this->team->alias)->assertDontSee('Panel Room')->assertDontSee('Hidden Room')->assertDontSee('Panels and scheduling');
    expect(collect($response->viewData('events')))->toHaveCount(1);

    $response = $this->actingAs($this->adviser)->withSession(['faculty_mode' => 'panel'])->get('/defense-schedules')
        ->assertOk()->assertSee('Panel Room')->assertDontSee('Hidden Room');
    $events = collect($response->viewData('events'));
    expect($events)->toHaveCount(1)->and($events->pluck('extendedProps.url')->filter()->all())->toBe([])
        ->and($events->firstWhere('id', (string) $onPanel->id)['extendedProps']['panel'][0]['me'])->toBeTrue();
});

test('the adviser menu has a Defense Schedule entry', function () {
    $this->actingAs($this->adviser)->get('/dashboard')->assertSee('Defense Schedule');
});

test('a venue can be used by more than one defense at the same time', function () {
    scheduleDefense($this->team, now()->addDays(10)->setTime(14, 0), 'Hall A');
    $other = teamWith($this->term, 3);
    $service = app(PanelService::class);

    $service->schedule($other, 'proposal', now()->addDays(10)->setTime(14, 0), 'Hall A', $this->coordinator);
    $b = scheduleDefense(teamWith($this->term, 3), now()->addDays(10)->setTime(9, 0), 'Hall A');
    $this->actingAs($this->coordinator)->put(route('panels.update', $b), ['scheduled_at' => now()->addDays(10)->setTime(14, 30)->format('Y-m-d\TH:i'), 'venue' => 'Hall A'])->assertSessionDoesntHaveErrors('panel');

    expect(Defense::count())->toBe(3)->and($b->fresh()->scheduled_at->format('H:i'))->toBe('14:30');
});

test('a student sees their own defense and panel on the dashboard', function () {
    $d = scheduleDefense($this->team, now()->addDays(10)->setTime(14, 0), 'Hall A', 'final');
    app(PanelService::class)->assign($d, User::factory()->faculty()->create(['name' => 'Dr. Chair']), 'chair', $this->coordinator);
    $stranger = teamWith($this->term, 1)->activeMembers()->first()->user;

    $this->actingAs($this->team->activeMembers()->first()->user)->get(route('student.dashboard'))->assertSee('Your final defense')->assertSee('Hall A')->assertSee('Dr. Chair');
    $this->actingAs($stranger)->get(route('student.dashboard'))->assertDontSee('Your final defense');
});

test('teams to schedule are kept in a capstone list and a system defense list', function () {
    $done = teamWith($this->term, 3);
    scheduleDefense($done, now()->addDays(3)->toDateTimeString());
    scheduleDefense($done, now()->addDays(4)->toDateTimeString(), 'Hall B', 'final');

    // No system rubric is switched on: only the capstone list exists, and a team with both its defenses stays in it, showing what is scheduled.
    $lists = $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->viewData('teamLists');
    expect($lists->keys()->all())->toBe(['capstone'])->and($lists['capstone']->pluck('id'))->toContain($this->team->id, $done->id);
    expect($lists['capstone']->firstWhere('id', $done->id)['scheduled'])->toHaveCount(2)->and($lists['capstone']->firstWhere('id', $this->team->id)['scheduled'])->toBe([]);

    // With a system rubric on, the same teams are listed again under System.
    ProjectRubric::create(['key' => 'database', 'enabled' => true]);
    $lists = $this->actingAs($this->coordinator)->get('/defense-schedules')->viewData('teamLists');
    expect($lists->keys()->all())->toBe(['capstone', 'system'])->and($lists['system']->pluck('id'))->toContain($done->id)->and($lists['capstone']->pluck('id'))->toContain($done->id);
});
