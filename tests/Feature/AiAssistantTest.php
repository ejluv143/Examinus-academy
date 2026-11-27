<?php

use App\Exceptions\RuleViolation;
use App\Models\Comment;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Models\UserAiSetting;
use App\Services\AiService;
use App\Services\ProjectService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->teacher = User::factory()->faculty()->create();
    $project = app(ProjectService::class)->forTeam($this->team);
    ProjectStaff::create(['project_id' => $project->id, 'user_id' => $this->teacher->id, 'type' => 'adviser']);
    $this->doc = Document::create(['project_id' => $project->id, 'deliverable' => 'D4']);
});

function connect(User $u, string $provider = 'anthropic', string $key = 'sk-test-1234567890'): UserAiSetting
{
    return app(AiService::class)->save($u, $provider, config("ai.providers.$provider.model"), $key);
}

test('the AI section is in settings for faculty only', function () {
    $this->actingAs($this->teacher)->get('/settings')->assertOk()->assertSeeVolt('profile.ai-assistant-form');
    $this->actingAs($this->team->activeMembers()->first()->user)->get('/settings')->assertOk()->assertDontSeeVolt('profile.ai-assistant-form');
});

test('a key is stored encrypted, only its last characters are kept readable, and it is audited without the key', function () {
    $setting = connect($this->teacher);

    expect(DB::table('user_ai_settings')->value('api_key'))->not->toContain('sk-test')
        ->and($setting->fresh()->api_key)->toBe('sk-test-1234567890')
        ->and($setting->key_hint)->toBe('7890')
        ->and(json_encode($setting->toArray()))->not->toContain('sk-test');
    expect(json_encode(Event::where('type', 'ai.connected')->first()->after))->not->toContain('sk-test');
});

test('settings are validated and a provider change needs its own key', function () {
    $ai = app(AiService::class);
    expect(fn () => $ai->save($this->teacher, 'nope', 'm1', 'sk-test-1234567890'))->toThrow(RuleViolation::class, 'Choose');
    expect(fn () => $ai->save($this->teacher, 'openai', 'bad model/../x', 'sk-test-1234567890'))->toThrow(RuleViolation::class, 'model name');
    expect(fn () => $ai->save($this->teacher, 'openai', 'gpt-4.1', ''))->toThrow(RuleViolation::class, 'Paste your API key');

    connect($this->teacher);
    $ai->save($this->teacher->fresh(), 'anthropic', 'claude-sonnet-5-5', '');   // keeps the key
    expect($this->teacher->fresh()->aiSetting->api_key)->toBe('sk-test-1234567890');
    expect(fn () => $ai->save($this->teacher->fresh(), 'gemini', 'gemini-2.5-flash', ''))->toThrow(RuleViolation::class, 'new provider');
});

test('the settings form saves, tests and removes the connection', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['text' => 'OK']]])]);
    $this->actingAs($this->teacher);

    Volt::test('profile.ai-assistant-form')->set('provider', 'anthropic')->set('model', 'claude-sonnet-5-5')->set('api_key', 'sk-test-1234567890')->call('save')
        ->assertSet('problem', null)->assertSet('api_key', '')->call('test')->assertSee('Connected');
    Http::assertSent(fn ($r) => $r->hasHeader('x-api-key', 'sk-test-1234567890') && str_contains($r->url(), 'api.anthropic.com'));

    Volt::test('profile.ai-assistant-form')->call('remove');
    expect(UserAiSetting::count())->toBe(0);
});

test('each provider is called on its own fixed endpoint with its own auth', function () {
    Http::fake([
        'api.anthropic.com/*' => Http::response(['content' => [['text' => 'OK']]]),
        'api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'OK']]]]),
        'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'OK']]]]]]),
    ]);

    foreach (['anthropic', 'openai', 'gemini'] as $p) {
        $u = User::factory()->faculty()->create();
        app(AiService::class)->test(connect($u, $p));
    }

    Http::assertSent(fn ($r) => str_contains($r->url(), 'api.openai.com') && $r->hasHeader('Authorization', 'Bearer sk-test-1234567890'));
    Http::assertSent(fn ($r) => str_contains($r->url(), 'models/gemini-2.5-flash:generateContent') && $r->hasHeader('x-goog-api-key', 'sk-test-1234567890'));
});

test('provider errors become plain messages and never include the key', function (int $status, string $text) {
    Http::fake(['*' => Http::response(['error' => 'sk-test-1234567890 leaked'], $status)]);
    $setting = connect($this->teacher);

    try {
        app(AiService::class)->test($setting);
        $this->fail('expected a RuleViolation');
    } catch (RuleViolation $e) {
        expect($e->getMessage())->toContain($text)->not->toContain('sk-test');
    }
})->with([[401, 'rejected the key'], [404, 'does not know the model'], [429, 'quota'], [500, 'returned an error']]);

test('the AI answer is parsed into at most a few safe suggestions', function () {
    $ai = app(AiService::class);
    $out = $ai->parse("```json\n".json_encode([['page' => 3, 'comment' => 'State the scope.'], ['page' => 'x', 'comment' => 'General point'], ['comment' => ''], 'junk'])."\n```");

    expect($out)->toBe([['page' => 3, 'comment' => 'State the scope.'], ['page' => null, 'comment' => 'General point']]);
    expect(fn () => $ai->parse('not json'))->toThrow(RuleViolation::class);
    expect(count($ai->parse(json_encode(array_fill(0, 20, ['page' => 1, 'comment' => 'x'])))))->toBe(config('ai.max_suggestions'));
});

test('suggesting needs a connection, a faculty member who may view the file, and posts nothing', function () {
    $version = DocumentVersion::create(['document_id' => $this->doc->id, 'number' => 1, 'path' => 'x/manuscript.pdf', 'original_name' => 'manuscript.pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat('a', 64), 'uploaded_by' => $this->team->activeMembers()->first()->user->id]);

    $this->actingAs($this->teacher)->postJson(route('reviews.suggest', $version))->assertStatus(422)->assertJsonPath('message', 'Connect your AI in Settings first.');

    connect($this->teacher);
    $stranger = User::factory()->faculty()->create();
    connect($stranger);
    $this->actingAs($stranger)->postJson(route('reviews.suggest', $version))->assertForbidden();
    $this->actingAs($this->team->activeMembers()->first()->user)->postJson(route('reviews.suggest', $version))->assertForbidden();
    $this->actingAs(User::factory()->coordinator()->create())->postJson(route('reviews.suggest', $version))->assertForbidden();

    expect(Comment::count())->toBe(0);
});

test('the review page offers suggestions to a connected teacher and a link to settings otherwise', function () {
    $version = DocumentVersion::create(['document_id' => $this->doc->id, 'number' => 1, 'path' => 'x/manuscript.pdf', 'original_name' => 'manuscript.pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat('a', 64), 'uploaded_by' => $this->team->activeMembers()->first()->user->id]);

    $this->actingAs($this->teacher)->get(route('reviews.show', $version))->assertOk()->assertSee('Use my own Claude, ChatGPT or Gemini chat')->assertDontSee('Suggest comments with');
    connect($this->teacher);
    $this->actingAs($this->teacher->fresh())->get(route('reviews.show', $version))->assertOk()->assertSee('Suggest comments with Anthropic')->assertSee('Or use my own chat');
});

test('the chat prompt carries the manuscript text and works with no API key', function () {
    $pdf = tmpPdf('Chapter one explains the scope of the capstone tracking system in detail for reviewers.');
    Storage::disk('local')->put('x/m.pdf', $pdf);
    $version = DocumentVersion::create(['document_id' => $this->doc->id, 'number' => 1, 'path' => 'x/m.pdf', 'original_name' => 'm.pdf', 'mime' => 'application/pdf', 'size' => strlen($pdf), 'sha256' => hash('sha256', $pdf), 'uploaded_by' => $this->team->activeMembers()->first()->user->id]);

    $res = $this->actingAs($this->teacher)->getJson(route('reviews.prompt', $version))->assertOk();
    expect($res->json('prompt'))->toContain('[Page 1]')->toContain('scope of the capstone tracking system')->toContain('MANUSCRIPT START');

    $this->actingAs(User::factory()->faculty()->create())->getJson(route('reviews.prompt', $version))->assertForbidden();
    $this->actingAs($this->team->activeMembers()->first()->user)->getJson(route('reviews.prompt', $version))->assertForbidden();
});

test('a pasted chat answer becomes suggestions even with talk around the JSON, and posts nothing', function () {
    $version = DocumentVersion::create(['document_id' => $this->doc->id, 'number' => 1, 'path' => 'x/m.pdf', 'original_name' => 'm.pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat('a', 64), 'uploaded_by' => $this->team->activeMembers()->first()->user->id]);
    $answer = "Sure! Here are my suggestions:\n```json\n".json_encode([['page' => 2, 'comment' => 'Define the scope.']])."\n```\nHope that helps.";

    $this->actingAs($this->teacher)->postJson(route('reviews.parse', $version), ['answer' => $answer])
        ->assertOk()->assertJsonPath('suggestions.0.page', 2)->assertJsonPath('suggestions.0.comment', 'Define the scope.');
    $this->actingAs($this->teacher)->postJson(route('reviews.parse', $version), ['answer' => 'I cannot help'])->assertStatus(422);
    $this->actingAs($this->teacher)->postJson(route('reviews.parse', $version), ['answer' => ''])->assertStatus(422);
    $this->actingAs(User::factory()->faculty()->create())->postJson(route('reviews.parse', $version), ['answer' => $answer])->assertForbidden();

    expect(Comment::count())->toBe(0);
});

/** A minimal one-page PDF with the given text. */
function tmpPdf(string $text): string
{
    $stream = "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
    $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>', '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
    $out = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objs as $i => $o) {
        $offsets[] = strlen($out);
        $out .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
    }
    $xref = strlen($out);
    $out .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
    foreach ($offsets as $off) {
        $out .= sprintf("%010d 00000 n \n", $off);
    }

    return $out."trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
}
