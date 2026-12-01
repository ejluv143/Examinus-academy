<?php

use App\Models\User;
use App\Services\LiveLog;

beforeEach(function () {
    $this->logFile = storage_path('framework/testing/live-'.uniqid().'.log');
    @mkdir(dirname($this->logFile), 0777, true);
    config(['logging.channels.live.path' => $this->logFile]);
});

afterEach(function () {
    @unlink($this->logFile);
    @unlink($this->logFile.'.1');
});

function liveLine(string $level, string $message, string $at = '2026-12-01 07:49:21'): string
{
    return "[{$at}] production.{$level}: {$message}\n";
}

test('every request becomes one log line without its query string', function () {
    $this->get('/login?email=someone@school.test&password=hunter2')->assertOk();

    $log = file_get_contents($this->logFile);
    expect($log)->toContain('GET /login 200')->toContain('user:-')->toContain('ip:')
        ->not->toContain('hunter2')->not->toContain('someone@school.test');
});

test('health checks and the log page\'s own polling are not logged', function () {
    $boss = User::factory()->superAdmin()->create();
    $this->actingAs($boss)->getJson('/super-admin/logs/feed')->assertOk();
    $this->get('/up');

    expect(is_file($this->logFile) ? file_get_contents($this->logFile) : '')->not->toContain('logs/feed')->not->toContain('GET /up');
});

test('tokens in links are masked', function () {
    $this->get('/reset-password/abcdef0123456789secrettoken');

    $log = file_get_contents($this->logFile);
    expect($log)->toContain('/reset-password/[token]')->not->toContain('secrettoken');
});

test('the reader returns the tail first and then only what is new', function () {
    file_put_contents($this->logFile, liveLine('INFO', 'GET /a 200 5ms user:1 ip:1.1.1.1').liveLine('ERROR', 'Boom happened')."#0 /var/www/html/app/X.php(10): fail()\n#1 {main}\n");
    $log = app(LiveLog::class);

    $first = $log->read(null);
    expect($first['entries'])->toHaveCount(2)
        ->and($first['entries'][1]['level'])->toBe('ERROR')
        ->and($first['entries'][1]['detail'])->toContain('#0 /var/www/html/app/X.php')
        ->and($first['entries'][0]['kind'])->toBe('request');

    expect($log->read($first['offset'])['entries'])->toBeEmpty();

    file_put_contents($this->logFile, liveLine('WARNING', 'Disk almost full'), FILE_APPEND);
    $next = $log->read($first['offset']);
    expect($next['entries'])->toHaveCount(1)->and($next['entries'][0]['message'])->toBe('Disk almost full');
});

test('filters and search narrow the lines', function () {
    file_put_contents($this->logFile, liveLine('INFO', 'GET /dashboard 200 9ms user:1 ip:1.1.1.1').liveLine('WARNING', 'POST /login 419 3ms user:- ip:2.2.2.2').liveLine('ERROR', 'Mail failed').liveLine('INFO', 'Queue started'));
    $log = app(LiveLog::class);

    expect($log->read(null, 'error')['entries'])->toHaveCount(1)
        ->and($log->read(null, 'warning')['entries'])->toHaveCount(1)
        ->and($log->read(null, 'request')['entries'])->toHaveCount(2)
        ->and($log->read(null, 'all', 'mail')['entries'])->toHaveCount(1)
        ->and($log->read(null, 'all', 'MAIL FAILED')['entries'][0]['message'])->toBe('Mail failed');
});

test('credentials are masked when the log is shown', function () {
    // All values here are made up.
    file_put_contents($this->logFile, liveLine('ERROR', 'Request failed password=hunter2 Authorization: Bearer abc.def-123 client_secret=FAKESECRET99 rnd_FAKEKEYabcdefghij0123456789 signature=deadbeef01'));

    $message = app(LiveLog::class)->read(null)['entries'][0]['message'];
    expect($message)->not->toContain('hunter2')->not->toContain('abc.def-123')->not->toContain('FAKESECRET99')->not->toContain('rnd_FAKEKEY')->not->toContain('deadbeef01')
        ->toContain('[hidden]');
});

test('a big file is started afresh and the reader recovers', function () {
    config(['academy.live_log.max_kb' => 1]);
    file_put_contents($this->logFile, str_repeat(liveLine('INFO', 'GET /x 200 1ms user:1 ip:1.1.1.1'), 60));
    $log = app(LiveLog::class);
    $offset = $log->read(null)['offset'];

    $log->rotateIfBig();
    expect(is_file($this->logFile.'.1'))->toBeTrue()->and(is_file($this->logFile))->toBeFalse();

    file_put_contents($this->logFile, liveLine('INFO', 'fresh'));
    $after = $log->read($offset);
    expect($after['reset'])->toBeTrue()->and($after['entries'][0]['message'])->toBe('fresh');
});

test('only a super admin can open the logs and its feed', function () {
    $boss = User::factory()->superAdmin()->create();

    $this->actingAs($boss)->get('/super-admin/logs')->assertOk()->assertSee('Live tail')->assertSee('Search logs');
    $this->actingAs($boss)->getJson('/super-admin/logs/feed?filter=error&q=boom')->assertOk()->assertJsonStructure(['entries', 'offset', 'reset']);
    $this->actingAs($boss)->getJson('/super-admin/logs/feed?filter=nonsense')->assertStatus(422);

    foreach (['admin', 'coordinator', 'faculty', 'student'] as $role) {
        $user = User::factory()->{$role}()->create();
        $this->actingAs($user)->get('/super-admin/logs')->assertForbidden();
        $this->actingAs($user)->getJson('/super-admin/logs/feed')->assertForbidden();
    }
});

test('a signed-out visitor is sent to sign in', function () {
    $this->get('/super-admin/logs')->assertRedirect('/login');
});

test('the super admin menu links to the logs', function () {
    $boss = User::factory()->superAdmin()->create();

    $this->actingAs($boss)->get('/super-admin')->assertOk()->assertSee(route('super-admin.logs.index'), false);
});
