<?php

use App\Models\User;

test('guests are sent to login', function () {
    $this->get('/submissions')->assertRedirect('/login');
});

test('signed-in users see the deliverables register', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/submissions')
        ->assertOk()
        ->assertSee('Deliverables Register')
        ->assertSee('D12')
        ->assertSee('Project Team Assignments Form')
        ->assertSee('Sample data')
        ->assertDontSee('Turnitin')
        ->assertDontSee('GitLab');
});
