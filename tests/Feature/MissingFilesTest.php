<?php

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\MissingFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/** A student uploads a deliverable; the file lands in the fake upload disk. */
function uploadedBy(User $student, string $code, string $name): DocumentVersion
{
    test()->actingAs($student);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "'.$code.'", file: $f) { number } }', UploadedFile::fake()->createWithContent($name, '%PDF-1.4 content of '.$name));

    return DocumentVersion::latest('id')->firstOrFail();
}

beforeEach(function () {
    $this->disk = Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->student = $this->team->activeMembers()->first()->user;
    $this->boss = User::factory()->superAdmin()->create();
    // The report reads the upload disk through a throwing copy; point it at the fake.
    app()->bind(MissingFiles::class, fn () => new MissingFiles(fn () => $this->disk));
});

test('a file that is gone from storage is listed, the ones that are there are not', function () {
    $kept = uploadedBy($this->student, 'D4', 'kept-manuscript.pdf');
    $lost = uploadedBy($this->student, 'D21', 'lost-manuscript.pdf');
    $this->disk->delete($lost->path);

    $this->actingAs($this->boss)->get(route('super-admin.missing-files.index'))->assertOk()
        ->assertSee('lost-manuscript.pdf')->assertDontSee('kept-manuscript.pdf')
        ->assertSeeText('1 of 2 uploaded files is missing')->assertSee('Tell the team');
});

test('when storage cannot be read nothing is called missing and nobody can be told', function () {
    uploadedBy($this->student, 'D4', 'manuscript.pdf');
    app()->bind(MissingFiles::class, fn () => new MissingFiles(fn () => throw new RuntimeException('Forbidden: wrong key')));

    $this->actingAs($this->boss)->get(route('super-admin.missing-files.index'))->assertOk()
        ->assertSee('could not be read')->assertSee('Forbidden: wrong key')
        ->assertDontSee('manuscript.pdf')->assertDontSee('Tell the team');
});

test('a completely empty storage warns that the bucket may be wrong', function () {
    $version = uploadedBy($this->student, 'D4', 'manuscript.pdf');
    $this->disk->delete($version->path);

    $this->actingAs($this->boss)->get(route('super-admin.missing-files.index'))->assertOk()
        ->assertSee('holds no uploaded files at all')->assertSee('wrong bucket');
});

test('an older version is not chased once a newer file exists', function () {
    $old = uploadedBy($this->student, 'D4', 'first.pdf');
    $new = uploadedBy($this->student, 'D4', 'second.pdf');
    $this->disk->delete($old->path);
    $this->disk->delete($new->path);

    $page = $this->actingAs($this->boss)->get(route('super-admin.missing-files.index'))->assertOk();
    $page->assertSee('A newer file exists')->assertSee('current file');
    expect(substr_count($page->getContent(), 'Tell the team'))->toBe(1);
});

test('telling the team notifies its members once, and records it', function () {
    $outsider = teamWith($this->term, 2)->activeMembers()->first()->user;
    $version = uploadedBy($this->student, 'D4', 'lost.pdf');
    $this->disk->delete($version->path);
    $document = Document::findOrFail($version->document_id);
    Notification::fake();   // after the set-up, which sends notifications of its own

    $this->actingAs($this->boss)->post(route('super-admin.missing-files.notify', $document))->assertSessionHas('status');

    foreach ($this->team->activeMembers()->with('user')->get() as $member) {
        Notification::assertSentTo($member->user, AppNotification::class, fn ($n) => $n->title === 'Please upload a file again');
    }
    Notification::assertNotSentTo($outsider, AppNotification::class);
    expect(Event::where('type', 'document.file_missing')->where('subject_id', $document->id)->count())->toBe(1);

    // A second press within the hour does not tell them again.
    $this->actingAs($this->boss)->post(route('super-admin.missing-files.notify', $document))->assertSessionHasErrors('notify');
    expect(Event::where('type', 'document.file_missing')->count())->toBe(1);
});

test('nobody is told when the file turns out to be there, or storage cannot be reached', function () {
    $version = uploadedBy($this->student, 'D4', 'present.pdf');
    $document = Document::findOrFail($version->document_id);
    Notification::fake();

    $this->actingAs($this->boss)->post(route('super-admin.missing-files.notify', $document))->assertSessionHasErrors('notify');

    app()->bind(MissingFiles::class, fn () => new MissingFiles(fn () => throw new RuntimeException('Timed out')));
    $this->actingAs($this->boss)->post(route('super-admin.missing-files.notify', $document))->assertSessionHasErrors('notify');

    Notification::assertNothingSent();
    expect(Event::where('type', 'document.file_missing')->count())->toBe(0);
});

test('only a super admin can see the report or tell a team', function () {
    $version = uploadedBy($this->student, 'D4', 'manuscript.pdf');
    foreach (['admin', 'coordinator', 'faculty', 'student'] as $role) {
        $user = User::factory()->{$role}()->create();
        $this->actingAs($user)->get(route('super-admin.missing-files.index'))->assertForbidden();
        $this->actingAs($user)->post(route('super-admin.missing-files.notify', $version->document_id))->assertForbidden();
    }
});
