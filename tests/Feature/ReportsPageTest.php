<?php

use App\Models\User;
use App\Support\SamplePanels;
use App\Support\SampleReports;

test('guests are sent to login', function () {
    $this->get('/reports')->assertRedirect('/login');
});

test('signed-in users see the reports screen built on the SIC guidelines', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/reports')
        ->assertOk()
        ->assertSee('Reports')
        ->assertSee('By Project Category')
        ->assertSee('Approved with Revisions (70–85)', false)
        ->assertSee('Re-defense (65–69)', false)
        ->assertSee('Sample data')
        ->assertDontSee('ABET')
        ->assertDontSee('Turnitin')
        ->assertDontSee('GPA')
        ->assertDontSee('DSpace')
        ->assertDontSee('PKI')
        ->assertDontSee('IRB');
});

test('the sample totals add up', function () {
    $t = SampleReports::totals();

    expect(collect(SampleReports::proposalVerdicts())->sum(1))->toBe($t['teams'])
        ->and(collect(SampleReports::finalVerdicts())->sum(1))->toBe($t['defended'])
        ->and(collect(SampleReports::stages())->sum(1))->toBe($t['teams'])
        ->and(collect(SampleReports::finalVerdicts())->first()[1])->toBe($t['accepted'])
        ->and($t['cleared'])->toBeLessThanOrEqual($t['teams']);
});

test('the mean final score equals the sum of the component averages', function () {
    $components = collect(SampleReports::finalComponents())->sum(1);

    expect(round($components, 1))->toBe(SampleReports::totals()['mean']);
});

test('component maxima follow the guidelines', function () {
    expect(array_column(SampleReports::finalComponents(), 2))->toBe([60, 20, 20])
        ->and(array_column(SampleReports::proposalComponents(), 2))->toBe([60, 30, 10]);
});

test('no sample faculty member is over the panel limit', function () {
    foreach (SampleReports::faculty() as $f) {
        expect($f[2])->toBeLessThanOrEqual(SamplePanels::MAX_LOAD);
    }
});

test('the sidebar links to reports', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)->get('/reports')->assertSee(route('reports.index'), false);
});

test('students cannot open the reports screen', function () {
    $this->actingAs(User::factory()->create())->get('/reports')->assertForbidden();
});
