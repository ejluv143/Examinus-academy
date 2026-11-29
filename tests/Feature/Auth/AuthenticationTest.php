<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response
        ->assertOk()
        ->assertSeeVolt('pages.auth.login')
        ->assertSee('Welcome back')->assertSee('Getting your teams, files and schedule ready')->assertSee('Type your school email to turn this card over.')
        ->assertSee('register?role=student', false)->assertSee('register?role=adviser', false);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password');

    $component->call('login');

    $component
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'wrong-password');

    $component->call('login');

    $component
        ->assertHasErrors()
        ->assertNoRedirect();

    $this->assertGuest();
});

test('navigation menu can be rendered', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user);

    $response = $this->get('/dashboard');

    $response
        ->assertOk()
        ->assertSee('Capstone Coordinator Dashboard')
        ->assertSee($user->name);
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});


test('a failed login tells the page to take the signing-in screen down', function () {
    $user = User::factory()->create();

    Volt::test('pages.auth.login')->set('form.email', $user->email)->set('form.password', 'wrong-password')->call('login')
        ->assertHasErrors('form.email')->assertDispatched('login-failed');

    Volt::test('pages.auth.login')->set('form.email', '')->set('form.password', '')->call('login')
        ->assertHasErrors()->assertDispatched('login-failed');
});

test('a good login does not send the failure event', function () {
    $user = User::factory()->create();

    Volt::test('pages.auth.login')->set('form.email', $user->email)->set('form.password', 'password')->call('login')->assertNotDispatched('login-failed');
});
