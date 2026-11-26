<?php

use App\Models\User;

test('guests are sent to login', function () {
    $this->get('/my-capstone')->assertRedirect('/login');
});

test('signed-in users see the capstone overview', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/my-capstone')
        ->assertOk()
        ->assertSee('CP-2026-027')
        ->assertSee('Capstone Milestones')
        ->assertSee('Capstone 1 Grading')
        ->assertSee('Open role')
        ->assertSee('Sample data')
        ->assertDontSee('GitLab');
});

test('the capstone page links to the review workspace', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/my-capstone')
        ->assertSee(route('reviews.show'), false);
});
