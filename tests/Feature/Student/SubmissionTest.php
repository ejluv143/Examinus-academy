<?php

use App\Enums\Deliverable;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->member = $this->team->activeMembers()->first()->user;
    $this->project = app(ProjectService::class)->forTeam($this->team);
});

function pdf(string $name = 'manuscript.pdf', int $kb = 10): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, str_repeat('x', $kb * 1024));
}

function uploadTo(string $code, UploadedFile $file, ?string $note = null): TestResponse
{
    return gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "'.$code.'", file: $f'.($note ? ', note: '.json_encode($note) : '').') { number originalName } }', $file);
}

const DELIVERABLE_LIST = '{ deliverables { code stage isUpload versions { number originalName note } } }';

test('the submissions page loads the catalogue through the api, grouped by stage', function () {
    $this->actingAs($this->member)->get(route('student.submissions.index'))->assertOk()->assertSee('submissionsApp(', false);

    $list = gql(DELIVERABLE_LIST)->json('data.deliverables');
    expect($list)->toHaveCount(19)
        ->and(collect($list)->pluck('stage')->unique()->values()->all())->toBe(['Research Subject', 'Capstone 1', 'Capstone 2', 'All stages'])
        ->and(collect($list)->firstWhere('code', 'D4')['versions'])->toBe([]);
});

test('a student with no team is sent to create one', function () {
    $this->actingAs(User::factory()->create())->get(route('student.submissions.index'))
        ->assertRedirect(route('student.team.show'));
});

test('a team member uploads a deliverable and it is stored privately with a checksum', function () {
    $file = pdf();
    $this->actingAs($this->member);

    uploadTo('D4', $file, 'First draft')->assertJsonPath('data.uploadDeliverable.number', 1);

    $version = DocumentVersion::sole();
    expect($version->sha256)->toBe(hash_file('sha256', $file->getRealPath()))
        ->and($version->uploaded_by)->toBe($this->member->id)
        ->and($version->note)->toBe('First draft');
    Storage::disk('local')->assertExists($version->path);
    expect($version->path)->toStartWith('submissions/'.$this->project->id.'/D4/');
    expect(Event::where('type', 'document.uploaded')->count())->toBe(1);
});

test('each upload is a new version and old versions are kept', function () {
    $this->actingAs($this->member);
    uploadTo('D4', pdf());
    uploadTo('D4', pdf('v2.pdf', 20));

    expect(Document::count())->toBe(1)->and(DocumentVersion::orderBy('number')->pluck('number')->all())->toBe([1, 2]);
    $versions = collect(gql(DELIVERABLE_LIST)->json('data.deliverables'))->firstWhere('code', 'D4')['versions'];
    expect(collect($versions)->pluck('number')->all())->toBe([2, 1])->and($versions[0]['originalName'])->toBe('v2.pdf');
});

test('the file type is checked per deliverable', function () {
    $this->actingAs($this->member);

    uploadTo('D4', UploadedFile::fake()->createWithContent('a.docx', 'x'))->assertJsonPath('errors.0.message', 'D4 accepts PDF files only.');
    uploadTo('D18', pdf())->assertJsonPath('errors.0.message', 'D18 accepts ZIP files only.');
    uploadTo('D10', UploadedFile::fake()->createWithContent('a.docx', 'x'))->assertJsonPath('data.uploadDeliverable.number', 1);

    expect(DocumentVersion::count())->toBe(1);
});

test('generated forms and physical items cannot be uploaded', function () {
    $this->actingAs($this->member);

    uploadTo('D1', pdf())->assertJsonPath('errors.0.message', 'D1 is not uploaded as a file.');
    uploadTo('D9', pdf())->assertJsonPath('errors.0.message', 'D9 is not uploaded as a file.');
    uploadTo('D99', pdf())->assertJsonPath('errors.0.message', 'Unknown deliverable.');

    expect(DocumentVersion::count())->toBe(0);
});

test('a file over the size limit is refused', function () {
    config(['academy.upload_max_kb' => 100]);
    $this->actingAs($this->member);

    uploadTo('D4', pdf('big.pdf', 500))->assertJsonPath('errors.0.message', 'The file is larger than 0.1 MB.');
    expect(DocumentVersion::count())->toBe(0);
});

test('only team members can upload', function () {
    $this->actingAs(teamWith($this->term, 1)->activeMembers()->first()->user);
    uploadTo('D4', pdf())->assertJsonMissingPath('errors.0.message');

    // the outsider has their own team, so the file went to their project, not ours
    expect($this->project->documents()->count())->toBe(0);
    $this->actingAs(User::factory()->create());
    uploadTo('D4', pdf())->assertJsonPath('errors.0.message', 'Create or join a team first.');
});

test('only members download their team files', function () {
    $this->actingAs($this->member);
    uploadTo('D4', pdf());
    $version = DocumentVersion::sole();

    $this->get(route('student.submissions.download', $version))->assertOk();

    $outsider = teamWith($this->term, 1)->activeMembers()->first()->user;
    $this->actingAs($outsider)->get(route('student.submissions.download', $version))->assertForbidden();
    auth()->forgetGuards();
    $this->get(route('student.submissions.download', $version))->assertRedirect(route('login'));
});

test('the catalogue covers D1 to D19', function () {
    expect(Deliverable::cases())->toHaveCount(19)
        ->and(collect(Deliverable::uploads())->map->value->all())
        ->toBe(['D4', 'D6', 'D7', 'D8', 'D10', 'D11', 'D12', 'D13', 'D15', 'D16', 'D17', 'D18']);
});

test('the uploader deletes one version and the others stay', function () {
    $this->actingAs($this->member);
    uploadTo('D4', pdf());
    uploadTo('D4', pdf('v2.pdf'));
    $v1 = DocumentVersion::where('number', 1)->first();

    $this->delete(route('student.submissions.destroy', $v1))->assertOk();

    expect(DocumentVersion::pluck('number')->all())->toBe([2]);
    Storage::disk('local')->assertMissing($v1->path);
    expect(Event::where('type', 'document.version_deleted')->count())->toBe(1);
});

test('deleting the last version removes the document, and an approved one is locked', function () {
    $this->actingAs($this->member);
    uploadTo('D4', pdf());
    $this->delete(route('student.submissions.destroy', DocumentVersion::sole()))->assertOk();
    expect(Document::count())->toBe(0);

    uploadTo('D4', pdf());
    Document::sole()->update(['status' => Document::APPROVED]);
    $this->delete(route('student.submissions.destroy', DocumentVersion::sole()))->assertForbidden();
});

test('a teammate cannot delete a version someone else uploaded', function () {
    $this->actingAs($this->member);
    uploadTo('D4', pdf());
    $other = $this->team->activeMembers()->get()->pluck('user')->firstWhere('id', '!=', $this->member->id);

    $this->actingAs($other)->delete(route('student.submissions.destroy', DocumentVersion::sole()))->assertForbidden();
    expect(DocumentVersion::count())->toBe(1);
});
