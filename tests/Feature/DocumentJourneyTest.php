<?php

use App\Models\Comment;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A student sends a deliverable file through the same GraphQL call the app uses. */
function journeyUpload(User $student, string $name, string $code = 'D4'): DocumentVersion
{
    test()->actingAs($student);
    test()->call('POST', '/graphql', [
        'operations' => json_encode(['query' => 'mutation($f: Upload!) { uploadDeliverable(code: "'.$code.'", file: $f) { number } }', 'variables' => ['f' => null]]),
        'map' => json_encode(['0' => ['variables.f']]),
    ], [], ['0' => UploadedFile::fake()->createWithContent($name, '%PDF-1.4 content of '.$name)], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data'])
        ->assertJsonMissingPath('errors');

    return DocumentVersion::latest('id')->firstOrFail();
}

/** What the student's Submissions page asks the server for: the deliverable, its versions and the reviewers' comments. */
function journeyStudentView(string $code = 'D4'): array
{
    $query = '{ deliverables { code status reviewNote versions { number originalName comments { id author role body page mine replies { author body mine } } } } }';

    return collect(test()->postJson('/graphql', ['query' => $query])->json('data.deliverables'))->firstWhere('code', $code);
}

/** Titles of a person's notifications, so each hand-off can be checked. */
function journeyTitles(User $user): array
{
    return $user->fresh()->notifications->map(fn ($n) => $n->data['title'] ?? '')->all();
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

test('a file travels from the student to the adviser, to the coordinator, and back', function () {
    // 1. The student uploads, and sees it under Submissions.
    $v1 = journeyUpload($this->member, 'chapter-1.pdf');
    expect($v1->number)->toBe(1)->and(Event::where('type', 'document.uploaded')->count())->toBe(1);
    $this->get('/student/submissions')->assertOk();
    expect(journeyStudentView()['versions'][0]['originalName'])->toBe('chapter-1.pdf')->and(journeyStudentView()['status'])->toBe('submitted');

    // 2. The adviser is told, finds it, opens it and can read the file.
    expect(journeyTitles($this->adviser))->toContain('New file from Team '.$this->team->alias);
    $this->actingAs($this->adviser);
    $this->get(route('reviews.index'))->assertOk()->assertSee('chapter-1.pdf');
    $this->get(route('reviews.show', $v1))->assertOk()->assertSee('chapter-1.pdf');
    $this->get(route('reviews.file', $v1))->assertOk();

    // 3. The adviser comments; the team is told and sees it.
    $this->post(route('reviews.comment', $v1), ['body' => 'Please cite the source for the survey.', 'page' => 1])->assertRedirect();
    expect(Comment::where('body', 'Please cite the source for the survey.')->where('author_id', $this->adviser->id)->exists())->toBeTrue();
    expect(journeyTitles($this->member))->toContain('New review comment');
    $this->actingAs($this->member);
    $thread = journeyStudentView()['versions'][0]['comments'][0];
    expect($thread['body'])->toBe('Please cite the source for the survey.')->and($thread['author'])->toBe('Dr. Ada Adviser')->and($thread['page'])->toBe(1)->and($thread['mine'])->toBeFalse();

    // 3b. The student answers; the adviser is told and reads the reply in the review workspace.
    $this->postJson('/graphql', ['query' => 'mutation($c: ID!, $b: String!) { replyToComment(commentId: $c, body: $b) { id replies { body mine } } }', 'variables' => ['c' => $thread['id'], 'b' => 'Added the survey reference.']])
        ->assertJsonMissingPath('errors')->assertJsonPath('data.replyToComment.replies.0.body', 'Added the survey reference.')->assertJsonPath('data.replyToComment.replies.0.mine', true);
    expect(journeyTitles($this->adviser))->toContain('Team '.$this->team->alias.' replied');
    $this->actingAs($this->adviser)->get(route('reviews.show', $v1))->assertOk()->assertSee('Added the survey reference.');

    // 4. The coordinator checks the same file and the adviser's comment, and can add their own.
    $this->actingAs($this->coordinator);
    $this->get(route('reviews.index'))->assertOk()->assertSee('chapter-1.pdf');
    $this->get(route('reviews.show', $v1))->assertOk()->assertSee('Please cite the source for the survey.');
    $this->get(route('reviews.file', $v1))->assertOk();
    $this->post(route('reviews.comment', $v1), ['body' => 'Coordinator: margins follow the guidelines.', 'page' => 1])->assertRedirect();
    expect(Comment::where('body', 'Coordinator: margins follow the guidelines.')->where('author_id', $this->coordinator->id)->exists())->toBeTrue();

    // The coordinator checks; deciding stays with the adviser.
    $this->post(route('reviews.return', $v1), ['note' => 'No.'])->assertForbidden();
    $this->post(route('reviews.approve', $v1))->assertForbidden();

    // 5. The adviser returns it with a note; the team is told and the status follows.
    $this->actingAs($this->adviser)->post(route('reviews.return', $v1), ['note' => 'Add the related studies.'])->assertRedirect();
    expect(journeyTitles($this->member))->toContain('Changes requested')
        ->and($v1->document->fresh()->status)->toBe('revision_requested');
    $this->actingAs($this->member);
    expect(journeyStudentView())->toMatchArray(['status' => 'revision_requested', 'reviewNote' => 'Add the related studies.']);

    // 6. The student sends version 2; the adviser is told again and approves; the team is told.
    $v2 = journeyUpload($this->member, 'chapter-1-v2.pdf');
    expect($v2->number)->toBe(2);
    expect(collect(journeyTitles($this->adviser))->filter(fn ($t) => str_starts_with($t, 'New file from Team'))->count())->toBe(2);

    $this->actingAs($this->adviser)->post(route('reviews.approve', $v2))->assertRedirect();
    expect($v2->document->fresh()->status)->toBe('approved')->and(journeyTitles($this->member))->toContain('Deliverable approved');

    // 7. The coordinator sees the approved result, with the whole history audited.
    $this->actingAs($this->coordinator)->get(route('reviews.show', $v2))->assertOk();
    $this->get(route('reviews.index'))->assertOk()->assertSee('chapter-1-v2.pdf');
    foreach (['document.uploaded', 'comment.added', 'document.revision_requested', 'document.approved'] as $type) {
        expect(Event::where('type', $type)->exists())->toBeTrue("missing audit entry: {$type}");
    }
});

test('only the team can read and answer the reviewers on its file', function () {
    $version = journeyUpload($this->member, 'team-only.pdf');
    $comment = test()->actingAs($this->adviser)->post(route('reviews.comment', $version), ['body' => 'Team only note', 'page' => 1]);
    $comment = Comment::where('body', 'Team only note')->firstOrFail();
    $reply = fn () => test()->postJson('/graphql', ['query' => 'mutation($c: ID!, $b: String!) { replyToComment(commentId: $c, body: $b) { id } }', 'variables' => ['c' => $comment->id, 'b' => 'Hi']]);

    // Another team's student cannot answer, and does not see the comment.
    $otherStudent = teamWith($this->term, 2)->activeMembers()->first()->user;
    $this->actingAs($otherStudent);
    expect($reply()->json('errors.0.message'))->not->toBeNull()
        ->and(journeyStudentView()['versions'])->toBe([]);
    expect(Comment::where('parent_id', $comment->id)->exists())->toBeFalse();

    // A reviewer cannot use the student call, and a blank reply is refused.
    $this->actingAs($this->adviser);
    expect($reply()->json('errors.0.message'))->toBe('This is for students.');
    $this->actingAs($this->member);
    expect(test()->postJson('/graphql', ['query' => 'mutation($c: ID!) { replyToComment(commentId: $c, body: "   ") { id } }', 'variables' => ['c' => $comment->id]])->json('errors.0.message'))->not->toBeNull();
});

test('only the right people can reach a team\'s file', function () {
    $version = journeyUpload($this->member, 'private.pdf');

    $outsiderAdviser = User::factory()->faculty()->create();
    $otherTeam = teamWith($this->term, 2);
    $otherStudent = $otherTeam->activeMembers()->first()->user;

    foreach ([$outsiderAdviser, $otherStudent] as $stranger) {
        $this->actingAs($stranger);
        expect($this->get(route('reviews.show', $version))->status())->toBeIn([302, 403, 404]);
        expect($this->get(route('reviews.file', $version))->status())->toBeIn([302, 403, 404]);
        $this->post(route('reviews.comment', $version), ['body' => 'Sneaky comment', 'page' => 1]);
    }

    expect(Comment::where('body', 'Sneaky comment')->exists())->toBeFalse();
    $this->actingAs($outsiderAdviser)->get(route('reviews.index'))->assertOk()->assertDontSee('private.pdf');
});
