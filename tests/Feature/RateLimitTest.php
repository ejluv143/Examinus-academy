<?php

use App\Models\User;
use App\Support\RateLimits;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

beforeEach(fn () => RateLimiter::clear('x'));

test('the baseline counts the signed-in person, or the visitor address', function () {
    $limit = RateLimiter::limiter('web')(Request::create('/login', 'GET', server: ['REMOTE_ADDR' => '203.0.113.9']));
    expect($limit->maxAttempts)->toBe(300)->and($limit->key)->toBe('ip:203.0.113.9');

    $user = User::factory()->create();
    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => $user);
    expect(RateLimits::who($request))->toBe('user:'.$user->id);
});

test('the web group, the data endpoint and the upload routes carry their limits', function () {
    expect(app('router')->getMiddlewareGroups()['web'])->toContain('throttle:web');
    expect(config('lighthouse.route.middleware'))->toContain('throttle:graphql');
    foreach (['student.documents.store', 'profile.photo.store'] as $name) {
        expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('throttle:uploads');
    }
});

test('resending the verification email is limited to one a minute per person', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    Volt::test('pages.auth.verify-email')->call('sendVerification')->assertHasNoErrors();
    Volt::test('pages.auth.verify-email')->call('sendVerification')->assertHasErrors('resend');

    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

test('resending from the profile page shares the same limit', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')->call('sendVerification')->assertHasNoErrors();
    Volt::test('pages.auth.verify-email')->call('sendVerification')->assertHasErrors('resend');
    Volt::test('profile.update-profile-information-form')->call('sendVerification')->assertHasErrors('resend');

    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

test('forgot password is limited per email', function () {
    Notification::fake();
    config(['auth.passwords.users.throttle' => 0]); // the password broker's own 60 s wait is not under test here
    $user = User::factory()->create(['email' => 'forgetful@school.test']);

    foreach (range(1, 3) as $i) {
        Volt::test('pages.auth.forgot-password')->set('email', 'forgetful@school.test')->call('sendPasswordResetLink')->assertHasNoErrors('email');
    }
    Volt::test('pages.auth.forgot-password')->set('email', 'forgetful@school.test')->call('sendPasswordResetLink')->assertHasErrors('email');
});

test('registration is limited per address', function () {
    foreach (range(1, 30) as $i) {
        Volt::test('pages.auth.register')->call('register');
    }

    $component = Volt::test('pages.auth.register')->call('register');
    expect(collect($component->errors()->get('email'))->join(' '))->toContain('Too many sign-up attempts');
});

test('sign-in is limited per address across accounts', function () {
    foreach (range(1, 40) as $i) {
        Volt::test('pages.auth.login')->set('form.email', "nobody{$i}@school.test")->set('form.password', 'wrong')->call('login');
    }

    $component = Volt::test('pages.auth.login')->set('form.email', 'another@school.test')->set('form.password', 'wrong')->call('login');
    expect(collect($component->errors()->get('form.email'))->join(' '))->toContain('Too many sign-in attempts');
});

test('a super admin cannot create staff accounts without limit', function () {
    Notification::fake();
    $boss = User::factory()->superAdmin()->create();

    foreach (range(1, 30) as $i) {
        $this->actingAs($boss)->post('/super-admin/users', ['name' => 'Staff '.$i, 'email' => "staff{$i}@school.test", 'role' => 'faculty'])->assertSessionHasNoErrors();
    }

    $this->actingAs($boss)->post('/super-admin/users', ['name' => 'One Too Many', 'email' => 'extra@school.test', 'role' => 'faculty'])->assertSessionHasErrors('email');
    expect(User::where('email', 'extra@school.test')->exists())->toBeFalse();
});
