<?php

test('the terms and privacy pages are public', function () {
    $this->get('/terms')->assertOk()->assertSee('Terms of Service');
    $this->get('/privacy')->assertOk()->assertSee('Privacy Policy')->assertSee('We do not sell your data');
});

test('the sign-in page does not carry the legal card', function () {
    $this->get('/login')->assertOk()->assertDontSee('By continuing you agree to our');
});

test('the registration page asks for agreement with the terms and privacy policy', function () {
    $this->get('/register?role=student')->assertOk()
        ->assertSee(route('legal.terms'), false)
        ->assertSee(route('legal.privacy'), false)
        ->assertSee('By continuing you agree to our');
});

test('the other pages do not carry the card', function () {
    $this->get('/forgot-password')->assertOk()->assertDontSee('By continuing you agree to our');
});
