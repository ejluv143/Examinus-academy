<?php

use App\Models\Defense;
use App\Models\User;
use App\Services\GradingService;
use App\Services\PanelService;

/** A team can be scheduled, scored and given a verdict even when its documents are not complete (here: none uploaded at all). */
test('a team with no documents can be scheduled, scored and given a verdict', function () {
    $term = openTerm();
    $team = teamWith($term, 3);
    $coordinator = User::factory()->coordinator()->create();
    $panels = app(PanelService::class);
    $grading = app(GradingService::class);

    expect($team->project?->documents()->count() ?? 0)->toBe(0);

    $this->actingAs($coordinator)->post(route('panels.store'), ['kind' => 'final', 'scheduled_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'venue' => 'Hall Z'])
        ->assertSessionHasNoErrors();
    $defense = Defense::where('venue', 'Hall Z')->firstOrFail();
    $this->actingAs($coordinator)->put(route('panels.team', $defense), ['team_id' => $team->id])->assertSessionHasNoErrors();
    $defense = $defense->fresh();

    $panel = collect(['chair', 'member', 'member'])->map(function ($role) use ($panels, $defense, $coordinator) {
        $user = User::factory()->faculty()->create();
        $panels->assign($defense, $user, $role, $coordinator);

        return $user;
    });
    $ids = $team->activeMembers()->pluck('id');
    foreach ($panel as $user) {
        $grading->save($defense, $user, ['output' => 50, 'oral' => $ids->mapWithKeys(fn ($id) => [$id => 15])->all(), 'skills' => $ids->mapWithKeys(fn ($id) => [$id => 15])->all()]);
    }

    expect($grading->summary($defense)['ready'])->toBeTrue();
    $grading->issue($defense, $panel[0]);
    expect($defense->fresh()->isIssued())->toBeTrue();
});
