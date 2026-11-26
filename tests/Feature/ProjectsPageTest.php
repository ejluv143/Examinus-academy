<?php

use App\Models\User;

test('guests are sent to login', function () {
    $this->get('/projects')->assertRedirect('/login');
});

test('signed-in users see the projects registry', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/projects')
        ->assertOk()
        ->assertSee('Capstone Projects')
        ->assertSee('CP-2026-014')
        ->assertSee('Sample data');
});

test('the sidebar marks Projects as the current page', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/projects')
        ->assertSee('aria-current="page"', false);
});
