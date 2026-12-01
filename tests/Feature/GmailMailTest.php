<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Cache::flush();
    config([
        'mail.default' => 'gmail',
        'services.gmail.client_id' => 'cid',
        'services.gmail.client_secret' => 'csecret',
        'services.gmail.refresh_token' => 'rtoken',
    ]);
});

function sendTestMail(): void
{
    Mail::raw('Hello there', fn ($m) => $m->from('sender@example.com')->to('student@example.com')->subject('Verify'));
}

test('the gmail mailer exchanges the refresh token and posts the message to the Gmail API', function () {
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at-1']),
        'gmail.googleapis.com/*' => Http::response(['id' => 'm1']),
    ]);

    sendTestMail();

    Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/token')
        && $r['grant_type'] === 'refresh_token' && $r['refresh_token'] === 'rtoken');
    Http::assertSent(function ($r) {
        if (! str_contains($r->url(), 'gmail.googleapis.com')) {
            return false;
        }
        $mime = base64_decode(strtr($r['raw'], '-_', '+/'));

        return $r->hasHeader('Authorization', 'Bearer at-1')
            && str_contains($mime, 'Subject: Verify')
            && str_contains($mime, 'student@example.com');
    });
});

test('the access token is reused between sends', function () {
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at-1']),
        'gmail.googleapis.com/*' => Http::response(['id' => 'm1']),
    ]);

    sendTestMail();
    sendTestMail();

    Http::assertSentCount(3); // one token request, two sends
});

test('a rejected sign-in fails loudly', function () {
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_grant', 'error_description' => 'Token has been expired or revoked.'], 400)]);

    expect(fn () => sendTestMail())->toThrow(Exception::class, 'Gmail sign-in failed: Token has been expired or revoked.');
});

test('a rejected send reports Google\'s message without leaking secrets', function () {
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at-2']),
        'gmail.googleapis.com/*' => Http::response(['error' => ['message' => 'Daily user sending limit exceeded.']], 429),
    ]);

    try {
        sendTestMail();
    } catch (Exception $e) {
        expect($e->getMessage())->toContain('Daily user sending limit exceeded.')->not->toContain('rtoken')->not->toContain('csecret')->not->toContain('at-2');

        return;
    }
    $this->fail('Expected the send to fail.');
});
