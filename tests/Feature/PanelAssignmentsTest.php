<?php

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PanelMember;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;

function faculty(string $name): User
{
    return User::factory()->faculty()->create(['name' => $name]);
}

function defenseOf($team, string $kind = 'proposal', ?string $at = null): Defense
{
    return Defense::create(['team_id' => $team->id, 'kind' => $kind, 'scheduled_at' => $at ?? now()->addDays(10)->setTime(14, 0), 'venue' => 'Hall A']);
}

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = faculty('Dr. Adviser');
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->defense = defenseOf($this->team);
    $this->service = app(PanelService::class);
});

// ---- the page -----------------------------------------------------------------------------------------

test('guests are sent to login and only the coordinator and admin can use the pages', function () {
    $this->get(route('panels.availability'))->assertRedirect('/login');

    foreach ([$this->adviser, $this->team->activeMembers()->first()->user] as $user) {
        $this->actingAs($user)->getJson(route('panels.availability', ['at' => now()->addDay()->format('Y-m-d\TH:i')]))->assertForbidden();
        $this->actingAs($user)->patchJson(route('panels.edit', $this->defense), [])->assertForbidden();
        $this->actingAs($user)->post(route('panels.assign', $this->defense), ['user_id' => $this->adviser->id, 'role' => 'chair'])->assertForbidden();
    }
    $this->actingAs(User::factory()->admin()->create())->get('/defense-schedules')->assertOk()->assertSee('Teams to schedule');
});

test('the list shows real defenses and which still need a panel', function () {
    $this->actingAs($this->coordinator)->get('/defense-schedules')
        ->assertOk()->assertSee('Team '.$this->team->alias)->assertSee('Proposal hearing')->assertSee('Hall A')
        ->assertSee('Needs panel')->assertDontSee('Sample data')->assertDontSee('CP-2026-063');
});

test('an empty term says what to do', function () {
    Defense::query()->delete();

    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->assertSee('Create');
});

test('scheduling lives on Defense Schedules: the sidebar has no Panel Assignments page any more', function () {
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Defense Schedules')->assertDontSee('Panel Assignments');
    $this->actingAs($this->adviser)->get('/dashboard')->assertDontSee('Panel Assignments');
    $this->actingAs($this->coordinator)->get('/panel-assignments')->assertMethodNotAllowed();
});

// ---- scheduling ---------------------------------------------------------------------------------------

test('the coordinator schedules a defense with no team and attaches a team later', function () {
    $other = teamWith($this->term, 3);
    $at = now()->addDays(5)->setTime(9, 30)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->post(route('panels.store'), ['kind' => 'final', 'scheduled_at' => $at, 'venue' => 'Lab 402'])
        ->assertRedirect(route('schedule.index'))->assertSessionHas('status');

    $d = Defense::whereNull('team_id')->sole();
    expect($d->kind)->toBe('final')->and($d->venue)->toBe('Lab 402')->and($d->term_id)->toBe($this->term->id)->and($d->scheduled_at->format('Y-m-d\TH:i'))->toBe($at);
    expect(Event::where('type', 'defense.scheduled')->count())->toBe(1);
    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->assertViewHas('events', fn ($e) => collect($e)->contains(fn ($x) => ($x['extendedProps']['edit']['url'] ?? null) === route('panels.edit', $d)));

    $this->actingAs($this->coordinator)->put(route('panels.team', $d), ['team_id' => $other->id])->assertSessionHasNoErrors();
    expect($d->fresh()->team_id)->toBe($other->id)->and(Event::where('type', 'defense.team_assigned')->count())->toBe(1);
    $this->actingAs($this->coordinator)->put(route('panels.team', $d), ['team_id' => $this->team->id])->assertSessionHasErrors('panel');
});

test('dates must be in the future and a team has one defense of each kind', function () {
    $at = now()->addDays(5)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->post(route('panels.store'), ['kind' => 'final', 'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'), 'venue' => 'X'])
        ->assertSessionHasErrors('scheduled_at');
    $this->actingAs($this->coordinator)->post(route('panels.store'), ['kind' => 'final', 'scheduled_at' => $at, 'venue' => ''])
        ->assertSessionHasErrors('venue');
    $this->actingAs($this->coordinator)->post(route('panels.store'), ['kind' => 'oral', 'scheduled_at' => $at, 'venue' => 'X'])
        ->assertSessionHasErrors('kind');
    expect(Defense::count())->toBe(1);

    $slot = app(PanelService::class)->schedule($this->term, 'proposal', now()->addDays(6)->setTime(9, 0), 'Hall Q', $this->coordinator);
    $this->actingAs($this->coordinator)->put(route('panels.team', $slot), ['team_id' => $this->team->id])->assertSessionHasErrors('panel');
    expect($slot->fresh()->team_id)->toBeNull();
});

test('only teams of the same term can be attached to a defense', function () {
    $oldTerm = openTerm();
    $old = teamWith($oldTerm, 3);
    $oldTerm->update(['is_current' => false]);
    $this->term->update(['is_current' => true]);
    $slot = app(PanelService::class)->schedule($this->term, 'final', now()->addDays(3)->setTime(9, 0), 'X', $this->coordinator);

    $this->actingAs($this->coordinator)->put(route('panels.team', $slot), ['team_id' => $old->id])->assertSessionHasErrors('team_id');
    expect($slot->fresh()->team_id)->toBeNull();
});

test('the date and venue can be changed', function () {
    $at = now()->addDays(20)->setTime(10, 0)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->put(route('panels.update', $this->defense), ['scheduled_at' => $at, 'venue' => 'Studio'])->assertRedirect();

    expect($this->defense->fresh()->venue)->toBe('Studio')->and($this->defense->fresh()->scheduled_at->format('Y-m-d\TH:i'))->toBe($at);
    expect(Event::where('type', 'defense.updated')->count())->toBe(1);
});

// ---- the panel and its rules --------------------------------------------------------------------------

test('a full panel is built: chair and two members', function () {
    [$chair, $m1, $m2] = [faculty('Chair C'), faculty('Member A'), faculty('Member B')];

    foreach ([[$chair, 'chair'], [$m1, 'member'], [$m2, 'member']] as [$user, $role]) {
        $this->actingAs($this->coordinator)->post(route('panels.assign', $this->defense), ['user_id' => $user->id, 'role' => $role])->assertSessionHasNoErrors();
    }

    $defense = $this->defense->fresh();
    expect($defense->panel()->count())->toBe(3)->and($defense->isPanelComplete())->toBeTrue();
    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertSee('Chair C')->assertSee('Member A')->assertSee('Member B');
    expect(Event::where('type', 'panel.assigned')->count())->toBe(3);
});

test('a panel with a chair and one member is not complete', function () {
    $this->service->assign($this->defense, faculty('A'), 'chair', $this->coordinator);
    $this->service->assign($this->defense, faculty('B'), 'member', $this->coordinator);

    expect($this->defense->fresh()->isPanelComplete())->toBeFalse();
});

test('the teams adviser may also sit on its panel', function () {
    $this->actingAs($this->coordinator)->post(route('panels.assign', $this->defense), ['user_id' => $this->adviser->id, 'role' => 'chair'])
        ->assertSessionHasNoErrors();

    expect(PanelMember::count())->toBe(1);
});

test('the adviser of one team may sit on another teams panel', function () {
    $other = teamWith($this->term, 3);
    $otherDefense = defenseOf($other, 'proposal', now()->addDays(12)->setTime(9, 0));

    $this->service->assign($otherDefense, $this->adviser, 'member', $this->coordinator);

    expect(PanelMember::count())->toBe(1);
});

test('only faculty and only once per panel', function () {
    $faculty = faculty('Solo');

    $this->actingAs($this->coordinator)->post(route('panels.assign', $this->defense), ['user_id' => $this->team->activeMembers()->first()->user_id, 'role' => 'member'])->assertSessionHasErrors('panel');
    $this->actingAs($this->coordinator)->post(route('panels.assign', $this->defense), ['user_id' => $this->coordinator->id, 'role' => 'member'])->assertSessionHasErrors('panel');
    $this->service->assign($this->defense, $faculty, 'member', $this->coordinator);
    $this->actingAs($this->coordinator)->post(route('panels.assign', $this->defense), ['user_id' => $faculty->id, 'role' => 'chair'])->assertSessionHasErrors('panel');

    expect(PanelMember::count())->toBe(1);
});

test('seats are limited: one chair, and members up to the ten-person panel', function () {
    $this->service->assign($this->defense, faculty('C1'), 'chair', $this->coordinator);
    $this->service->assign($this->defense, faculty('M1'), 'member', $this->coordinator);
    $this->service->assign($this->defense, faculty('M2'), 'member', $this->coordinator);

    expect(fn () => $this->service->assign($this->defense, faculty('C2'), 'chair', $this->coordinator))->toThrow(RuleViolation::class, 'seat is already taken');
    $this->service->assign($this->defense, faculty('M3'), 'member', $this->coordinator); // more members can be invited, up to ten in all
    expect(fn () => $this->service->assign($this->defense, faculty('X'), 'expert', $this->coordinator))->toThrow(RuleViolation::class, 'Choose chair or member');
    $this->actingAs($this->coordinator)->post(route('panels.assign', $this->defense), ['user_id' => faculty('Z')->id, 'role' => 'boss'])->assertSessionHasErrors('role');
});

test('removing a panelist frees the seat', function () {
    $seat = $this->service->assign($this->defense, faculty('Leaving'), 'chair', $this->coordinator);

    $this->actingAs($this->coordinator)->delete(route('panels.remove', $seat))->assertRedirect()->assertSessionHas('status');

    expect(PanelMember::count())->toBe(0);
    $this->service->assign($this->defense, faculty('Replacement'), 'chair', $this->coordinator);
    expect(PanelMember::sole()->user->name)->toBe('Replacement');
    expect(Event::where('type', 'panel.removed')->count())->toBe(1);
});

test('a panelist cannot be seated on overlapping defenses, nor can a defense move onto their other booking', function () {
    $busy = faculty('Busy');
    $clash = defenseOf(teamWith($this->term, 3), 'proposal', $this->defense->scheduled_at->copy()->addMinutes(60));

    $this->service->assign($this->defense, $busy, 'member', $this->coordinator);
    expect(fn () => $this->service->assign($clash, $busy, 'member', $this->coordinator))->toThrow(RuleViolation::class, 'Already on');
    expect(PanelMember::where('user_id', $busy->id)->count())->toBe(1);

    $other = defenseOf(teamWith($this->term, 3), 'proposal', $this->defense->scheduled_at->copy()->addDays(2));
    $this->service->assign($other, $busy, 'member', $this->coordinator);

    $this->actingAs($this->coordinator)->put(route('panels.update', $this->defense), ['scheduled_at' => $other->scheduled_at->format('Y-m-d\TH:i'), 'venue' => 'Hall A'])
        ->assertSessionHasErrors('panel');
    expect($this->defense->fresh()->scheduled_at->equalTo($other->scheduled_at))->toBeFalse();
});

test('nobody is capped on how many panels they sit on in a term', function () {
    $busy = faculty('Busy');
    foreach ([30, 31, 32, 33, 34, 35] as $days) {
        $this->service->assign(defenseOf(teamWith($this->term, 3), 'proposal', now()->addDays($days)->setTime(9, 0)), $busy, 'member', $this->coordinator);
    }
    $this->service->assign($this->defense, $busy, 'member', $this->coordinator);

    expect($this->service->load($busy, $this->term->id))->toBe(7);
});

test('the schedule form lists faculty with their real load', function () {
    $helper = faculty('Helper');
    $this->service->assign(defenseOf(teamWith($this->term, 3), 'proposal', now()->addDays(40)->setTime(9, 0)), $helper, 'member', $this->coordinator);

    $this->actingAs($this->coordinator)->getJson(route('panels.availability', ['at' => now()->addDays(60)->format('Y-m-d\TH:i')]))->assertOk()->assertJsonFragment(['name' => 'Helper', 'load' => 1]);
});

test('the whole panel is saved in one go and a later save only changes what differs', function () {
    [$chair, $m1, $m2, $m3] = [faculty('Chair C'), faculty('Member A'), faculty('Member B'), faculty('Member C')];
    $url = route('panels.save', $this->defense);

    $this->actingAs($this->coordinator)->put($url, ['chair' => $chair->id, 'members' => [$m1->id, $m2->id]])->assertSessionHasNoErrors();
    expect($this->defense->fresh()->panel()->count())->toBe(3)->and($this->defense->fresh()->isPanelComplete())->toBeTrue();

    $this->actingAs($this->coordinator)->put($url, ['chair' => $chair->id, 'members' => [$m1->id, $m3->id]])->assertSessionHasNoErrors();
    expect($this->defense->fresh()->panel()->pluck('user_id')->sort()->values()->all())->toBe(collect([$chair->id, $m1->id, $m3->id])->sort()->values()->all());
    expect(Event::where('type', 'panel.assigned')->count())->toBe(4)->and(Event::where('type', 'panel.removed')->count())->toBe(1);

});

test('saving the panel is all or nothing and refuses one person in two seats', function () {
    [$chair, $m1] = [faculty('Chair C'), faculty('Member A')];
    $url = route('panels.save', $this->defense);

    $this->actingAs($this->coordinator)->put($url, ['chair' => $chair->id, 'members' => [$chair->id, $m1->id]])->assertSessionHasErrors('panel');
    $this->actingAs($this->coordinator)->put($url, ['chair' => $chair->id, 'members' => [$m1->id, User::factory()->student()->create()->id]])->assertSessionHasErrors('panel');
    expect(PanelMember::count())->toBe(0);
});

test('a defense is scheduled together with its panel, or not at all', function () {
    [$chair, $m1, $m2] = [faculty('Chair C'), faculty('Member A'), faculty('Member B')];
    $at = now()->addDays(30)->setTime(10, 0)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->post(route('panels.store'), ['kind' => 'proposal', 'scheduled_at' => $at, 'venue' => 'Hall Z', 'chair' => $chair->id, 'members' => [$chair->id, $m2->id]])->assertSessionHasErrors('panel');
    expect(Defense::where('venue', 'Hall Z')->count())->toBe(0);

    $this->actingAs($this->coordinator)->post(route('panels.store'), ['kind' => 'proposal', 'scheduled_at' => $at, 'venue' => 'Hall Z', 'chair' => $chair->id, 'members' => [$m1->id, $m2->id]])->assertSessionHasNoErrors();
    expect(Defense::where('venue', 'Hall Z')->first()->panel()->count())->toBe(3);
    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk();
});

test('archiving a defense hides it, keeps its panel, frees the team slot and is audited', function () {
    $this->service->assign($this->defense, faculty('Dr. Chair'), 'chair', $this->coordinator);

    $this->actingAs($this->coordinator)->from('/defense-schedules')->delete(route('panels.archive', $this->defense))
        ->assertRedirect('/defense-schedules')->assertSessionHas('status');

    $archived = Defense::withTrashed()->find($this->defense->id);
    expect(Defense::find($this->defense->id))->toBeNull()
        ->and($archived->trashed())->toBeTrue()
        ->and($archived->team_id)->toBeNull()
        ->and($archived->archived_team_id)->toBe($this->team->id)
        ->and(PanelMember::where('defense_id', $this->defense->id)->exists())->toBeTrue()
        ->and(Event::where('type', 'defense.archived')->exists())->toBeTrue();

    // the same team can be given the same kind of defense again
    expect(defenseOf($this->team)->exists)->toBeTrue();
});

test('only staff with panel access can archive a defense, and the button shows on the page', function () {
    $this->actingAs($this->adviser)->delete(route('panels.archive', $this->defense))->assertForbidden();
    expect(Defense::find($this->defense->id))->not->toBeNull();

    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->assertViewHas('events', fn ($e) => collect($e)->contains(fn ($x) => ($x['extendedProps']['edit']['archive'] ?? null) === route('panels.archive', $this->defense)));
});

test('the calendar card edits a defense: date, venue and panel', function () {
    $chair = faculty('Dr. Chair');
    $m1 = faculty('Dr. One');
    $m2 = faculty('Dr. Two');
    $at = now()->addDays(20)->setTime(10, 0)->format('Y-m-d\TH:i');

    $this->actingAs($this->coordinator)->get('/defense-schedules')->assertOk()->assertViewHas('events', fn ($e) => collect($e)->contains(fn ($x) => ($x['extendedProps']['edit']['url'] ?? null) === route('panels.edit', $this->defense)));

    $this->actingAs($this->coordinator)->put(route('panels.update', $this->defense), ['scheduled_at' => $at, 'venue' => 'Hall Z'])->assertSessionHasNoErrors();
    $this->actingAs($this->coordinator)->put(route('panels.save', $this->defense), ['chair' => $chair->id, 'members' => [$m1->id, $m2->id]])->assertSessionHasNoErrors();

    expect($this->defense->fresh()->venue)->toBe('Hall Z')
        ->and($this->defense->fresh()->isPanelComplete())->toBeTrue();
});
