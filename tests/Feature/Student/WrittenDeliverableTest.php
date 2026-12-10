<?php

use App\Enums\Deliverable;
use App\Exceptions\RuleViolation;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\SubmissionService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->member = $this->team->activeMembers()->first()->user;
    $this->project = app(ProjectService::class)->forTeam($this->team);
});

/** Writing happens in My Documents; sending a document in is what saves a written version. */
function writeTo(string $code, string $content, ?string $note = null): TestResponse
{
    $doc = StudentDocument::create(['user_id' => auth()->id(), 'title' => 'Draft', 'content' => $content]);

    return gql('mutation($id: ID!, $n: String) { submitMyDocument(id: $id, code: "'.$code.'", note: $n) { number originalName isWritten humanSize } }', ['id' => $doc->id, 'n' => $note]);
}

test('a team member writes a deliverable in the app and it is saved as a PDF version', function () {
    $this->actingAs($this->member);

    writeTo('D4', "# Chapter 1\n\nThe **problem** and its background.\n\n- one\n- two", 'First draft')
        ->assertJsonPath('data.submitMyDocument.number', 1)
        ->assertJsonPath('data.submitMyDocument.isWritten', true);

    $version = DocumentVersion::sole();
    expect($version->isPdf())->toBeTrue()
        ->and($version->mime)->toBe('application/pdf')
        ->and($version->source)->toContain('# Chapter 1')
        ->and($version->note)->toBe('First draft')
        ->and($version->uploaded_by)->toBe($this->member->id)
        ->and($version->path)->toStartWith('submissions/'.$this->project->id.'/D4/');
    $stored = Storage::disk('local')->get($version->path);
    expect(substr($stored, 0, 5))->toBe('%PDF-')
        ->and($version->sha256)->toBe(hash('sha256', $stored))
        ->and($version->size)->toBe(strlen($stored));
    expect(Event::where('type', 'document.written')->count())->toBe(1);
});

test('each save is a new version and the latest text comes back to edit', function () {
    $this->actingAs($this->member);
    writeTo('D4', 'First text');
    writeTo('D4', 'Second text')->assertJsonPath('data.submitMyDocument.number', 2);

    $d4 = collect(gql('{ deliverables { code versions { number isWritten } } }')->json('data.deliverables'))->firstWhere('code', 'D4');
    expect(collect($d4['versions'])->pluck('number')->all())->toBe([2, 1])
        ->and(app(SubmissionService::class)->writtenSource($this->project, Deliverable::D4))->toBe('Second text');
});

test('saving the same text again is refused', function () {
    $this->actingAs($this->member);
    writeTo('D4', 'Same text');

    writeTo('D4', "Same text\n")->assertJsonPath('errors.0.message', 'Nothing changed since version 1.');
    expect(DocumentVersion::count())->toBe(1);
});

test('an empty document is refused', function () {
    $this->actingAs($this->member);

    // Laravel turns blank text into null, so the API refuses it before the service does; either way nothing is saved.
    writeTo('D4', "  \n ")->assertJsonPath('errors.0.message', fn ($m) => is_string($m));
    expect(DocumentVersion::count())->toBe(0);

    // Text that only looks empty to the service (blank Markdown).
    expect(fn () => app(SubmissionService::class)->write($this->project, Deliverable::D4, "\u{00A0}", $this->member))
        ->not->toThrow(RuleViolation::class);
});

test('only deliverables that are normal PDFs can be written', function () {
    $this->actingAs($this->member);

    foreach (['D7', 'D11', 'D18', 'D1', 'D19'] as $code) {
        writeTo($code, 'Text')->assertJsonPath('errors.0.message', "$code cannot be written in the app. Upload the file instead.");
    }
    writeTo('D21', 'Text')->assertJsonPath('data.submitMyDocument.number', 1);
    expect(collect(Deliverable::cases())->filter->canWrite()->map->value->sort()->values()->all())->toBe(['D15', 'D16', 'D21', 'D22', 'D23', 'D24', 'D4']);
});

test('raw HTML in the text does not break the PDF', function () {
    $this->actingAs($this->member);

    writeTo('D4', "<script>alert(1)</script>\n\n<img src=\"http://example.com/x.png\">\n\n[x](javascript:alert(1))\n\nPlain text.")
        ->assertJsonPath('data.submitMyDocument.number', 1);
    expect(substr(Storage::disk('local')->get(DocumentVersion::sole()->path), 0, 5))->toBe('%PDF-');
});

test('someone outside the team cannot write, and a guest cannot either', function () {
    $this->actingAs(User::factory()->create());
    writeTo('D4', 'Text')->assertJsonPath('errors.0.message', fn ($m) => is_string($m));
    expect(DocumentVersion::count())->toBe(0);

    auth()->forgetGuards();
    $this->app['auth']->forgetGuards();
    $this->postJson('/graphql', ['query' => 'mutation { submitMyDocument(id: 1, code: "D4") { number } }'])->assertJsonPath('errors.0.message', fn ($m) => is_string($m));
});
