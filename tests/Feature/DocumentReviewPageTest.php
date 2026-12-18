<?php

use App\Models\CitationCheck;
use App\Models\Comment;
use App\Models\CompassSavedPaper;
use App\Models\CompassSearch;
use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\ReferenceAlert;
use App\Models\ScopeCheck;
use App\Models\StudentDocument;
use App\Models\User;
use App\Notifications\ReferenceWatchAlert;
use App\Services\PanelService;
use App\Services\ProjectService;
use App\Support\AssistantTools;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function uploadFor($user, string $code = 'D4', string $name = 'manuscript.pdf'): DocumentVersion
{
    test()->actingAs($user);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "'.$code.'", file: $f) { number } }', UploadedFile::fake()->createWithContent($name, '%PDF-1.4 content of '.$name));

    return DocumentVersion::latest('id')->first();
}

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->member = $this->team->activeMembers()->first()->user;
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
});

test('guests are sent to login', function () {
    $this->get('/document-reviews')->assertRedirect('/login');
});

test('the coordinator sees the documents of every team, newest first', function () {
    $other = teamWith($this->term, 2);
    uploadFor($this->member, 'D4', 'first.pdf');
    uploadFor($other->activeMembers()->first()->user, 'D21', 'second.pdf');

    $this->actingAs($this->coordinator)->get('/document-reviews')
        ->assertOk()->assertSeeText('Document Reviews')->assertSee('first.pdf')->assertSee('second.pdf')
        ->assertSee($this->team->alias)->assertSee($other->alias)->assertDontSee('Sample data')->assertSee('of 2 documents from 2 teams');
});

test('an adviser sees only the documents of their own teams', function () {
    $other = teamWith($this->term, 2);
    uploadFor($this->member, 'D4', 'mine.pdf');
    uploadFor($other->activeMembers()->first()->user, 'D4', 'theirs.pdf');

    $this->actingAs($this->adviser)->get('/document-reviews')->assertOk()->assertSee('mine.pdf')->assertDontSee('theirs.pdf');
});

test('students cannot open the review pages', function () {
    $version = uploadFor($this->member);

    $this->actingAs($this->member)->get('/document-reviews')->assertForbidden();
    $this->actingAs($this->member)->get(route('reviews.show', $version))->assertForbidden();
    $this->actingAs($this->member)->post(route('reviews.comment', $version), ['body' => 'self review'])->assertForbidden();
});

test('the workspace shows the pdf and its versions', function () {
    uploadFor($this->member);
    $v2 = uploadFor($this->member);

    $this->actingAs($this->coordinator)->get(route('reviews.show', $v2))
        ->assertOk()->assertSee('Complete Proposal Manuscript')->assertSee('manuscript.pdf')->assertSee(addcslashes(route('reviews.file', $v2), '/'), false)->assertSee('v1')->assertSee('v2')
        ->assertSee('No comments on this version yet.');
});

test('the pdf is served inline only to people who may review it', function () {
    $version = uploadFor($this->member);

    $response = $this->actingAs($this->coordinator)->get(route('reviews.file', $version))->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain('inline')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $this->actingAs(User::factory()->faculty()->create())->get(route('reviews.file', $version))->assertForbidden();
    $this->actingAs($this->member)->get(route('reviews.file', $version))->assertForbidden();
});

test('a non-pdf file cannot be shown inline', function () {
    $version = uploadFor($this->member, 'D18', 'proposal.zip');

    $this->actingAs($this->coordinator)->get(route('reviews.file', $version))->assertNotFound();
    $this->actingAs($this->coordinator)->get(route('reviews.show', $version))->assertOk()->assertSee("can't be read in the browser", false);
});

test('a reviewer comments on a page, replies, resolves and reopens', function () {
    $version = uploadFor($this->member);

    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Cite your sources here.', 'page' => 3])->assertRedirect();
    $thread = Comment::sole();
    expect($thread->page)->toBe(3)->and($thread->status)->toBe('open')->and($thread->author_id)->toBe($this->adviser->id);

    $this->actingAs($this->coordinator)->post(route('reviews.reply', $thread), ['body' => 'Agreed, please fix.'])->assertRedirect();
    expect(Comment::count())->toBe(2)->and(Comment::whereNotNull('parent_id')->sole()->page)->toBe(3);

    $this->actingAs($this->coordinator)->get(route('reviews.show', $version))->assertSee('Cite your sources here.')->assertSee('Agreed, please fix.')->assertSee('Page 3')->assertSee('1 open');

    $this->actingAs($this->adviser)->post(route('reviews.resolve', $thread))->assertRedirect();
    expect($thread->fresh()->status)->toBe('resolved')->and($thread->fresh()->resolved_by)->toBe($this->adviser->id);
    $this->actingAs($this->coordinator)->get('/document-reviews')->assertSee('No open comments');

    $this->actingAs($this->adviser)->post(route('reviews.resolve', $thread));
    expect($thread->fresh()->status)->toBe('open')->and($thread->fresh()->resolved_by)->toBeNull();
});

test('open comments are counted on the list', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'One.', 'page' => 1]);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Two.', 'page' => 2]);

    $this->actingAs($this->coordinator)->get('/document-reviews')->assertSee('2 open');
});

test('comments are validated and audited', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser);

    $this->post(route('reviews.comment', $version), ['body' => ''])->assertSessionHasErrors('body');
    $this->post(route('reviews.comment', $version), ['body' => 'ok', 'page' => 0])->assertSessionHasErrors('page');
    $this->post(route('reviews.comment', $version), ['body' => str_repeat('x', 3001)])->assertSessionHasErrors('body');

    $this->post(route('reviews.comment', $version), ['body' => 'Fine.', 'page' => 2]);
    $event = Event::where('type', 'comment.added')->sole();
    expect($event->actor_id)->toBe($this->adviser->id)->and($event->after['page'])->toBe(2);
});

test('page numbers are refused on files that are not pdfs', function () {
    $version = uploadFor($this->member, 'D18', 'proposal.zip');

    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Check the abstract.', 'page' => 2])->assertSessionHasErrors('review');
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Check the abstract.']);
    expect(Comment::sole()->page)->toBeNull();
});

test('an adviser cannot review another advisers team', function () {
    $version = uploadFor($this->member);
    $stranger = User::factory()->faculty()->create();

    $this->actingAs($stranger)->get(route('reviews.show', $version))->assertForbidden();
    $this->actingAs($stranger)->post(route('reviews.comment', $version), ['body' => 'hi'])->assertForbidden();

    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Mine.']);
    $this->actingAs($stranger)->post(route('reviews.reply', Comment::sole()), ['body' => 'hi'])->assertForbidden();
    $this->actingAs($stranger)->post(route('reviews.resolve', Comment::sole()))->assertForbidden();
});

test('the coordinator sidebar no longer lists Document Reviews or Diagrams (both are in the project)', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Look here.', 'page' => 1]);

    $this->actingAs($this->coordinator)->get('/document-reviews')->assertOk()
        ->assertDontSee('href="'.route('reviews.index').'"', false)->assertDontSee('href="'.route('diagrams.index').'"', false);
});

test('a pdf can be opened in full view or in a new tab, a non-pdf has neither', function () {
    $pdf = uploadFor($this->member);
    $docx = uploadFor($this->member, 'D18', 'proposal.zip');

    $this->actingAs($this->coordinator)->get(route('reviews.show', $pdf))->assertSee('Full view')->assertSee('New tab')->assertSee('Exit')->assertSee('Hide comments');
    $this->actingAs($this->coordinator)->get(route('reviews.show', $docx))->assertDontSee('Full view')->assertDontSee('New tab');
});

test('a panelist reads and requests revisions on the teams they sit on the panel of, and no others', function () {
    $version = uploadFor($this->member, 'D4', 'mine.pdf');
    $otherTeam = teamWith($this->term, 2);
    uploadFor($otherTeam->activeMembers()->first()->user, 'D4', 'theirs.pdf');

    $panelist = User::factory()->faculty()->create(['name' => 'Panelist P']);
    $this->actingAs($panelist)->get('/document-reviews')->assertOk()->assertDontSee('mine.pdf');
    $this->actingAs($panelist)->get(route('reviews.show', $version))->assertForbidden();

    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    app(PanelService::class)->assign($defense, $panelist, 'member', $this->coordinator);

    $this->actingAs($panelist)->get('/document-reviews')->assertOk()->assertSee('mine.pdf')->assertDontSee('theirs.pdf');
    $this->actingAs($panelist)->get(route('reviews.show', $version))->assertOk();
    $this->actingAs($panelist)->get(route('reviews.file', $version))->assertOk();
    $this->actingAs($panelist)->post(route('reviews.comment', $version), ['body' => 'Revise the scope.', 'page' => 2])->assertRedirect();
    expect(Comment::where('author_id', $panelist->id)->count())->toBe(1);

    $this->actingAs($panelist)->get(route('projects.show', $this->team))->assertOk();
    $this->actingAs($panelist)->get(route('projects.show', $otherTeam))->assertForbidden();
});

test('the adviser returns a deliverable with a note, which unlocks the student document and shows on Submissions', function () {
    $this->actingAs($this->member);
    $doc = StudentDocument::create(['user_id' => $this->member->id, 'title' => 'Ch 1', 'content' => 'Background text that is long enough.']);
    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $doc->id])->assertJsonPath('data.submitMyDocument.number', 1);
    $version = DocumentVersion::sole();
    expect($doc->fresh()->isLocked())->toBeTrue()->and($version->document->status)->toBe('submitted');

    $this->actingAs($this->adviser)->post(route('reviews.return', $version), ['note' => 'Add the related studies.'])->assertRedirect();

    expect($version->document->fresh()->status)->toBe('revision_requested')->and($version->document->fresh()->review_note)->toBe('Add the related studies.')
        ->and($doc->fresh()->isLocked())->toBeFalse()->and($doc->fresh()->returned_note)->toBe('Add the related studies.')
        ->and(Event::where('type', 'document.revision_requested')->count())->toBe(1);

    $this->actingAs($this->member);
    $d4 = collect(gql('{ deliverables { code status reviewNote } }')->json('data.deliverables'))->firstWhere('code', 'D4');
    expect($d4['status'])->toBe('revision_requested')->and($d4['reviewNote'])->toBe('Add the related studies.');
    gql('mutation($id: ID!, $c: String!) { saveMyDocument(id: $id, content: $c) { id } }', ['id' => $doc->id, 'c' => 'Background text, now with related studies added.'])->assertJsonMissingPath('errors');

    // Sending in again goes back to waiting for the adviser and clears the note.
    gql('mutation($id: ID!) { submitMyDocument(id: $id, code: "D4") { number } }', ['id' => $doc->id])->assertJsonPath('data.submitMyDocument.number', 2);
    expect($version->document->fresh()->status)->toBe('submitted')->and($version->document->fresh()->review_note)->toBeNull();
});

test('only the team adviser can decide, only on the latest version, and a return needs a note', function () {
    $v1 = uploadFor($this->member, 'D4', 'one.pdf');
    $v2 = uploadFor($this->member, 'D4', 'two.pdf');

    $stranger = User::factory()->faculty()->create();
    $this->actingAs($stranger)->post(route('reviews.approve', $v2))->assertForbidden();
    $this->actingAs($this->coordinator)->post(route('reviews.approve', $v2))->assertForbidden();
    $this->actingAs($this->member)->post(route('reviews.approve', $v2))->assertForbidden();

    $this->actingAs($this->adviser)->post(route('reviews.approve', $v1))->assertSessionHasErrors('review');
    $this->actingAs($this->adviser)->post(route('reviews.return', $v2), ['note' => ''])->assertSessionHasErrors('note');
    $this->actingAs($this->adviser)->post(route('reviews.return', $v2), ['note' => 'no'])->assertSessionHasErrors('review');
    expect($v2->document->fresh()->status)->toBe('submitted');
});

test('an approved deliverable refuses new versions until the adviser returns it', function () {
    $version = uploadFor($this->member, 'D4', 'one.pdf');
    $this->actingAs($this->adviser)->post(route('reviews.approve', $version))->assertRedirect();
    expect($version->document->fresh()->status)->toBe('approved');
    $this->actingAs($this->adviser)->post(route('reviews.approve', $version))->assertSessionHasErrors('review');

    $this->actingAs($this->member);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('two.pdf', '%PDF-1.4 two'))
        ->assertJsonPath('errors.0.message', fn ($m) => str_contains($m, 'approved'));
    expect(DocumentVersion::count())->toBe(1);

    $this->actingAs($this->adviser)->post(route('reviews.return', $version), ['note' => 'Please reopen this one.'])->assertRedirect();
    $this->actingAs($this->member);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('two.pdf', '%PDF-1.4 two'))->assertJsonPath('data.uploadDeliverable.number', 2);
});

test('the review page shows the decision controls to the adviser only', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertOk()->assertSee('Return for revision')->assertSee('Approve this deliverable');
    $this->actingAs($this->coordinator)->get(route('reviews.show', $version))->assertOk()->assertDontSee('Return for revision');
});

test('the review workspace can be shown inside another page, without the app menus', function () {
    $version = uploadFor($this->member);

    $embedded = $this->actingAs($this->coordinator)->get(route('reviews.show', ['version' => $version, 'embed' => 1]))->assertOk();
    $embedded->assertSee('What should the team change?', false)->assertSee('name="embed" value="1"', false)->assertDontSee('All documents')->assertDontSee('Document Reviews')->assertDontSee('Examinus');
    // The comment box, the PDF and the version switch are there, as on the full page.
    $embedded->assertSee('Download')->assertSee(route('reviews.file', $version), false);

    $full = $this->get(route('reviews.show', $version))->assertOk();
    $full->assertSee('All documents')->assertDontSee('name="embed"', false);
});

test('posting from inside the frame keeps the person in the frame, and posting from the full page does not', function () {
    $version = uploadFor($this->member);

    $this->actingAs($this->coordinator)->post(route('reviews.comment', $version), ['body' => 'Cite the survey.', 'page' => 2, 'embed' => 1])
        ->assertRedirect(route('reviews.show', ['version' => $version, 'p' => 2, 'embed' => 1]));
    $thread = Comment::sole();
    $this->post(route('reviews.reply', $thread), ['body' => 'Same here.', 'embed' => 1])->assertRedirect(route('reviews.show', ['version' => $version, 'p' => 2, 'embed' => 1]));
    $this->post(route('reviews.resolve', $thread), ['embed' => 1])->assertRedirect(route('reviews.show', ['version' => $version, 'p' => 2, 'embed' => 1]));

    // The adviser decides from inside the frame too.
    $this->actingAs($this->adviser)->post(route('reviews.return', $version), ['note' => 'Add the related studies.', 'embed' => 1])->assertRedirect(route('reviews.show', ['version' => $version, 'embed' => 1]));
    $this->post(route('reviews.approve', $version), ['embed' => 1])->assertRedirect(route('reviews.show', ['version' => $version, 'embed' => 1]));

    // Without the flag nothing changes.
    $this->post(route('reviews.comment', $version), ['body' => 'Plain page.', 'page' => 1])->assertRedirect(route('reviews.show', ['version' => $version, 'p' => 1]));
    expect(Comment::where('body', 'Cite the survey.')->exists())->toBeTrue();
});

test('the frame shows only the final version, and strangers still cannot open it', function () {
    $v1 = uploadFor($this->member, 'D4', 'one.pdf');
    $v2 = uploadFor($this->member, 'D4', 'two.pdf');

    $this->actingAs($this->coordinator)->get(route('reviews.show', ['version' => $v2, 'embed' => 1]))->assertOk()
        ->assertDontSee(route('reviews.show', ['version' => $v1, 'embed' => 1]), false)->assertSee('Final document');

    $stranger = User::factory()->faculty()->create();
    $this->actingAs($stranger)->get(route('reviews.show', ['version' => $v1, 'embed' => 1]))->assertForbidden();
    $this->actingAs($this->member)->get(route('reviews.show', ['version' => $v1, 'embed' => 1]))->assertForbidden();
});

// ---- Printing the comments, and Enter to post ----

function panelistOn($team, $coordinator, string $name): User
{
    $panelist = User::factory()->faculty()->create(['name' => $name]);
    $defense = Defense::firstOrCreate(['team_id' => $team->id, 'kind' => 'final'], ['scheduled_at' => now()->addDays(3)->setTime(9, 0), 'venue' => 'Room 1']);
    app(PanelService::class)->assign($defense, $panelist, 'member', $coordinator);

    return $panelist;
}

test('a panelist prints only their own comments, an adviser prints everyone\'s', function () {
    $version = uploadFor($this->member);
    $one = panelistOn($this->team, $this->coordinator, 'Prof Pia Panel');
    $two = panelistOn($this->team, $this->coordinator, 'Prof Ben Board');
    $this->actingAs($one)->post(route('reviews.comment', $version), ['body' => 'Pia says fix the abstract', 'page' => 3]);
    $this->actingAs($two)->post(route('reviews.comment', $version), ['body' => 'Ben says cite more sources', 'page' => 7]);

    $this->actingAs($one)->post('/mode', ['mode' => 'panel']);
    $this->actingAs($one)->get(route('reviews.print', $version))->assertOk()
        ->assertSee('Pia says fix the abstract')->assertDontSee('Ben says cite more sources')->assertSee('PDF page 3')->assertSee('1 comment');

    $this->flushSession(); // the next person signs in with a fresh session, not the panelist's chosen mode
    $this->actingAs($this->adviser)->get(route('reviews.print', $version))->assertOk()
        ->assertSee('Pia says fix the abstract')->assertSee('Ben says cite more sources')->assertSee('Prof Ben Board')->assertSee('2 comments');
});

test('the team can print what the reviewers wrote, other teams cannot', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Rewrite chapter two', 'page' => 12]);
    $stranger = teamWith($this->term, 2)->activeMembers()->first()->user;

    $this->actingAs($this->member)->get(route('student.submissions.comments', $version))->assertOk()
        ->assertSee('Rewrite chapter two')->assertSee('Dr. Ada Adviser')->assertSee('PDF page 12');
    $this->actingAs($stranger)->get(route('student.submissions.comments', $version))->assertForbidden();
});

test('the team can download the reviewers\' comments as a PDF file, other teams cannot', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Rewrite chapter two', 'page' => 12]);
    $stranger = teamWith($this->term, 2)->activeMembers()->first()->user;

    $res = $this->actingAs($this->member)->get(route('student.submissions.comments', $version).'?download=1');
    $res->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($res->headers->get('content-disposition'))->toContain('attachment')->toContain('.pdf');
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');
    $this->actingAs($stranger)->get(route('student.submissions.comments', $version).'?download=1')->assertForbidden();
});

test('the team downloads the comments on all of its files as one PDF', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Rewrite chapter two', 'page' => 12]);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Cite your sources', 'page' => 3]);

    $res = $this->actingAs($this->member)->get(route('student.submissions.comments.all'));
    $res->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($res->headers->get('content-disposition'))->toContain('attachment')->toContain('.pdf');
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');
});

test('the team prints or downloads the panel comments from the project header, other teams see none', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Rewrite chapter two', 'page' => 12]);

    $this->actingAs($this->member)->get(route('student.panel-comments'))->assertOk()
        ->assertSee('Rewrite chapter two')->assertSee('SCORE SHEET COMMENTS');
    $res = $this->actingAs($this->member)->get(route('student.panel-comments', ['download' => 1]));
    $res->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');

    $stranger = teamWith($this->term, 2)->activeMembers()->first()->user;
    $this->actingAs($stranger)->get(route('student.panel-comments'))->assertOk()->assertDontSee('Rewrite chapter two');
});

test('a coordinator reads, prints and downloads the panel comments from the project page and the score sheet', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Rewrite chapter two', 'page' => 12]);

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertOk()->assertSee('Panel comments');
    $this->actingAs($this->coordinator)->get(route('projects.panel-comments', $this->team))->assertOk()
        ->assertSee('Rewrite chapter two')->assertSee('SCORE SHEET COMMENTS')->assertSee('Download PDF');
    $res = $this->actingAs($this->coordinator)->get(route('projects.panel-comments', ['team' => $this->team, 'download' => 1]));
    $res->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');

    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    $this->actingAs($this->coordinator)->get(route('evaluations.panel-comments', $defense))->assertOk()->assertSee('Rewrite chapter two');
    $this->actingAs($this->coordinator)->get(route('evaluations.show', $defense))->assertOk()->assertSee('Comments (PDF)');
});

test('the comment box posts on Enter and the workspace links to the printed report', function () {
    $version = uploadFor($this->member);

    $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertOk()
        ->assertSee('Press Enter to post', false)->assertSee('requestSubmit', false)->assertSee(route('reviews.print', $version), false);
});

// ---- Comments on a selection inside the document ----

function selectionJson(array $over = []): string
{
    return json_encode(array_merge(['page' => 5, 'quote' => 'The system shall record every violation.', 'rects' => [[0.1, 0.2, 0.5, 0.02], [0.1, 0.22, 0.3, 0.02]]], $over));
}

test('a comment on a selection keeps the quote and the boxes, and belongs to the selection\'s page', function () {
    $version = uploadFor($this->member);

    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Say who records it', 'page' => 99, 'anchor' => selectionJson()])
        ->assertSessionHasNoErrors();

    $comment = Comment::latest('id')->first();
    expect($comment->page)->toBe(5)
        ->and($comment->anchor['quote'])->toBe('The system shall record every violation.')
        ->and($comment->anchor['rects'])->toHaveCount(2);
});

test('a selection that is not valid is refused and nothing is posted', function (string $bad) {
    $version = uploadFor($this->member);

    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'x marks it', 'anchor' => $bad])
        ->assertSessionHasErrors('review');

    expect(Comment::count())->toBe(0);
})->with([
    'a box outside the page' => fn () => selectionJson(['rects' => [[0.9, 0.2, 0.5, 0.02]]]),
    'no boxes' => fn () => selectionJson(['rects' => []]),
    'an empty quote' => fn () => selectionJson(['quote' => '   ']),
    'no page' => fn () => selectionJson(['page' => null]),
    'a box that is not numbers' => fn () => selectionJson(['rects' => [['a', 'b', 'c', 'd']]]),
]);

test('the quote shows in the printed report, on the page and to the student', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Say who records it', 'anchor' => selectionJson()]);

    $this->actingAs($this->adviser)->get(route('reviews.print', $version))->assertSee('The system shall record every violation.');
    $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertSee('The system shall record every violation.')->assertSee('data-comments', false);

    $this->actingAs($this->member);
    $versions = collect(test()->postJson('/graphql', ['query' => '{ deliverables { code versions { comments { quote page body } } } }'])->json('data.deliverables'))->firstWhere('code', 'D4')['versions'];
    expect($versions[0]['comments'][0])->toMatchArray(['quote' => 'The system shall record every violation.', 'page' => 5, 'body' => 'Say who records it']);
});

test('the comment panel offers All, Open, Mine and Resolved with counts', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'First note.', 'page' => 1]);
    $this->actingAs($this->coordinator)->post(route('reviews.comment', $version), ['body' => 'Second note.', 'page' => 2]);
    $this->actingAs($this->adviser)->post(route('reviews.resolve', Comment::where('body', 'First note.')->sole()));

    $page = $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertOk();
    $page->assertSee('Filter comments')->assertSee('Mine')->assertSee('Resolved')
        ->assertSee('{\u0022all\u0022:2,\u0022open\u0022:1,\u0022mine\u0022:1,\u0022resolved\u0022:1}', false);
});

test('the filter is not shown when there is a single comment', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Only note.', 'page' => 1]);

    $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertOk()->assertDontSee('Filter comments');
});

test('open comments on a page can be shown in the margin; resolved ones and those on no page stay in the panel', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Open on page two.', 'page' => 2]);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Resolved on page one.', 'page' => 1]);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'About the whole file.']);
    $this->actingAs($this->adviser)->post(route('reviews.resolve', Comment::where('body', 'Resolved on page one.')->sole()));
    [$open, $resolved, $general] = [Comment::where('body', 'Open on page two.')->sole(), Comment::where('body', 'Resolved on page one.')->sole(), Comment::where('body', 'About the whole file.')->sole()];

    $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertOk()
        ->assertSee('data-pdf-margin', false)->assertSee('Show the comments in the margin')
        ->assertSee('data-card="'.$open->id.'" data-page="2"', false)
        ->assertDontSee('data-card="'.$resolved->id.'"', false)
        ->assertDontSee('data-card="'.$general->id.'"', false);
});

test('approving the final manuscript makes the team ready for a defense schedule and tells the coordinator', function () {
    $project = $this->team->fresh()->project;
    $version = uploadFor($this->member, 'D15', 'final.pdf');
    expect($project->fresh()->readyForFinalDefense())->toBeFalse();

    $this->actingAs($this->adviser)->get(route('reviews.show', $version))->assertSee('Approve for final defense');
    $this->actingAs($this->adviser)->post(route('reviews.approve', $version))->assertSessionHasNoErrors();

    expect($project->fresh()->readyForFinalDefense())->toBeTrue();
    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertSee('Ready for defense schedule');
});

test('a student sees the research assistant in the sidebar and each tool opens its page', function () {
    $this->actingAs($this->member)->get(route('student.dashboard'))->assertOk()
        ->assertSee('Research assistant')->assertSee('Explore your topic')->assertSee('Research Compass')->assertSee('Check my sources')->assertSee('Citation Check')->assertSee('Reference Watch')->assertSee('Audit my chapters')->assertSee('Find contradictions')->assertSee('Practice my defense');
    foreach (AssistantTools::LIVE as $tool) {
        $this->actingAs($this->member)->get(route('student.assistant.show', $tool))->assertOk()->assertSee(['compass' => 'Show me the research', 'scope' => 'Drag your proposal here', 'citations' => 'Check my references', 'references' => 're-checked every week'][$tool]);
    }
    // Tools without a page are shown as "Soon" and cannot be opened.
    foreach (array_diff(array_keys(AssistantTools::ALL), AssistantTools::LIVE) as $tool) {
        $this->actingAs($this->member)->get('/student/assistant/'.$tool)->assertNotFound();
    }
    $this->actingAs($this->member)->get(route('student.dashboard'))->assertSee('Coming soon');
    $this->actingAs($this->member)->get('/student/assistant/nope')->assertNotFound();
    $this->actingAs($this->adviser)->get(route('student.assistant.show', 'compass'))->assertForbidden();
});

test('research compass saves a search with its answer on its own page, and stops after three a day', function () {
    Http::fake(['api.openalex.org/*' => Http::response(['meta' => ['count' => 7645], 'group_by' => [['key' => '2024', 'count' => 2024], ['key' => '2025', 'count' => 300]], 'results' => [
        ['id' => 'W1', 'title' => 'Social media and grades', 'publication_year' => 2024, 'cited_by_count' => 120, 'fwci' => 2.1, 'authorships' => [['author' => ['display_name' => 'A. Cruz']]], 'primary_location' => ['source' => ['display_name' => 'Journal X']], 'abstract_inverted_index' => ['We' => [0], 'studied' => [1], 'grades' => [2], 'at' => [3], 'two' => [4], 'schools.' => [5], 'Future' => [6], 'research' => [7], 'should' => [8], 'test' => [9], 'younger' => [10], 'children' => [11], 'too.' => [12]], 'primary_topic' => ['display_name' => 'Social media'], 'keywords' => [['display_name' => 'grades']], 'doi' => 'https://doi.org/10.1/x', 'referenced_works' => ['W2'], 'type' => 'article', 'open_access' => ['is_oa' => false]],
        ['id' => 'W2', 'title' => 'Study habits', 'publication_year' => 2015, 'cited_by_count' => 900, 'authorships' => [], 'primary_location' => null, 'abstract_inverted_index' => null, 'primary_topic' => ['display_name' => 'Social media'], 'keywords' => [], 'doi' => null, 'referenced_works' => []],
    ]])]);
    config(['services.openalex.key' => 'test-key-123', 'academy.compass_limit' => 3]);
    $page = route('student.assistant.show', 'compass');

    $this->actingAs($this->member)->get($page)->assertOk()->assertSee('0% used')->assertDontSee('free topic searches left');
    $res = $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'topic', 'q' => 'social media and grades']);
    $search = CompassSearch::firstOrFail();
    $res->assertRedirect(route('student.compass.searches.show', $search));
    expect($search->total)->toBe(7645)->and($search->data['found'])->toBe(2)->and($search->data['read_first'])->not->toBeEmpty();

    // The search page itself shows no answer, only the way back to it.
    $this->actingAs($this->member)->get($page)->assertDontSee('The big picture')->assertSee('Your recent searches')->assertSee('33% used');
    $this->actingAs($this->member)->get(route('student.compass.searches.show', $search))->assertOk()
        ->assertSee('7,645 match this search')->assertSee('The big picture')->assertSee('Start with these three')->assertSee('Three questions to help you narrow your topic')->assertSee('Most cited by the others')->assertSee('Read the paper behind it');
    expect(collect($search->data['questions'])->every(fn ($q) => $q['url']))->toBeTrue();
    foreach (['papers', 'topics', 'future', 'graph', 'authors', 'years', 'keywords'] as $tab) {
        $this->actingAs($this->member)->get(route('student.compass.searches.show', ['search' => $search, 'tab' => $tab]))->assertOk();
    }
    $this->actingAs($this->member)->get(route('student.compass.searches.index'))->assertSee('social media and grades');

    // Papers to read: sort, filter by topic and free-to-read, and a library to save into.
    $papers = fn (array $q = []) => $this->actingAs($this->member)->get(route('student.compass.searches.show', ['search' => $search, 'tab' => 'papers'] + $q));
    $papers()->assertSee('Study habits')->assertSee('Save to library');
    $this->actingAs($this->member)->get(route('student.compass.searches.show', ['search' => $search, 'tab' => 'future']))->assertOk()->assertSee('Future research the authors suggest')->assertSee('“Future research should test younger children too.”', false)->assertSee('Save the paper to my library');
    $tabPage = fn (string $t) => $this->actingAs($this->member)->get(route('student.compass.searches.show', ['search' => $search, 'tab' => $t]));
    $tabPage('graph')->assertSee('Which of these papers cite each other')->assertSee('1 citations between the 2 papers')->assertSee('Hover a paper to light up its connections')->assertSee('Solid: one paper cites the other. Dashed: the two papers cite 3 or more of the same sources.');
    $tabPage('keywords')->assertSee('How your keywords combine')->assertSee('Show thin areas');
    $tabPage('years')->assertSee('Papers per year')->assertSee('2,024');
    $tabPage('authors')->assertSee('No author appears on more than one of these papers.');
    expect($search->data['graph']['edge_count'])->toBe(1)->and($search->data['terms'])->toContain('social');
    $papers(['author' => 'A. Cruz'])->assertSee('Social media and grades')->assertDontSee('Study habits');
    // "Read the paper behind it" opens that paper in Papers to read, on its own page of the list, ignoring any filters.
    $this->actingAs($this->member)->get(route('student.compass.searches.show', $search))->assertSee('tab=papers&amp;open=', false);
    $papers(['open' => 0, 'topic' => 'Nothing here'])->assertSee('id="paper-0"', false)->assertSee('Social media and grades')->assertDontSee('No papers match these filters.');
    $papers(['open' => 99])->assertOk();
    // A search saved with the older, plain map still draws, without the hover.
    $old = $search->data;
    $old['graph']['edges'] = collect($old['graph']['edges'])->map(fn ($e) => $e['p'])->all();
    $search->update(['data' => $old]);
    $tabPage('graph')->assertOk()->assertSee('saved before the map could be explored')->assertSee('1 citations between');
    $papers(['sort' => 'new'])->assertOk();
    $this->actingAs($this->member)->get(route('student.compass.searches.show', ['search' => $search, 'tab' => 'topics']))->assertOk()->assertSee('What the 2 papers are mainly about')->assertSee('No single topic has 3 or more papers.');
    $papers(['topic' => 'Nothing here'])->assertSee('No papers match these filters.');
    $papers(['free' => 1])->assertSee('No papers match these filters.');
    $this->actingAs($this->member)->post(route('student.compass.save', $search), ['paper' => 'W2'])->assertRedirect();
    $this->actingAs($this->member)->post(route('student.compass.save', $search), ['paper' => 'W2']);
    expect(CompassSavedPaper::count())->toBe(1);
    $papers()->assertSee('In your library')->assertSee('Remove from library');
    $this->actingAs($this->member)->post(route('student.compass.save', $search), ['paper' => 'W999'])->assertNotFound();
    Http::assertSent(fn ($r) => ! str_contains($r->url(), $this->member->email));

    // Only its owner can open or remove it.
    $stranger = teamWith($this->term, 2)->activeMembers()->first()->user;
    $this->actingAs($stranger)->get(route('student.compass.searches.show', $search))->assertNotFound();
    $this->actingAs($stranger)->delete(route('student.compass.searches.destroy', $search))->assertNotFound();
    $this->actingAs($stranger)->post(route('student.compass.save', $search), ['paper' => 'W1'])->assertNotFound();
    $this->actingAs($stranger)->delete(route('student.compass.unsave', CompassSavedPaper::firstOrFail()))->assertNotFound();

    // Removing today's search hides it but keeps it counted, so the limit cannot be reset by deleting.
    $this->actingAs($this->member)->delete(route('student.compass.searches.destroy', $search))->assertRedirect(route('student.compass.searches.index'));
    $this->actingAs($this->member)->get(route('student.compass.searches.index'))->assertDontSee('social media and grades');
    $this->actingAs($this->member)->get($page)->assertSee('33% used');

    $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'topic', 'q' => 'second search text']);
    $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'topic', 'q' => 'third search text']);
    $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'topic', 'q' => 'fourth search text'])->assertSessionHasErrors('q');
    $this->actingAs($this->member)->get($page)->assertSee('100% used')->assertSee('All used. Resets at midnight.');
    // A claim check has its own count and its own simple page.
    $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'claim', 'q' => 'sleep lowers grades'])->assertSessionHasNoErrors();
    $claim = CompassSearch::where('mode', 'claim')->firstOrFail();
    $this->actingAs($this->member)->get(route('student.compass.searches.show', $claim))->assertOk()->assertSee('do not say whether the claim is true');
    $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'claim', 'q' => 'hi'])->assertSessionHasErrors('q');
    $this->actingAs($this->adviser)->post(route('student.compass.search'), ['mode' => 'topic', 'q' => 'something here'])->assertForbidden();
});

test('a failed paper search is not saved or counted against the daily limit', function () {
    Http::fake(['api.openalex.org/*' => Http::response([], 500)]);
    $this->actingAs($this->member)->post(route('student.compass.search'), ['mode' => 'topic', 'q' => 'social media and grades'])->assertSessionHasErrors('q');
    expect(CompassSearch::count())->toBe(0);
    $this->actingAs($this->member)->get(route('student.assistant.show', 'compass'))->assertSee('0% used');
});

test('scope check reads an uploaded proposal, shows aims against the plan, and keeps only the result', function () {
    $paras = ['CHAPTER 1', 'Statement of the Problem', '1. To determine how accurately face recognition records student attendance in classrooms.', '2. To measure the satisfaction of teachers with the notification dashboard.', 'Methodology', 'The researchers will build the face recognition attendance prototype and test its accuracy in three classrooms using a camera for every session of the term. Interviews with the principal will describe budget approvals and procurement of the purchasing office.', 'Scope and Limitations'];
    $xml = '<?xml version="1.0"?><w:document xmlns:w="x"><w:body>'.collect($paras)->map(fn ($p) => '<w:p><w:r><w:t>'.$p.'</w:t></w:r></w:p>')->implode('').'</w:body></w:document>';
    $tmp = tempnam(sys_get_temp_dir(), 'sc').'.docx';
    $zip = new ZipArchive;
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', $xml);
    $zip->close();
    $file = new UploadedFile($tmp, 'proposal.docx', null, null, true);

    $page = route('student.assistant.show', 'scope');
    $this->actingAs($this->member)->get($page)->assertOk()->assertSee('Drag your proposal here');
    $this->actingAs($this->member)->post(route('student.scope.store'), ['proposal' => $file])->assertRedirect();
    $check = ScopeCheck::firstOrFail();
    expect($check->data['aims'])->toHaveCount(2)->and($check->data['aims'][0]['status'])->toBe('planned')->and($check->data['aims'][1]['status'])->not->toBe('planned');

    $this->actingAs($this->member)->get(route('student.scope.show', $check))->assertOk()->assertSee('Each aim, against your plan')->assertSee('face recognition');
    $this->actingAs($this->member)->get($page)->assertSee('proposal.docx');
    $this->actingAs(User::factory()->create())->get(route('student.scope.show', $check))->assertNotFound();
    $this->actingAs($this->member)->post(route('student.scope.store'), ['proposal' => UploadedFile::fake()->create('x.txt', 5)])->assertSessionHasErrors('proposal');
    $this->actingAs($this->member)->delete(route('student.scope.destroy', $check))->assertRedirect($page);
    expect(ScopeCheck::count())->toBe(0);
});

test('citation check looks each reference up, marks found, differing and missing ones, and keeps only the result', function () {
    Http::fake(function ($request) {
        $q = $request['search'] ?? '';
        if (str_contains($q, 'Deep learning')) {
            return Http::response(['results' => [['id' => 'W1', 'title' => 'Deep learning', 'publication_year' => 2015, 'doi' => 'https://doi.org/10.1038/nature14539', 'authorships' => [['author' => ['display_name' => 'Yann LeCun']]], 'primary_location' => ['source' => ['display_name' => 'Nature']], 'cited_by_count' => 9000]]]);
        }
        if (str_contains($q, 'Attention')) {
            return Http::response(['results' => [['id' => 'W2', 'title' => 'Attention is all you need', 'publication_year' => 2017, 'authorships' => [['author' => ['display_name' => 'Ashish Vaswani']]], 'cited_by_count' => 5]]]);
        }

        return Http::response(['results' => []]);
    });
    $list = "LeCun, Y., Bengio, Y., & Hinton, G. (2015). Deep learning. Nature, 521(7553), 436-444.\n\nVaswani, A. (2012). Attention is all you need. NeurIPS.\n\nNobody, X. (2020). A completely invented study of purple elephants. Journal of Nothing.";

    $this->actingAs($this->member)->get(route('student.assistant.show', 'citations'))->assertOk()->assertSee('Check my references');
    $this->actingAs($this->member)->post(route('student.citations.store'), ['list' => $list])->assertRedirect();
    $check = CitationCheck::firstOrFail();
    expect(collect($check->data['refs'])->pluck('status')->all())->toBe(['found', 'check', 'missing'])->and($check->data['counts']['found'])->toBe(1);

    $this->actingAs($this->member)->get(route('student.citations.show', $check))->assertOk()->assertSee('Found, details match')->assertSee('Your reference says 2012, the record says 2017.')->assertSee('Not found');
    $this->actingAs($this->member)->get(route('student.citations.show', $check))->assertSee('Download this result')->assertSee('Copy the record');
    $pdf = $this->actingAs($this->member)->get(route('student.citations.download', [$check, 'pdf']));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
    $docx = $this->actingAs($this->member)->get(route('student.citations.download', [$check, 'docx', 'only' => 1]));
    $docx->assertOk();
    expect(substr($docx->getContent(), 0, 2))->toBe('PK');
    $this->actingAs(User::factory()->create())->get(route('student.citations.download', [$check, 'pdf']))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('student.citations.show', $check))->assertNotFound();
    $this->actingAs($this->member)->post(route('student.citations.store'), ['list' => ''])->assertSessionHasErrors('list');
    $this->actingAs($this->member)->delete(route('student.citations.destroy', $check))->assertRedirect(route('student.assistant.show', 'citations'));
    expect(CitationCheck::count())->toBe(0);
});

test('reference watch finds a retracted or corrected source once, lets the student dismiss it, and mails only if allowed', function () {
    Notification::fake();
    CompassSavedPaper::create(['user_id' => $this->member->id, 'openalex_id' => 'W111', 'title' => 'A retracted trial', 'year' => 2020, 'authors' => 'X', 'url' => 'https://doi.org/10.1000/retracted']);
    CompassSavedPaper::create(['user_id' => $this->member->id, 'openalex_id' => 'W222', 'title' => 'A fine paper', 'year' => 2021, 'authors' => 'Y', 'url' => 'https://doi.org/10.2000/fine']);
    Http::fake([
        'api.openalex.org/*' => Http::response(['results' => [['id' => 'https://openalex.org/W111', 'doi' => 'https://doi.org/10.1000/retracted', 'is_retracted' => true], ['id' => 'https://openalex.org/W222', 'doi' => 'https://doi.org/10.2000/fine', 'is_retracted' => false]]]),
        'api.crossref.org/*10.2000*' => Http::response(['message' => ['updated-by' => [['type' => 'correction', 'label' => 'Correction', 'updated' => ['date-time' => '2024-03-06T00:00:00Z']]]]]),
        'api.crossref.org/*' => Http::response(['message' => []]),
    ]);
    $page = route('student.assistant.show', 'references');

    $this->actingAs($this->member)->get($page)->assertOk()->assertSee('re-checked every week')->assertSee('2 papers');
    $this->actingAs($this->member)->post(route('student.references.run'))->assertRedirect();
    $alerts = ReferenceAlert::orderBy('kind')->get();
    expect($alerts->pluck('kind')->all())->toBe(['corrected', 'retracted']);
    Notification::assertSentTo($this->member, ReferenceWatchAlert::class);
    $this->actingAs($this->member)->get($page)->assertSee('A retracted trial')->assertSee('Correction on record, 2024-03-06');

    // Checking again is held back for an hour and never duplicates an alert.
    $this->actingAs($this->member)->post(route('student.references.run'))->assertSessionHas('status');
    expect(ReferenceAlert::count())->toBe(2);

    $this->actingAs($this->member)->patch(route('student.references.dismiss', $alerts[1]))->assertRedirect();
    $this->actingAs($this->member)->get($page)->assertSee('1 need attention');
    $this->actingAs($this->member)->get($page.'?tab=dismissed')->assertSee('Bring it back');
    $this->actingAs(User::factory()->create())->patch(route('student.references.dismiss', $alerts[0]))->assertNotFound();

    $this->actingAs($this->member)->post(route('student.references.settings'), ['email' => '0'])->assertRedirect();
    expect($this->member->fresh()->reference_watch_email)->toBeFalse();
});
