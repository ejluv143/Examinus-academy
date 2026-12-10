<?php

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\User;
use App\Services\PanelService;

function slot(object $term, string $at, string $venue = 'Hall A', string $kind = 'proposal'): Defense
{
    return Defense::create(['team_id' => teamWith($term, 3)->id, 'kind' => $kind, 'scheduled_at' => $at, 'venue' => $venue]);
}

beforeEach(function () {
    $this->term = openTerm();
    $this->coordinator = User::factory()->coordinator()->create();
    $this->teacher = User::factory()->faculty()->create(['name' => 'Dr. Busy']);
    $this->service = app(PanelService::class);
    $this->day = now()->addDays(10)->setTime(14, 0);
    $this->first = slot($this->term, $this->day->toDateTimeString());
    $this->service->assign($this->first, $this->teacher, 'member', $this->coordinator);
});

test('a teacher cannot be put on two defenses that overlap', function () {
    $clash = slot($this->term, $this->day->copy()->addMinutes(30)->toDateTimeString(), 'Hall B');

    expect(fn () => $this->service->assign($clash, $this->teacher, 'member', $this->coordinator))
        ->toThrow(RuleViolation::class, 'Already on');
    expect($clash->panel()->count())->toBe(0);
});

test('a defense that starts right when the other one ends is not a clash', function () {
    $after = slot($this->term, $this->day->copy()->addMinutes(Defense::MINUTES)->toDateTimeString(), 'Hall B');

    $this->service->assign($after, $this->teacher, 'member', $this->coordinator);
    expect($after->panel()->count())->toBe(1);
});

test('scheduling with a panel refuses a teacher who is busy then, and keeps nothing', function () {
    $other = User::factory()->faculty()->create();

    expect(fn () => $this->service->schedule($this->term, 'proposal', $this->day->copy()->addMinutes(15), 'Hall C', $this->coordinator, $this->teacher->id, [$other->id]))
        ->toThrow(RuleViolation::class);
    expect(Defense::query()->where('venue', 'Hall C')->exists())->toBeFalse();
});

test('moving a defense refuses a time when someone on its panel is busy', function () {
    $mine = slot($this->term, $this->day->copy()->addDays(1)->toDateTimeString(), 'Hall B');
    $this->service->assign($mine, $this->teacher, 'member', $this->coordinator);

    expect(fn () => $this->service->reschedule($mine, $this->day->copy()->addMinutes(45), 'Hall B', $this->coordinator))->toThrow(RuleViolation::class, 'Dr. Busy');
    expect($mine->fresh()->scheduled_at->toDateTimeString())->toBe($this->day->copy()->addDays(1)->toDateTimeString());
});

test('the availability endpoint says who is busy and warns about a venue', function () {
    $free = User::factory()->faculty()->create(['name' => 'Dr. Free']);

    $json = $this->actingAs($this->coordinator)
        ->getJson(route('panels.availability', ['at' => $this->day->copy()->addMinutes(30)->format('Y-m-d\TH:i'), 'venue' => 'Hall A']))
        ->assertOk()->json();

    $people = collect($json['people'])->keyBy('name');
    expect($people['Dr. Busy']['busy'])->not->toBeNull()->and($people['Dr. Free']['busy'])->toBeNull()
        ->and($json['venueBusy'])->not->toBeNull();

    $this->getJson(route('panels.availability', ['at' => $this->day->copy()->addHours(5)->format('Y-m-d\TH:i'), 'venue' => 'Hall A']))
        ->assertOk()->assertJsonPath('venueBusy', null);
});

test('dragging a defense moves it, and refuses a clash or a time in the past', function () {
    $mine = slot($this->term, $this->day->copy()->addDays(2)->toDateTimeString(), 'Hall B');
    $this->service->assign($mine, $this->teacher, 'member', $this->coordinator);
    $this->actingAs($this->coordinator);

    $this->patchJson(route('panels.move', $mine), ['scheduled_at' => $this->day->copy()->addMinutes(20)->format('Y-m-d\TH:i')])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Dr. Busy'));
    $this->patchJson(route('panels.move', $mine), ['scheduled_at' => now()->subDay()->format('Y-m-d\TH:i')])->assertStatus(422);

    $to = $this->day->copy()->addDays(3)->setTime(9, 0);
    $this->patchJson(route('panels.move', $mine), ['scheduled_at' => $to->format('Y-m-d\TH:i')])->assertOk();
    expect($mine->fresh()->scheduled_at->toDateTimeString())->toBe($to->toDateTimeString());
});

test('only the coordinator can drag or look up availability', function () {
    $this->actingAs($this->teacher)->patchJson(route('panels.move', $this->first), ['scheduled_at' => $this->day->copy()->addDay()->format('Y-m-d\TH:i')])->assertForbidden();
    $this->getJson(route('panels.availability', ['at' => $this->day->format('Y-m-d\TH:i')]))->assertForbidden();
});

test('the calendar popup returns to the calendar after scheduling', function () {
    $this->actingAs($this->coordinator)->post(route('panels.store'), [
        'kind' => 'proposal', 'scheduled_at' => $this->day->copy()->addDays(4)->format('Y-m-d\TH:i'), 'venue' => 'Lab', 'return' => 'schedule',
    ])->assertRedirect(route('schedule.index'));
});

test('a team dragged onto the calendar gets its defense, once per kind', function () {
    $team = teamWith($this->term, 3);
    $post = fn () => $this->actingAs($this->coordinator)->post(route('panels.store'), [
        'kind' => 'proposal', 'team_id' => $team->id, 'scheduled_at' => $this->day->copy()->addDays(5)->format('Y-m-d\TH:i'), 'venue' => 'Lab', 'return' => 'schedule',
    ]);

    $post()->assertRedirect(route('schedule.index'));
    expect(Defense::where('team_id', $team->id)->where('kind', 'proposal')->count())->toBe(1);

    $post()->assertSessionHasErrors('panel');
    expect(Defense::where('team_id', $team->id)->count())->toBe(1);
});

test('the calendar card saves time, venue, team and panel together, and dropping someone frees them for the new time', function () {
    $free = User::factory()->faculty()->create();
    $chair = User::factory()->faculty()->create();
    $m2 = User::factory()->faculty()->create();
    $open = Defense::create(['term_id' => $this->term->id, 'kind' => 'proposal', 'scheduled_at' => $this->day->copy()->addDays(6), 'venue' => 'Lab']);
    $team = teamWith($this->term, 3);
    // Dr. Busy sits on $first at $this->day; moving $mine onto that time is fine once Dr. Busy is off $mine.
    $mine = slot($this->term, $this->day->copy()->addDays(3)->toDateTimeString());
    $this->service->assign($mine, $this->teacher, 'member', $this->coordinator);
    $to = $this->day->copy()->setTime(14, 30);

    $this->actingAs($this->coordinator)->patchJson(route('panels.edit', $mine), ['scheduled_at' => $to->format('Y-m-d\TH:i'), 'venue' => 'Hall B', 'chair' => $chair->id, 'members' => [$free->id, $m2->id]])
        ->assertOk();
    expect($mine->fresh()->scheduled_at->toDateTimeString())->toBe($to->toDateTimeString())
        ->and($mine->fresh()->isPanelComplete())->toBeTrue()
        ->and($mine->fresh()->panel()->where('user_id', $this->teacher->id)->exists())->toBeFalse();

    // keeping the busy teacher on the panel at the clashing time is refused, and nothing changes
    $this->actingAs($this->coordinator)->patchJson(route('panels.edit', $open), ['scheduled_at' => $this->day->format('Y-m-d\TH:i'), 'venue' => 'Lab', 'chair' => $this->teacher->id, 'members' => []])
        ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Already on'));
    expect($open->fresh()->scheduled_at->toDateTimeString())->toBe($this->day->copy()->addDays(6)->toDateTimeString());

    // a slot with no team takes one
    $this->actingAs($this->coordinator)->patchJson(route('panels.edit', $open), ['scheduled_at' => $open->scheduled_at->format('Y-m-d\TH:i'), 'venue' => 'Lab', 'team_id' => $team->id])->assertOk();
    expect($open->fresh()->team_id)->toBe($team->id);
});
