<?php

use App\Models\User;
use App\Support\SampleSchedule;

test('guests are sent to login', function () {
    $this->get('/defense-schedules')->assertRedirect('/login');
});

test('signed-in users see the timetable, inspector and conflicts', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/defense-schedules')
        ->assertOk()
        ->assertSee('Defense details')
        ->assertSee('Conflicts to Resolve')
        ->assertSee('CP-2026-063')
        ->assertSee('Approved with Revisions')
        ->assertSee('Re-defense')
        ->assertSee('Sample data')
        ->assertDontSee('Zoom')
        ->assertDontSee('ABET')
        ->assertDontSee('plagiarism');
});

test('a defense with an open panel seat is shown as waiting, not scheduled', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/defense-schedules')
        ->assertSee('Needs a panel member');
});

test('the adviser is never listed on the panel', function () {
    foreach (SampleSchedule::sessions() as $s) {
        $panel = array_filter(array_merge([$s['chair']], array_map(fn ($m) => $m[0], $s['members']), [$s['expert']]));
        expect($panel)->not->toContain($s['adviser']);
    }
});
