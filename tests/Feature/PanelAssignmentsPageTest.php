<?php

use App\Models\User;

test('guests are sent to login', function () {
    $this->get('/panel-assignments')->assertRedirect('/login');
});

test('signed-in users see the panel assignment workspace', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/panel-assignments')
        ->assertOk()
        ->assertSee('Defense Panel Assignment')
        ->assertSee('CP-2026-063')
        ->assertSee('Adviser cannot be on the panel')
        ->assertSee('Sample data')
        ->assertDontSee('ABET')
        ->assertDontSee('Ph.D.');
});

test('the adviser is shown as ineligible and cannot be assigned', function () {
    $user = User::factory()->coordinator()->create();

    $html = $this->actingAs($user)->get('/panel-assignments')->getContent();

    expect($html)->toContain('Prof. Hiroshi Tanaka')
        ->and($html)->toContain('Ineligible');
});
