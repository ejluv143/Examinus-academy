<?php

use App\Models\Defense;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;

beforeEach(function () {
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->coordinator = User::factory()->coordinator()->create(['name' => 'Coord One']);
});

function giveExtras($test, User $user, array $extras)
{
    return $test->actingAs($test->superAdmin)->put(route('super-admin.users.update', $user), ['role' => 'coordinator', 'extra_roles' => $extras]);
}

test('only a super admin can make a coordinator also an adviser and a panelist', function () {
    giveExtras($this, $this->coordinator, ['faculty', 'panel'])->assertSessionHasNoErrors();
    expect($this->coordinator->fresh()->extraRoles())->toBe(['faculty', 'panel'])->and($this->coordinator->fresh()->canAdvise())->toBeTrue();

    $other = User::factory()->coordinator()->create();
    $this->actingAs($this->coordinator->fresh())->put(route('super-admin.users.update', $other), ['role' => 'coordinator', 'extra_roles' => ['panel']])->assertForbidden();
    $this->actingAs($this->coordinator->fresh())->put(route('super-admin.users.update', $this->coordinator), ['role' => 'coordinator', 'extra_roles' => []])->assertForbidden();
    expect($other->fresh()->extraRoles())->toBe([]);
});

test('extra roles are cleared when the account is no longer a coordinator, and unknown ones are refused', function () {
    giveExtras($this, $this->coordinator, ['faculty'])->assertSessionHasNoErrors();
    $this->actingAs($this->superAdmin)->put(route('super-admin.users.update', $this->coordinator), ['role' => 'faculty', 'extra_roles' => ['panel']]);
    expect($this->coordinator->fresh()->extraRoles())->toBe([]);

    giveExtras($this, $this->coordinator->fresh(), ['super_admin'])->assertSessionHasErrors('extra_roles.0');
});

test('a plain coordinator cannot advise, sit on a panel or switch views', function () {
    $term = openTerm();
    $team = teamWith($term, 3);
    $defense = Defense::create(['team_id' => $team->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall A']);

    expect($this->coordinator->canAdvise())->toBeFalse()
        ->and(app(PanelService::class)->ineligibleReason($defense, $this->coordinator))->toBe('Only faculty can sit on a panel.');
    $this->actingAs($this->coordinator)->post(route('mode.update'), ['mode' => 'adviser'])->assertForbidden();
});

test('a coordinator given the adviser and panel roles can be an adviser, sit on a panel and switch views', function () {
    $term = openTerm();
    $team = teamWith($term, 3);
    $defense = Defense::create(['team_id' => $team->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall A']);
    giveExtras($this, $this->coordinator, ['faculty', 'panel']);
    $coord = $this->coordinator->fresh();

    // Adviser of one team, so the adviser rule keeps them off that team's panel...
    app(ProjectService::class)->saveDraft(app(ProjectService::class)->forTeam($team), ['title' => 'X'], $coord, $coord);
    expect(app(PanelService::class)->ineligibleReason($defense, $coord))->toBe('An adviser cannot sit on the panel of their own team.');

    // ...but they can sit on another team's panel.
    $otherTeam = teamWith($term, 3);
    $otherDefense = Defense::create(['team_id' => $otherTeam->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall B']);
    expect(app(PanelService::class)->ineligibleReason($otherDefense, $coord))->toBeNull();
    app(PanelService::class)->assign($otherDefense, $coord, 'chair', $this->superAdmin);

    $this->actingAs($coord)->get('/dashboard')->assertOk()->assertSee('Overview');
    foreach (['adviser', 'panel', 'coordinator'] as $mode) {
        $this->actingAs($coord)->post(route('mode.update'), ['mode' => $mode])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk();
    }
});

test('the panel role alone makes a person eligible for a panel but not an adviser', function () {
    $term = openTerm();
    $defense = Defense::create(['team_id' => teamWith($term, 3)->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall A']);
    $this->coordinator->forceFill(['extra_roles' => ['panel']])->save();
    $coord = $this->coordinator->fresh();

    expect($coord->canAdvise())->toBeFalse()->and(app(PanelService::class)->ineligibleReason($defense, $coord))->toBeNull()
        ->and(User::query()->advisers()->pluck('id'))->not->toContain($coord->id)->and(User::query()->panelists()->pluck('id'))->toContain($coord->id);
});

test('the accounts page offers the extra roles for a coordinator', function () {
    $this->actingAs($this->superAdmin)->get(route('super-admin.users.index'))->assertOk()->assertSee('extra_roles[]', false)->assertSee('Adviser')->assertSee('Panel');
});
