<?php

use App\Models\DocumentVersion;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\DocumentRenderer;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->member = $this->team->activeMembers()->first()->user;
});

function saveDoc(?string $id, string $title, string $content)
{
    return gql('mutation($id: ID, $t: String, $c: String) { saveMyDocument(id: $id, title: $t, content: $c) { id title content wordCount } }', ['id' => $id, 't' => $title, 'c' => $content]);
}

test('a student creates, edits, lists and deletes their own documents', function () {
    $this->actingAs($this->member);

    $id = (string) saveDoc(null, 'Chapter 1', "# Intro\n\nSome words here.")->assertJsonPath('data.saveMyDocument.title', 'Chapter 1')->json('data.saveMyDocument.id');
    saveDoc($id, 'Chapter 1 draft', "# Intro\n\nMore words than before here.")->assertJsonPath('data.saveMyDocument.title', 'Chapter 1 draft');

    $list = gql('{ myDocuments { id title content wordCount } }')->json('data.myDocuments');
    expect($list)->toHaveCount(1)->and($list[0]['content'])->toBe('')->and($list[0]['wordCount'])->toBeGreaterThan(3);
    gql('query($id: ID!) { myDocument(id: $id) { content } }', ['id' => $id])->assertJsonPath('data.myDocument.content', "# Intro\n\nMore words than before here.");

    gql('mutation($id: ID!) { deleteMyDocument(id: $id) }', ['id' => $id])->assertJsonPath('data.deleteMyDocument', true);
    expect(StudentDocument::count())->toBe(0);
});

test('a blank new document gets a default title and empty text', function () {
    $this->actingAs($this->member);

    saveDoc(null, '', '')->assertJsonPath('data.saveMyDocument.title', 'Untitled document')->assertJsonPath('data.saveMyDocument.content', '');
});

test('documents are private to their owner', function () {
    $mine = StudentDocument::create(['user_id' => $this->member->id, 'title' => 'Mine', 'content' => 'secret']);
    $other = User::factory()->create();

    $this->actingAs($other);
    expect(gql('{ myDocuments { id } }')->json('data.myDocuments'))->toBe([]);
    gql('query($id: ID!) { myDocument(id: $id) { title } }', ['id' => $mine->id])->assertJsonPath('data.myDocument', null);
    saveDoc($mine->id, 'Taken', 'x')->assertJsonPath('errors.0.message', fn ($m) => is_string($m));
    gql('mutation($id: ID!) { deleteMyDocument(id: $id) }', ['id' => $mine->id])->assertJsonPath('data.deleteMyDocument', false);
    $this->get(route('student.documents.show', $mine))->assertNotFound();
    $this->get(route('student.documents.download', [$mine, 'pdf']))->assertNotFound();
    expect($mine->fresh()->title)->toBe('Mine');
});

test('the pages load and a document downloads as a PDF and as a Word file', function () {
    $doc = StudentDocument::create(['user_id' => $this->member->id, 'title' => 'My Manuscript', 'content' => "# Heading\n\nHello **world**.\n\n- a\n- b\n\n| x | y |\n|---|---|\n| 1 | 2 |"]);
    $this->actingAs($this->member);

    $this->get(route('student.documents.index'))->assertOk()->assertSee('documentsApp()', false);
    $this->get(route('student.documents.show', $doc))->assertOk()->assertSee('documentApp(', false);

    $pdf = $this->get(route('student.documents.download', [$doc, 'pdf']));
    $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 5))->toBe('%PDF-')->and($pdf->headers->get('Content-Disposition'))->toContain('my-manuscript.pdf');

    $docx = $this->get(route('student.documents.download', [$doc, 'docx']));
    $docx->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    $file = tempnam(sys_get_temp_dir(), 'dx');
    file_put_contents($file, $docx->getContent());
    $zip = new ZipArchive;
    expect($zip->open($file))->toBeTrue();
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    unlink($file);
    expect($xml)->toContain('Heading')->toContain('world');
});

test('a document is sent in as the next version of a deliverable', function () {
    $doc = StudentDocument::create(['user_id' => $this->member->id, 'title' => 'Manuscript', 'content' => "# Chapter 1\n\nText."]);
    $this->actingAs($this->member);

    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4", note: "From my documents") { number isWritten } }', ['id' => $doc->id])
        ->assertJsonPath('data.submitMyDocument.number', 1)->assertJsonPath('data.submitMyDocument.isWritten', true);

    $version = DocumentVersion::sole();
    expect($version->source)->toBe("# Chapter 1\n\nText.")->and($version->note)->toBe('From my documents');

    $other = StudentDocument::create(['user_id' => $this->member->id, 'title' => 'Another', 'content' => 'Text.']);
    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D11") { number } }', ['id' => $other->id])
        ->assertJsonPath('errors.0.message', 'D11 cannot be written in the app. Upload the file instead.');
});

test('a student with no team can still write, but cannot send in', function () {
    $solo = User::factory()->create();
    $doc = StudentDocument::create(['user_id' => $solo->id, 'title' => 'Draft', 'content' => 'Text']);
    $this->actingAs($solo);

    $this->get(route('student.documents.show', $doc))->assertOk();
    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $doc->id])->assertJsonPath('errors.0.message', fn ($m) => is_string($m));
    expect(DocumentVersion::count())->toBe(0);
});

function wordDoc(User $user): StudentDocument
{
    return StudentDocument::create(['user_id' => $user->id, 'title' => 'Word doc', 'kind' => 'word', 'content' => '']);
}

/** Built once: a .docx carries the time it was made, so two builds a second apart are not the same bytes. */
function docxBytes(): string
{
    static $bytes = null;

    return $bytes ??= app(DocumentRenderer::class)->docx('T', "# Saved from WordCraft\n\nBody.");
}

test('a word document opens the WordCraft page and starts from a blank .docx', function () {
    $doc = wordDoc($this->member);
    $this->actingAs($this->member);

    gql('mutation { saveMyDocument(title: "Report", content: "", kind: "word") { id kind pdfUrl } }')
        ->assertJsonPath('data.saveMyDocument.kind', 'word')->assertJsonPath('data.saveMyDocument.pdfUrl', null);
    $this->get(route('student.documents.show', $doc))->assertOk()->assertSee('wordApp(', false)->assertSee('wordcraft/index.html?host=parent', false);

    $file = $this->get(route('student.documents.file', $doc));
    $file->assertOk();
    expect(substr($file->getContent(), 0, 2))->toBe('PK');
    $this->get(route('student.documents.download', [$doc, 'pdf']))->assertNotFound();
});

test('WordCraft saves the .docx to the private disk and it comes back', function () {
    $doc = wordDoc($this->member);
    $this->actingAs($this->member);

    $this->call('PUT', route('student.documents.store', $doc), [], [], [], ['CONTENT_TYPE' => 'application/octet-stream'], docxBytes())->assertOk()->assertJsonPath('saved', true);

    $doc->refresh();
    expect($doc->docx_path)->toStartWith('documents/'.$this->member->id.'/');
    Storage::disk('local')->assertExists($doc->docx_path);
    expect($this->get(route('student.documents.file', $doc))->getContent())->toBe(docxBytes())
        ->and($this->get(route('student.documents.download', [$doc, 'docx']))->getContent())->toBe(docxBytes());

    $this->call('PUT', route('student.documents.store', $doc), [], [], [], ['CONTENT_TYPE' => 'application/octet-stream'], docxBytes());
    expect($doc->fresh()->docx_path)->toBe($doc->docx_path);   // saving again replaces the same file
});

test('only a real Word file is accepted, and only by the owner', function () {
    $doc = wordDoc($this->member);
    $this->actingAs($this->member);

    foreach (['', 'not a docx at all', "PK\x03\x04garbage", 'x'] as $junk) {
        $this->call('PUT', route('student.documents.store', $doc), [], [], [], [], $junk)->assertStatus(422);
    }
    expect($doc->fresh()->docx_path)->toBeNull();

    auth()->forgetGuards();
    $this->actingAs(User::factory()->create());
    $this->call('PUT', route('student.documents.store', $doc), [], [], [], [], docxBytes())->assertNotFound();
    $this->get(route('student.documents.file', $doc))->assertNotFound();
});

test('a word document cannot be sent in from the server, and deleting it removes its file', function () {
    $doc = wordDoc($this->member);
    $this->actingAs($this->member);
    $this->call('PUT', route('student.documents.store', $doc), [], [], [], [], docxBytes())->assertOk();
    $path = $doc->fresh()->docx_path;

    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $doc->id])
        ->assertJsonPath('errors.0.message', 'Export this document as a PDF from the editor, then send that PDF in.');

    gql('mutation($id: ID!) { deleteMyDocument(id: $id) }', ['id' => $doc->id])->assertJsonPath('data.deleteMyDocument', true);
    Storage::disk('local')->assertMissing($path);
});

test('a document sent in is locked: no edits, no delete, no Word re-save; a copy can be revised', function () {
    $this->actingAs($this->member);
    $id = (string) saveDoc(null, 'Proposal text', "# Problem\n\nSomething worth writing down here.")->json('data.saveMyDocument.id');

    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $id])->assertJsonPath('data.submitMyDocument.number', 1);

    gql('query($id: ID!) { myDocument(id: $id) { locked submittedAs } }', ['id' => $id])
        ->assertJsonPath('data.myDocument.locked', true)->assertJsonPath('data.myDocument.submittedAs', 'D4 v1');

    saveDoc($id, 'Changed', 'new text')->assertJsonPath('errors.0.message', fn ($m) => str_contains($m, 'locked'));
    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $id])->assertJsonPath('errors.0.message', fn ($m) => str_contains($m, 'locked'));
    gql('mutation($id: ID!) { deleteMyDocument(id: $id) }', ['id' => $id])->assertJsonPath('errors.0.message', fn ($m) => str_contains($m, 'locked'));
    expect(StudentDocument::find($id))->title->toBe('Proposal text')->content->toContain('worth writing');

    $copy = gql('mutation($id: ID!) { reviseMyDocument(id: $id) { id title locked content } }', ['id' => $id])->assertJsonPath('data.reviseMyDocument.locked', false)->json('data.reviseMyDocument');
    expect($copy['id'])->not->toBe((string) $id)->and($copy['title'])->toBe('Proposal text (revision)');
    saveDoc((string) $copy['id'], 'Proposal text (revision)', "# Problem\n\nA changed and longer sentence than before.")->assertJsonMissingPath('errors');
    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $copy['id']])->assertJsonPath('data.submitMyDocument.number', 2);
});

test('a locked Word document refuses a re-save, and only locks to a version the student just sent', function () {
    $this->actingAs($this->member);
    $doc = StudentDocument::create(['user_id' => $this->member->id, 'title' => 'Chapter', 'kind' => 'word', 'content' => '']);

    gql('mutation($id: ID!) { lockMyDocument(id: $id, code: "D4") { id } }', ['id' => $doc->id])->assertJsonPath('errors.0.message', fn ($m) => str_contains($m, 'first'));
    expect($doc->fresh()->isLocked())->toBeFalse();

    $doc->update(['submitted_code' => 'D4', 'submitted_version' => 1, 'submitted_at' => now()]);
    $this->call('PUT', route('student.documents.store', $doc), [], [], [], ['CONTENT_TYPE' => 'application/octet-stream'], "PK\x03\x04x")->assertStatus(423);
    $this->get(route('student.documents.show', $doc))->assertOk()->assertSee('Make a copy to revise');
});
