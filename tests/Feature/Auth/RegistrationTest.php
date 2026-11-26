<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Livewire\Volt\Volt;

test('registration screen can be rendered', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSeeVolt('pages.auth.register')
        ->assertSee('School email')
        ->assertSee('Student number');
});

function register(array $overrides = [])
{
    $values = array_merge([
        'name' => 'Test Student',
        'student_no' => '2026-12345',
        'email' => 'test.student@sic.edu.ph',
        'password' => 'password',
        'password_confirmation' => 'password',
    ], $overrides);

    $component = Volt::test('pages.auth.register');
    foreach ($values as $key => $value) {
        $component->set($key, $value);
    }

    return $component->call('register');
}

test('a student can register with a school email', function () {
    $component = register();

    $component->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    $user = User::where('email', 'test.student@sic.edu.ph')->first();
    expect($user->role)->toBe(UserRole::Student)
        ->and($user->student_no)->toBe('2026-12345')
        ->and($user->hasVerifiedEmail())->toBeFalse();
});

test('registration rejects an email outside the school domain', function () {
    register(['email' => 'someone@gmail.com'])->assertHasErrors(['email']);

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('registration rejects a look-alike domain', function () {
    register(['email' => 'someone@evilsic.edu.ph'])->assertHasErrors(['email']);
    register(['email' => 'someone@sic.edu.ph.example.com'])->assertHasErrors(['email']);

    expect(User::count())->toBe(0);
});

test('the school domain comes from configuration', function () {
    config(['academy.school_email_domain' => 'other.edu']);

    register(['email' => 'a@sic.edu.ph'])->assertHasErrors(['email']);
    register(['email' => 'a@other.edu'])->assertHasNoErrors();
});

test('registration needs a student number and it must be unique', function () {
    register(['student_no' => ''])->assertHasErrors(['student_no']);

    User::factory()->create(['student_no' => '2026-12345']);
    register()->assertHasErrors(['student_no']);
});

test('registration cannot create a staff account', function () {
    register();

    expect(User::where('email', 'test.student@sic.edu.ph')->first()->role)->toBe(UserRole::Student);
});
