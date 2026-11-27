<?php

use App\Enums\UserRole;
use App\Models\User;
use Livewire\Volt\Volt;

test('a coordinator is created from the command line, verified and able to sign in', function () {
    $this->artisan('academy:user', ['email' => 'Head@School.test', 'name' => 'Head Coordinator', 'role' => 'coordinator', '--password' => 'a-long-passphrase-1'])
        ->expectsOutputToContain('Created Coordinator head@school.test')->assertSuccessful();

    $user = User::where('email', 'head@school.test')->first();
    expect($user->role)->toBe(UserRole::Coordinator)->and($user->hasVerifiedEmail())->toBeTrue();

    Volt::test('pages.auth.login')->set('form.email', 'head@school.test')->set('form.password', 'a-long-passphrase-1')->call('login')->assertHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('the password can be typed at the prompt instead of on the command line', function () {
    $this->artisan('academy:user', ['email' => 'prof@school.test', 'name' => 'Prof', 'role' => 'faculty'])
        ->expectsQuestion('Password (at least 8 characters)', 'another-long-pass-9')->assertSuccessful();

    expect(User::where('email', 'prof@school.test')->first()->role)->toBe(UserRole::Faculty);
});

test('students, unknown roles, duplicate emails and weak passwords are refused', function () {
    $this->artisan('academy:user', ['email' => 'a@school.test', 'name' => 'A', 'role' => 'student', '--password' => 'a-long-passphrase-1'])->assertFailed();
    $this->artisan('academy:user', ['email' => 'a@school.test', 'name' => 'A', 'role' => 'king', '--password' => 'a-long-passphrase-1'])->assertFailed();
    $this->artisan('academy:user', ['email' => 'b@school.test', 'name' => 'B', 'role' => 'admin', '--password' => 'short'])->assertFailed();

    User::factory()->create(['email' => 'taken@school.test']);
    $this->artisan('academy:user', ['email' => 'taken@school.test', 'name' => 'C', 'role' => 'faculty', '--password' => 'a-long-passphrase-1'])->assertFailed();

    expect(User::whereIn('email', ['a@school.test', 'b@school.test'])->count())->toBe(0);
});

test('the connector section of settings can be hidden for a hosted site', function () {
    $faculty = User::factory()->faculty()->create();

    $this->actingAs($faculty)->get('/settings')->assertSeeVolt('profile.mcp-access-form');
    config(['academy.mcp_enabled' => false]);
    $this->actingAs($faculty)->get('/settings')->assertOk()->assertDontSeeVolt('profile.mcp-access-form')->assertSeeVolt('profile.ai-assistant-form');
});
