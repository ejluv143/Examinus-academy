<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;
use RuntimeException;

test('registration screen can be rendered', function () {
    $this->get('/register?role=student')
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
        'password' => 'a-strong-passphrase-42',
        'password_confirmation' => 'a-strong-passphrase-42',
        'agreed' => true,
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

test('the form offers student and teacher / adviser', function () {
    $this->get('/register?role=student')->assertSee('Teacher / Adviser')->assertSee('Student');
});

test('a teacher or adviser registers without a student number and is signed in as faculty', function () {
    $component = register(['type' => 'adviser', 'student_no' => '', 'name' => 'Prof Adviser', 'email' => 'prof@sic.edu.ph']);

    $component->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    $user = User::where('email', 'prof@sic.edu.ph')->first();
    expect($user->role)->toBe(UserRole::Faculty)->and($user->student_no)->toBeNull()->and($user->hasVerifiedEmail())->toBeFalse();
});

test('an adviser registration still needs a school email and a student cannot skip the student number', function () {
    register(['type' => 'adviser', 'student_no' => '', 'email' => 'prof@gmail.com'])->assertHasErrors('email');
    register(['type' => 'student', 'student_no' => ''])->assertHasErrors('student_no');
    register(['type' => 'coordinator'])->assertHasErrors('type');
    expect(User::count())->toBe(0);
});

test('the chosen role is in the address', function () {
    $this->get('/register')->assertRedirect('/register?role=student');
    $this->get('/register?role=nonsense')->assertRedirect('/register?role=student');
    $this->get('/register?role=student')->assertOk()->assertSee('Student number');
    $this->get('/register?role=adviser')->assertOk()->assertSee('Verify your email, then you can review')->assertDontSee('Student number');
});

test('the password field shows a strength meter and the rules', function () {
    $this->get('/register?role=student')
        ->assertSee('Password strength')->assertSee('At least 12 characters')->assertSee('A letter')->assertSee('A number')
        ->assertSee('A special character')->assertSee('Upper and lower case');
    $this->get('/register?role=adviser')->assertSee('Password strength');
});

test('the confirm field shows whether the passwords match', function () {
    $this->get('/register?role=student')->assertSee('Passwords match')->assertSee('Passwords do not match');
});

test('registration requires agreeing to the terms and privacy policy', function () {
    register(['agreed' => false])->assertHasErrors(['agreed' => 'accepted']);

    $this->assertGuest();
    expect(User::where('email', 'test.student@sic.edu.ph')->exists())->toBeFalse();
});

test('with email confirmation off, sign-up needs no email and the account is confirmed', function () {
    Notification::fake();
    config(['academy.require_email_verification' => false]);

    Volt::test('pages.auth.register')->set('type', 'student')->set('name', 'Una Confirm')->set('student_no', 'S-2026-777')->set('email', 'una@sic.edu.ph')
        ->set('password', 'Correct-Horse-9')->set('password_confirmation', 'Correct-Horse-9')->set('agreed', true)->call('register')->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

    $una = User::where('email', 'una@sic.edu.ph')->first();
    expect($una->email_verified_at)->not->toBeNull()->and($una->hasVerifiedEmail())->toBeTrue();
    Notification::assertNothingSent();
});

test('a broken mail sender does not fail the sign-up', function () {
    config(['academy.require_email_verification' => true]);
    Event::listen(Registered::class, fn () => throw new RuntimeException('Gmail sign-in failed: Token has been expired or revoked.'));

    Volt::test('pages.auth.register')->set('type', 'student')->set('name', 'Una Confirm')->set('student_no', 'S-2026-778')->set('email', 'una2@sic.edu.ph')
        ->set('password', 'Correct-Horse-9')->set('password_confirmation', 'Correct-Horse-9')->set('agreed', true)->call('register')->assertHasNoErrors();

    expect(User::where('email', 'una2@sic.edu.ph')->exists())->toBeTrue();
    $this->assertAuthenticated();
});
