<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Volt\Volt;
use RuntimeException;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('verification.done', absolute: false));
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the confirmation page after verifying offers to sign in, and signs the person out when they continue', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/email-verified')->assertOk()->assertSee('Email verified')->assertSee('Continue to sign in');

    $this->actingAs($user)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('the confirmation page is only for signed-in people', function () {
    $this->get('/email-verified')->assertRedirect('/login');
});

test('a broken mail sender does not fail the resend button', function () {
    config(['academy.require_email_verification' => true]);
    $user = User::factory()->unverified()->create();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('Gmail sign-in failed'));

    $this->actingAs($user);
    Volt::test('pages.auth.verify-email')->call('sendVerification')->assertSee('We could not send the email right now');
});
