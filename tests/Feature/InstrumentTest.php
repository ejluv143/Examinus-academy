<?php

use App\Models\Event;
use App\Models\Instrument;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\InstrumentScores;
use App\Support\InstrumentTemplates;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->member = $this->team->activeMembers()->first()->user;
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->coordinator = User::factory()->coordinator()->create();
});

function startInstrument(string $type): Instrument
{
    test()->actingAs(test()->member)->post(route('student.instruments.store'), ['type' => $type])->assertRedirect();

    return Instrument::latest('id')->firstOrFail();
}

// ---- the standard content and the formulas ----

test('the templates follow the model documents', function () {
    $f = InstrumentTemplates::defaults('functional', 'My System');
    expect($f['system'])->toBe('My System')->and(array_keys($f['session']))->toContain('test_date', 'network')
        ->and($f['modules'][0]['cases'][0]['id'])->toBe('TC-AUTH-01')->and(array_column($f['signoff'], 'role'))->toContain('Tester', 'Project Adviser');

    $u = InstrumentTemplates::defaults('usability', 'My System');
    expect($u['statements'])->toHaveCount(8)->and($u['purpose'])->toContain('ISO/IEC 25010')->and($u['statements'][0]['text'])->toBe('The system interface is clear and understandable.');

    $r = InstrumentTemplates::defaults('research', 'My System');
    expect(array_column($r['e1']['groups'], 'name'))->toBe(['Functional Suitability', 'Performance Efficiency', 'Usability (Interaction Capability)', 'Security', 'Reliability'])
        ->and(array_column($r['e3']['groups'], 'name'))->toBe(['Real-Time Monitoring', 'Automated Reporting', 'Administrative Oversight and Accountability', 'Consistency and Fairness'])
        ->and($r['e4']['rows'])->not->toBeEmpty();
});

test('the weighted mean and its reading use the school scale', function () {
    expect(InstrumentScores::mean([5, 4, 4, 3]))->toBe(4.0)->and(InstrumentScores::mean([null, '', 9, 0]))->toBeNull();
    foreach ([[4.5, 'Highly Acceptable'], [4.49, 'Acceptable'], [3.5, 'Acceptable'], [3.49, 'Moderately Acceptable'], [2.5, 'Moderately Acceptable'], [2.49, 'Slightly Acceptable'], [1.5, 'Slightly Acceptable'], [1.49, 'Not Acceptable'], [1.0, 'Not Acceptable']] as [$mean, $text]) {
        expect(InstrumentScores::reading($mean)[1])->toBe($text, "mean {$mean}");
    }
});

test('the functional summary counts planned and passed cases per module and in total', function () {
    $data = ['modules' => [
        ['code' => 'AUTH', 'name' => 'User Authentication', 'cases' => [['status' => 'pass'], ['status' => 'pass'], ['status' => 'fail'], ['status' => '']]],
        ['code' => 'USER', 'name' => 'Accounts', 'cases' => [['status' => 'pass'], ['status' => 'pass']]],
    ]];
    $s = InstrumentScores::functional($data);

    expect($s['rows'][0])->toMatchArray(['planned' => 4, 'passed' => 2, 'failed' => 1, 'rate' => 50.0, 'outcome' => 'Needs correction'])
        ->and($s['rows'][1])->toMatchArray(['planned' => 2, 'passed' => 2, 'rate' => 100.0, 'outcome' => 'Validated'])
        ->and($s['total'])->toMatchArray(['planned' => 6, 'passed' => 4, 'rate' => 66.7, 'outcome' => 'Needs correction']);
});

test('the usability result and task counts are worked out', function () {
    $data = InstrumentTemplates::defaults('usability', 'S');
    foreach ($data['statements'] as $i => &$s) {
        $s['rating'] = $i < 4 ? 5 : 4;
    }
    $data['roles'][0]['tasks'] = [['result' => 'completed'], ['result' => 'completed'], ['result' => 'assisted'], ['result' => 'not_completed']];
    $r = InstrumentScores::usability($data);

    expect($r['mean'])->toBe(4.5)->and($r['reading'][1])->toBe('Highly Acceptable')->and($r['tasks'])->toBe(['completed' => 2, 'assisted' => 1, 'not_completed' => 1])
        ->and($r['percent']['completed'])->toBe(50.0)->and($r['percent']['assisted'])->toBe(25.0);
});

test('the research instruments compute means, time reduction, accuracy and audit rates', function () {
    $data = InstrumentTemplates::defaults('research', 'S');
    foreach ($data['e1']['groups'][0]['statements'] as $i => $_) {
        $data['e1']['groups'][0]['statements'][$i]['rating'] = 5;
    }
    $data['e1']['groups'][1]['statements'][0]['rating'] = 3;
    $data['e2']['tasks'][0] = ['code' => 'T1', 'task' => 'File a report', 'manual' => ['t' => ['60', '58', '62'], 'errors' => '', 'checked' => ''], 'system' => ['t' => ['8', '8', '8'], 'errors' => '1', 'checked' => '10']];
    $data['e4']['rows'] = [
        ['expected' => 'Logged', 'result' => 'yes'], ['expected' => 'Logged', 'result' => 'yes'], ['expected' => 'Logged', 'result' => 'no'], ['expected' => 'Logged', 'result' => ''],
        ['expected' => 'Blocked', 'result' => 'yes'], ['expected' => 'blocked', 'result' => 'yes'],
    ];
    $r = InstrumentScores::research($data);

    expect($r['e1']['groups'][0]['mean'])->toBe(5.0)->and($r['e1']['groups'][1]['mean'])->toBe(3.0)->and($r['e1']['overall'])->toBe(4.67)
        ->and($r['e2']['rows'][0])->toMatchArray(['manual' => 60.0, 'system' => 8.0, 'reduction' => 86.7])->and($r['e2']['accuracy'])->toBe(90.0)
        ->and($r['e4']['audit'])->toMatchArray(['yes' => 2, 'of' => 4, 'percent' => 50.0])->and($r['e4']['access'])->toMatchArray(['yes' => 2, 'of' => 2, 'percent' => 100.0]);
});

// ---- the team fills in, saves, prints ----

test('a team starts each form from the standard template and the editor opens', function () {
    $expect = ['functional' => 'Test Session Details', 'usability' => 'Post-Test Usability Feedback', 'research' => 'E.1 ISO/IEC 25010 questionnaire'];

    $this->actingAs($this->member)->get(route('student.instruments.index'))->assertOk()
        ->assertSee('Functional Test Case Form')->assertSee('Usability Test')->assertSee('Appendix E: Research Instruments')->assertSee('upload a file you already made');

    foreach ($expect as $type => $text) {
        $instrument = startInstrument($type);
        expect($instrument->team_id)->toBe($this->team->id)->and($instrument->source)->toBe('app')->and($instrument->status)->toBe('draft');
        $this->get(route('student.instruments.edit', $instrument))->assertOk()->assertSee($text);
    }
    expect(Event::where('type', 'instrument.created')->count())->toBe(3);
});

test('the editor saves the form, keeps only its own fields and refuses a huge one', function () {
    $i = startInstrument('functional');
    $data = $i->data;
    $data['session']['testers'] = 'EJ and Ana';
    $data['modules'][0]['cases'][0]['status'] = 'pass';
    $data['not_a_field'] = 'x';

    $this->putJson(route('student.instruments.update', $i), ['title' => 'Round 1 tests', 'data' => $data])
        ->assertOk()->assertJsonPath('summary.total.passed', 1)->assertJsonPath('summary.total.planned', 4)->assertJsonStructure(['saved_at']);

    $i->refresh();
    expect($i->title)->toBe('Round 1 tests')->and($i->data['session']['testers'])->toBe('EJ and Ana')->and($i->data)->not->toHaveKey('not_a_field');

    $data['setup'][0]['setup'] = str_repeat('x', 700000);
    $this->putJson(route('student.instruments.update', $i), ['title' => 'Round 1 tests', 'data' => $data])->assertStatus(422);
    $this->putJson(route('student.instruments.update', $i), ['title' => '', 'data' => []])->assertStatus(422);
});

test('the print view is the standard document with the figures filled in', function () {
    $f = startInstrument('functional');
    $d = $f->data;
    $d['modules'][0]['cases'][0]['status'] = 'pass';
    $d['modules'][0]['cases'][1]['status'] = 'fail';
    $f->update(['data' => $d]);
    $this->get(route('instruments.print', $f))->assertOk()
        ->assertSee('Functional Test Case Form')->assertSee('Test Session Details')->assertSee('How to Use This Form')->assertSee('Table 1. Summary of Functional Requirement Testing (N = 4 scenarios)')
        ->assertSee('Table 2. Unit Testing Result by Development Iteration')->assertSee('Sign-Off')->assertSee('TC-AUTH-01')->assertSee('☒ PASS')->assertSee('Needs correction')->assertSee('Print / Save as PDF');

    $u = startInstrument('usability');
    $d = $u->data;
    foreach ($d['statements'] as $i => $s) {
        $d['statements'][$i]['rating'] = 4;
    }
    $u->update(['data' => $d]);
    $this->get(route('instruments.print', $u))->assertOk()->assertSee('USABILITY TEST')->assertSee('ISO/IEC 25010')->assertSee('Observer')->assertSee('Weighted Mean = Σ(f × x) ÷ N', false)
        ->assertSee('Acceptable')->assertSee('4.00');

    $r = startInstrument('research');
    $this->get(route('instruments.print', $r))->assertOk()->assertSee('APPENDIX E – RESEARCH INSTRUMENTS')->assertSee('E.1 ISO/IEC 25010 Software Quality Evaluation Questionnaire')
        ->assertSee('Functional Suitability')->assertSee('E.2 Operational Effectiveness Comparison Sheet')->assertSee('E.3 Transparency and Accountability Evaluation Tool')
        ->assertSee('E.4 Transparency and Accountability Evaluation Tool')->assertSee('Audit trail completeness');
});

// ---- upload instead ----

test('a team uploads a form it already made, and downloads it again', function () {
    $this->actingAs($this->member)->post(route('student.instruments.upload'), ['type' => 'usability', 'title' => 'Our usability test', 'file' => UploadedFile::fake()->create('usability.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')])
        ->assertRedirect(route('student.instruments.index'));

    $i = Instrument::sole();
    expect($i->source)->toBe('upload')->and($i->title)->toBe('Our usability test')->and($i->original_name)->toBe('usability.docx')->and($i->data)->toBeNull();
    Storage::disk('local')->assertExists($i->file_path);

    $this->get(route('instruments.file', $i))->assertOk()->assertDownload('usability.docx');
    $this->get(route('student.instruments.index'))->assertSee('Uploaded file: usability.docx');
    $this->get(route('student.instruments.edit', $i))->assertRedirect(route('student.instruments.index'));
    $this->get(route('instruments.print', $i))->assertNotFound();
});

test('only pdf and word files are accepted', function () {
    $this->actingAs($this->member)->post(route('student.instruments.upload'), ['type' => 'functional', 'file' => UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');
    $this->post(route('student.instruments.upload'), ['type' => 'nonsense', 'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('type');
    expect(Instrument::count())->toBe(0);
});

// ---- sharing with the adviser and the coordinator ----

test('a shared form reaches the adviser and the coordinator, a draft does not', function () {
    $i = startInstrument('functional');
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk()->assertDontSee('Test &amp; research forms', false);

    $this->actingAs($this->member)->post(route('student.instruments.share', $i))->assertRedirect();
    expect($i->fresh()->isFinal())->toBeTrue()->and(Event::where('type', 'instrument.shared')->count())->toBe(1);
    expect($this->adviser->fresh()->notifications->pluck('data.title'))->toContain('New form from Team '.$this->team->alias);

    // The coordinator sees the list on the team page; the adviser opens forms from Form Reviews instead.
    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertOk()->assertSee('Test &amp; research forms', false)->assertSee('Functional Test Case Form');
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk()->assertDontSee('Test &amp; research forms', false);
    foreach ([$this->adviser, $this->coordinator] as $staff) {
        $this->actingAs($staff)->get(route('instruments.print', $i))->assertOk()->assertSee('Test Session Details');
    }

    // Taking it back hides it from the team page again.
    $this->actingAs($this->member)->post(route('student.instruments.share', $i));
    expect($i->fresh()->isFinal())->toBeFalse();
    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertDontSee('Test &amp; research forms', false);
});

test('an uploaded form is shared and downloaded the same way', function () {
    $this->actingAs($this->member)->post(route('student.instruments.upload'), ['type' => 'research', 'file' => UploadedFile::fake()->create('appendix-e.pdf', 80, 'application/pdf')]);
    $i = Instrument::sole();
    $this->post(route('student.instruments.share', $i));

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertSee('appendix-e.pdf');
    $this->get(route('instruments.file', $i))->assertOk()->assertDownload('appendix-e.pdf');
});

// ---- who may not ----

test('other teams, other advisers and signed-out visitors cannot reach a team\'s forms', function () {
    $i = startInstrument('usability');
    $otherStudent = teamWith($this->term, 2)->activeMembers()->first()->user;
    $otherAdviser = User::factory()->faculty()->create();

    $this->actingAs($otherStudent);
    $this->get(route('instruments.print', $i))->assertForbidden();
    $this->get(route('student.instruments.edit', $i))->assertForbidden();
    $this->putJson(route('student.instruments.update', $i), ['title' => 'Hacked', 'data' => $i->data])->assertForbidden();
    $this->post(route('student.instruments.share', $i))->assertForbidden();
    $this->delete(route('student.instruments.destroy', $i))->assertForbidden();

    $this->actingAs($otherAdviser)->get(route('instruments.print', $i))->assertForbidden();

    // Staff read what is shared but never change it.
    $this->actingAs($this->adviser)->get(route('student.instruments.edit', $i))->assertForbidden();
    $this->putJson(route('student.instruments.update', $i), ['title' => 'Edited', 'data' => $i->data])->assertForbidden();

    auth()->logout();
    $this->get(route('instruments.print', $i))->assertRedirect('/login');
    expect($i->fresh()->title)->not->toBe('Hacked')->and($i->fresh()->title)->not->toBe('Edited');
});

test('deleting a form also removes an uploaded file', function () {
    $this->actingAs($this->member)->post(route('student.instruments.upload'), ['type' => 'functional', 'file' => UploadedFile::fake()->create('f.pdf', 30, 'application/pdf')]);
    $i = Instrument::sole();
    $path = $i->file_path;

    $this->delete(route('student.instruments.destroy', $i))->assertRedirect(route('student.instruments.index'));

    expect(Instrument::count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});

test('the student menu links to the forms, and a student without a team is sent to make one', function () {
    $this->actingAs($this->member)->get(route('student.dashboard'))->assertSee('Test &amp; Research Forms', false);

    $loner = User::factory()->create();
    $this->actingAs($loner)->get(route('student.instruments.index'))->assertRedirect(route('student.team.show'));
});
