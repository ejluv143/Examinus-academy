<?php

use App\Models\Defense;
use App\Models\User;
use App\Services\PanelService;

/** Single-role accounts (faculty as adviser or panelist, student) must never reach the super admin or coordinator tools. */
beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall A']);

    $this->faculty = User::factory()->faculty()->create();
    $this->panelist = User::factory()->faculty()->create();   // sits on a panel
    app(PanelService::class)->assign($this->defense, $this->panelist, 'chair', $this->coordinator);
    $this->student = $this->team->activeMembers()->first()->user;
});

function superAdminPages(): array
{
    return ['/super-admin', '/super-admin/audit-log', '/super-admin/logs', '/super-admin/logs/feed', '/super-admin/permissions', '/super-admin/system', '/super-admin/terms', '/super-admin/users'];
}

function coordinatorPages($test): array
{
    return ['/advisers', '/panel-assignments', '/panel-assignments/'.$test->defense->id, '/evaluation-criteria', '/approvals', '/approvals/'.$test->defense->id, '/reports'];
}

test('faculty, a panelist and a student cannot open any super admin page', function () {
    foreach ([$this->faculty, $this->panelist, $this->student, $this->coordinator] as $user) {
        foreach (superAdminPages() as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }
    foreach (superAdminPages() as $url) {
        expect($this->actingAs($this->superAdmin)->get($url)->status())->toBe(200);
    }
});

test('faculty, a panelist and a student cannot change accounts, roles or permissions', function () {
    $victim = User::factory()->faculty()->create();

    foreach ([$this->faculty, $this->panelist, $this->student] as $user) {
        $this->actingAs($user)->put("/super-admin/users/{$victim->id}", ['role' => 'coordinator', 'extra_roles' => ['panel']])->assertForbidden();
        $this->actingAs($user)->put("/super-admin/users/{$user->id}", ['role' => 'coordinator'])->assertForbidden();
        $this->actingAs($user)->post("/super-admin/users/{$victim->id}/toggle")->assertForbidden();
        $this->actingAs($user)->put("/super-admin/users/{$victim->id}/password", ['password' => 'Str0ng!Passw0rd#1'])->assertForbidden();
        $this->actingAs($user)->post('/super-admin/users', ['name' => 'X', 'email' => 'x@sic.edu.ph', 'role' => 'coordinator'])->assertForbidden();
        $this->actingAs($user)->put('/super-admin/permissions', [])->assertForbidden();
    }

    expect($victim->fresh()->role->value)->toBe('faculty')->and($victim->fresh()->extraRoles())->toBe([])->and($this->faculty->fresh()->role->value)->toBe('faculty');
});

test('faculty, a panelist and a student cannot open the coordinator tools', function () {
    foreach ([$this->faculty, $this->panelist, $this->student] as $user) {
        foreach (coordinatorPages($this) as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }
    // An approval sheet only exists once a verdict is issued, so that page is a 404 for the coordinator too.
    foreach (array_diff(coordinatorPages($this), ['/approvals/'.$this->defense->id]) as $url) {
        expect($this->actingAs($this->coordinator)->get($url)->status())->toBe(200);
    }
    $this->actingAs($this->coordinator)->get('/approvals/'.$this->defense->id)->assertNotFound();
});

test('faculty and a panelist cannot use the coordinator actions', function () {
    foreach ([$this->faculty, $this->panelist] as $user) {
        $this->actingAs($user)->post('/panel-assignments', ['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'venue' => 'Hall Z'])->assertForbidden();
        $this->actingAs($user)->post("/advisers/{$this->team->id}", ['adviser_id' => $user->id])->assertForbidden();
        $this->actingAs($user)->post("/approvals/{$this->defense->id}/complete")->assertForbidden();
        $this->actingAs($user)->post('/evaluation-criteria', ['kind' => 'final', 'part' => 'output', 'label' => 'x', 'weight' => 10])->assertForbidden();
    }

    expect(Defense::count())->toBe(1)->and($this->team->fresh()->project?->adviser())->toBeNull();
});

test('a teacher cannot switch into a view they were not given, even by forging the session', function () {
    $this->actingAs($this->faculty)->post(route('mode.update'), ['mode' => 'coordinator'])->assertForbidden();

    foreach (['coordinator', 'panel', 'adviser'] as $forged) {
        $this->actingAs($this->faculty)->withSession(['faculty_mode' => $forged]);
        $this->get('/advisers')->assertForbidden();
        $this->get('/super-admin')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('Assign advisers');
    }
});

test('a panelist still reaches only their own defense', function () {
    $other = Defense::create(['team_id' => teamWith($this->term, 3)->id, 'kind' => 'final', 'scheduled_at' => now()->addWeek(), 'venue' => 'Hall B']);

    $this->actingAs($this->panelist)->get(route('evaluations.show', $this->defense))->assertOk();
    $this->actingAs($this->panelist)->get(route('evaluations.show', $other))->assertForbidden();
    $this->actingAs($this->panelist)->get(route('evaluations.form', $other))->assertForbidden();
    $this->actingAs($this->faculty)->get(route('evaluations.form', $this->defense))->assertForbidden();
});

test('a coordinator with extra roles still cannot reach the super admin', function () {
    $this->coordinator->forceFill(['extra_roles' => ['faculty', 'panel']])->save();

    foreach (superAdminPages() as $url) {
        $this->actingAs($this->coordinator->fresh())->get($url)->assertForbidden();
    }
    $this->actingAs($this->coordinator->fresh())->put("/super-admin/users/{$this->coordinator->id}", ['role' => 'super_admin'])->assertForbidden();
});
