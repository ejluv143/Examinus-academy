<?php

use App\Enums\Deliverable;
use App\Models\Defense;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Grade;
use App\Models\Term;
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
    expect($list)->toHaveCount(13)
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
    uploadTo('D15', UploadedFile::fake()->createWithContent('a.zip', 'x'))->assertJsonPath('errors.0.message', 'D15 accepts PDF files only.');
    uploadTo('D18', UploadedFile::fake()->createWithContent('a.zip', 'x'))->assertJsonPath('data.uploadDeliverable.number', 1);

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

test('the catalogue covers D1 to D21 and asks for the client letter first', function () {
    expect(Deliverable::cases())->toHaveCount(24)
        ->and(collect(Deliverable::uploads())->map->value->all())
        ->toBe(['D20', 'D21', 'D4', 'D23', 'D22', 'D15']);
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

test('chapters 1 to 3 stay locked until the adviser approves the client letter and the needs assessment', function () {
    config(['academy.require_prerequisites' => true]);
    $this->actingAs($this->member);

    $d4 = fn () => collect(gql('{ deliverables { code locked lockedReason } }')->json('data.deliverables'))->firstWhere('code', 'D4');
    expect($d4()['locked'])->toBeTrue()->and($d4()['lockedReason'])->toContain('Upload the client letter');
    uploadTo('D4', pdf())->assertJsonPath('errors.0.message', 'Upload the client letter (signed by the client and the adviser) and the needs assessment result. Chapters 1 to 3 open after that.');

    uploadTo('D20', pdf())->assertJsonPath('data.uploadDeliverable.number', 1);
    uploadTo('D21', pdf())->assertJsonPath('data.uploadDeliverable.number', 1);
    uploadTo('D4', pdf())->assertJsonPath('errors.0.message', 'Your adviser still has to approve the client letter (signed by the client and the adviser) and the needs assessment result. Chapters 1 to 3 open after that.');

    Document::query()->whereIn('deliverable', ['D20', 'D21'])->update(['status' => Document::APPROVED]);
    uploadTo('D4', pdf())->assertJsonPath('data.uploadDeliverable.number', 1);
    expect($d4()['locked'])->toBeFalse();
});

test('chapter 4 stays locked until the adviser approves the technology to use', function () {
    config(['academy.require_prerequisites' => true]);
    $this->actingAs($this->member);

    uploadTo('D22', pdf())->assertJsonPath('errors.0.message', 'Upload the technology to use (framework, database, and iot controllers and sensors if any). Chapter 4 opens after that.');

    uploadTo('D23', pdf())->assertJsonPath('data.uploadDeliverable.number', 1);
    uploadTo('D22', pdf())->assertJsonPath('errors.0.message', 'Your adviser still has to approve the technology to use (framework, database, and iot controllers and sensors if any). Chapter 4 opens after that.');

    Document::query()->where('deliverable', 'D23')->update(['status' => Document::APPROVED]);
    uploadTo('D22', pdf())->assertJsonPath('data.uploadDeliverable.number', 1);
});

test('a system defense project hands in one document only, and a capstone project never sees it', function () {
    $this->actingAs($this->member);
    expect(collect(gql(DELIVERABLE_LIST)->json('data.deliverables'))->pluck('code'))->not->toContain('D24');
    uploadTo('D24', pdf())->assertJsonPath('errors.0.message', 'The System Defense Document is only for system defense projects.');

    $system = Term::factory()->current()->create(['track' => 'system']);
    $this->team->update(['term_id' => $system->id]);
    $this->project->update(['term_id' => $system->id]);
    $this->withSession(['viewing_term_id' => $system->id]);
    $list = gql(DELIVERABLE_LIST)->json('data.deliverables');
    expect($list)->toHaveCount(1)->and($list[0]['code'])->toBe('D24')->and($list[0]['stage'])->toBe('System defense');

    uploadTo('D4', pdf())->assertJsonPath('errors.0.message', 'A system defense project hands in the System Defense Document only.');
    uploadTo('D24', pdf('system.pdf'))->assertJsonPath('data.uploadDeliverable.originalName', 'system.pdf');
});

test('the project card has a score card that shows the student their own result', function () {
    $this->actingAs($this->member)->get(route('student.projects.index'))->assertOk()->assertSee('View score')->assertSee('No score yet');

    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->subDay(), 'venue' => 'Hall A']);
    $seat = $this->team->memberFor($this->member);
    Grade::create(['defense_id' => $defense->id, 'team_member_id' => $seat->id, 'kind' => 'proposal', 'components' => ['manuscript' => 55], 'total' => 88.5, 'verdict' => 'Approved', 'issued_by' => User::factory()->faculty()->create()->id, 'issued_at' => now()]);

    $this->actingAs($this->member)->get(route('student.projects.index'))->assertSee('88.5')->assertSee('Approved')->assertDontSee('No score yet');
});
