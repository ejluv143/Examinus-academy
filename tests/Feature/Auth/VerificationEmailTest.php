<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('the verification email is branded and carries the signed link', function () {
    $user = User::factory()->unverified()->create(['name' => 'Maria Santos']);

    $html = (string) (new VerifyEmail)->toMail($user)->render();

    expect($html)
        ->toContain('Welcome, Maria. Confirm your email.')
        ->toContain('Verify email address')
        ->toContain('/verify-email/'.$user->id.'/')
        ->toContain('signature=')
        ->toContain('minutes')
        ->toContain('signed approval') // the hero line
        ->toContain(route('legal.privacy')); // footer links
});

test('registering sends the verification email', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $user->sendEmailVerificationNotification();

    Notification::assertSentTo($user, VerifyEmail::class);
});
