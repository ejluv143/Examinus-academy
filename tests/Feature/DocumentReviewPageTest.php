<?php

use App\Models\Comment;
use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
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
    uploadFor($other->activeMembers()->first()->user, 'D6', 'second.pdf');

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
    $version = uploadFor($this->member, 'D10', 'proposal.docx');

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
    $version = uploadFor($this->member, 'D10', 'proposal.docx');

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

test('review activity shows on the project page and the sidebar has no fake badge', function () {
    $version = uploadFor($this->member);
    $this->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Look here.', 'page' => 1]);

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertSee('commented on a file');
    $this->actingAs($this->coordinator)->get('/document-reviews')->assertSee('Document Reviews')->assertSee('aria-current="page"', false);
});

test('a pdf can be opened in full view or in a new tab, a non-pdf has neither', function () {
    $pdf = uploadFor($this->member);
    $docx = uploadFor($this->member, 'D10', 'proposal.docx');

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
