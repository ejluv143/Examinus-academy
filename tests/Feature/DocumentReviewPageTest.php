<?php

use App\Models\User;

test('guests are sent to login', function () {
    $this->get('/document-reviews')->assertRedirect('/login');
});

test('signed-in users see the review workspace', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/document-reviews')
        ->assertOk()
        ->assertSee('Panel Review Threads')
        ->assertSee('CP-2026-027')
        ->assertSee('Sample data')
        ->assertSee($user->name);
});
