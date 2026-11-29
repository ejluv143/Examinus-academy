<?php

use App\Models\Consultation;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ConsultationLog;
use App\Services\ConsultationService;
use App\Services\ProjectService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-11-30 02:00:00');   // 10:00 AM in Manila
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->members = $this->team->activeMembers()->with('user')->get();
    $this->lead = $this->members[0]->user;
    $this->second = $this->members[1];
    $this->third = $this->members[2];
});

afterEach(fn () => Carbon::setTestNow());

test('a student sees the consultation page with a start form', function () {
    $this->actingAs($this->lead)->get('/student/consultations')
        ->assertOk()->assertSee('Start a consultation')->assertSee('Dr. Adviser')->assertSee('Export CSV')->assertSee('Export PDF')
        ->assertSee('No consultations recorded yet');
});

test('pressing start stamps the time on the server and marks the starter present', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start', ['topic' => 'Chapter 3'])->assertSessionHas('status');

    $c = Consultation::first();
    expect($c->started_at->toDateTimeString())->toBe('2026-11-30 02:00:00')
        ->and($c->ended_at)->toBeNull()->and($c->isLive())->toBeTrue()
        ->and($c->topic)->toBe('Chapter 3')->and($c->adviser_id)->toBe($this->adviser->id)->and($c->started_by)->toBe($this->lead->id)
        ->and($c->held_on->toDateString())->toBe('2026-11-30')
        ->and($c->attendances)->toHaveCount(1);

    $this->actingAs($this->lead)->get('/student/consultations')->assertSee('In progress')->assertSee('Started 10:00 AM')->assertSee('Chapter 3');
});

test('the start time cannot be typed in by the student', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start', ['started_at' => '2020-01-01 08:00:00', 'ended_at' => '2020-01-01 09:00:00', 'held_on' => '2020-01-01']);

    expect(Consultation::first()->started_at->toDateTimeString())->toBe('2026-11-30 02:00:00')->and(Consultation::first()->ended_at)->toBeNull();
});

test('ending stamps the end time, works out the duration and fixes who was present', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start', ['present' => [$this->second->id]]);
    $c = Consultation::first();

    Carbon::setTestNow('2026-11-30 03:05:10');   // 65 minutes later
    $this->actingAs($this->second->user)->post("/student/consultations/{$c->id}/end", ['notes' => 'Agreed on the survey.'])->assertSessionHas('status');

    $c->refresh();
    expect($c->ended_at->toDateTimeString())->toBe('2026-11-30 03:05:10')->and($c->durationMinutes())->toBe(65)->and($c->isLive())->toBeFalse()
        ->and($c->notes)->toBe('Agreed on the survey.')->and($c->attendee_ids)->toEqualCanonicalizing([$this->members[0]->id, $this->second->id]);
    expect(Consultation::formatMinutes(65))->toBe('1 h 05 min')->and(Consultation::formatMinutes(12))->toBe('12 min')->and(Consultation::formatMinutes(0))->toBe('under a minute');
    expect(Event::whereIn('type', ['consultation.started', 'consultation.ended'])->count())->toBe(2);
});

test('members are marked present and can be taken back, except the starter', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start');
    $c = Consultation::first();

    Carbon::setTestNow('2026-11-30 02:10:00');
    $this->actingAs($this->second->user)->post("/student/consultations/{$c->id}/present", ['member' => $this->third->id]);
    expect($c->attendances()->where('team_member_id', $this->third->id)->first()->checked_in_at->toDateTimeString())->toBe('2026-11-30 02:10:00');

    $this->actingAs($this->lead)->delete("/student/consultations/{$c->id}/present", ['member' => $this->third->id]);
    expect($c->attendances()->count())->toBe(1);

    $this->actingAs($this->lead)->delete("/student/consultations/{$c->id}/present", ['member' => $this->members[0]->id])->assertSessionHasErrors('consultation');
    expect($c->attendances()->count())->toBe(1);
});

test('a team has one running consultation at a time', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start');
    $this->actingAs($this->second->user)->post('/student/consultations/start')->assertSessionHasErrors('consultation');

    expect(Consultation::count())->toBe(1);
});

test('a team without an adviser cannot start one', function () {
    ProjectStaff::where('project_id', $this->project->id)->delete();

    $this->actingAs($this->lead)->post('/student/consultations/start')->assertSessionHasErrors('consultation');
    expect(Consultation::count())->toBe(0);
});

test('a running consultation is not counted or exported until it ends', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start');

    expect(app(ConsultationService::class)->countInMonth($this->project, now()))->toBe(0);
    expect((new ConsultationLog($this->team))->sessions())->toHaveCount(0);

    Carbon::setTestNow('2026-11-30 02:30:00');
    $this->actingAs($this->lead)->post('/student/consultations/'.Consultation::first()->id.'/end');

    expect(app(ConsultationService::class)->countInMonth($this->project, now()))->toBe(1);
});

test('a session started by mistake can be discarded', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start');
    $c = Consultation::first();

    $this->actingAs($this->lead)->delete("/student/consultations/{$c->id}")->assertSessionHas('status');

    expect(Consultation::count())->toBe(0)->and(Event::where('type', 'consultation.cancelled')->exists())->toBeTrue();
});

test('only the team can touch its consultation', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start');
    $c = Consultation::first();
    $otherTeam = teamWith($this->term, 3);
    $outsider = $otherTeam->activeMembers()->first()->user;

    $this->actingAs($outsider)->post("/student/consultations/{$c->id}/end")->assertNotFound();
    $this->actingAs($outsider)->post("/student/consultations/{$c->id}/present", ['member' => $this->second->id])->assertNotFound();
    $this->actingAs($outsider)->delete("/student/consultations/{$c->id}")->assertNotFound();
    $this->actingAs($this->adviser)->get('/student/consultations')->assertForbidden();
    expect($c->fresh()->isLive())->toBeTrue();
});

test('the ended session cannot be ended again', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start');
    $c = Consultation::first();
    $this->actingAs($this->lead)->post("/student/consultations/{$c->id}/end");

    $this->actingAs($this->lead)->post("/student/consultations/{$c->id}/end")->assertSessionHasErrors('consultation');
    $this->actingAs($this->lead)->delete("/student/consultations/{$c->id}")->assertSessionHasErrors('consultation');
});

function runSession($test, $user, array $present, string $end, string $notes = 'Notes'): Consultation
{
    $test->actingAs($user)->post('/student/consultations/start', ['topic' => 'Topic', 'present' => $present]);
    $c = Consultation::latest('id')->first();
    Carbon::setTestNow($end);
    $test->actingAs($user)->post("/student/consultations/{$c->id}/end", ['notes' => $notes]);

    return $c->fresh();
}

test('the log and the attendance summary come from the recorded sessions', function () {
    runSession($this, $this->lead, [$this->second->id], '2026-11-30 02:30:00');           // 30 min, two present
    Carbon::setTestNow('2026-12-02 02:00:00');
    runSession($this, $this->lead, [], '2026-12-02 02:45:00');                            // 45 min, only the lead

    $log = new ConsultationLog($this->team);
    expect($log->sessions())->toHaveCount(2)->and($log->totalMinutes())->toBe(75);

    $summary = $log->summary()->keyBy('name');
    expect($summary[$this->lead->name]['attended'])->toBe(2)->and($summary[$this->lead->name]['minutes'])->toBe(75)->and($summary[$this->lead->name]['percent'])->toBe(100)
        ->and($summary[$this->second->user->name]['attended'])->toBe(1)->and($summary[$this->second->user->name]['percent'])->toBe(50)->and($summary[$this->second->user->name]['minutes'])->toBe(30)
        ->and($summary[$this->third->user->name]['attended'])->toBe(0);
});

test('the CSV has times, duration, attendance and the summary, and is safe in a spreadsheet', function () {
    runSession($this, $this->lead, [$this->second->id], '2026-11-30 02:30:00', '=HYPERLINK("http://evil")');

    $response = $this->actingAs($this->lead)->get('/student/consultations/export/csv');
    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = $response->streamedContent();

    expect($csv)->toContain('Consultation log')->toContain($this->team->alias)
        ->toContain('Nov 30, 2026')->toContain('10:00:00 AM')->toContain('10:30:00 AM')->toContain('30')
        ->toContain('Recorded live by the team')->toContain($this->second->user->name)->toContain('Attendance summary')->toContain('Dr. Adviser')
        ->toContain("'=HYPERLINK")->not->toContain(',=HYPERLINK');
    expect($response->headers->get('content-disposition'))->toContain('consultation-log-');
});

test('the PDF downloads', function () {
    runSession($this, $this->lead, [], '2026-11-30 02:20:00');

    $response = $this->actingAs($this->lead)->get('/student/consultations/export/pdf');
    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(str_starts_with($response->getContent(), '%PDF'))->toBeTrue();
    $this->actingAs($this->lead)->get('/student/consultations/export/docx')->assertNotFound();
});

test('the adviser sees the recorded times and can export only their own teams', function () {
    runSession($this, $this->lead, [$this->second->id], '2026-11-30 02:30:00');

    $this->actingAs($this->adviser)->get('/consultations')->assertOk()->assertSee('10:00:00 AM to 10:30:00 AM')->assertSee('30 min')->assertSee('Recorded by the team');
    $this->actingAs($this->adviser)->get("/consultations/{$this->team->id}/export/csv")->assertOk();
    $this->actingAs($this->adviser)->get("/consultations/{$this->team->id}/export/pdf")->assertOk();

    $stranger = User::factory()->faculty()->create();
    $this->actingAs($stranger)->get("/consultations/{$this->team->id}/export/csv")->assertForbidden();
    $this->actingAs($this->lead)->get("/consultations/{$this->team->id}/export/csv")->assertForbidden();
});

test('adviser logged consultations still work and appear in the same log', function () {
    $this->actingAs($this->adviser)->post("/consultations/{$this->team->id}", ['held_on' => '2026-11-20', 'notes' => 'Checked the outline.', 'attendees' => [$this->second->id]])->assertSessionHasNoErrors();

    $log = new ConsultationLog($this->team);
    expect($log->sessions())->toHaveCount(1)->and($log->sessions()[0]['mode'])->toBe('Logged by the adviser')->and($log->sessions()[0]['start'])->toBeNull();
    $this->actingAs($this->lead)->get('/student/consultations')->assertSee('Checked the outline.')->assertSee('Logged by the adviser');
});

test('a student without a team is sent to make one', function () {
    $loner = User::factory()->student()->create();

    $this->actingAs($loner)->get('/student/consultations')->assertRedirect(route('student.team.show'));
});

test('the adviser sees attendance per student and who was present or absent in each consultation', function () {
    runSession($this, $this->lead, [$this->second->id], '2026-11-30 02:30:00');

    $page = $this->actingAs($this->adviser)->get('/consultations');
    $page->assertOk()->assertSee('Show attendance and consultations (1)');
    $page->assertSee($this->lead->name)->assertSee($this->second->user->name)->assertSee('1 of 1')->assertSee('0 of 1')
        ->assertSee('Present:')->assertSee('Absent: '.$this->third->user->name)->assertSee('10:00:00 AM to 10:30:00 AM')->assertSee('Recorded by the team');
});

test('the adviser sees a consultation that is running right now, with who is present so far', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start', ['topic' => 'Live check', 'present' => [$this->second->id]]);

    $this->actingAs($this->adviser)->get('/consultations')->assertSee('In progress now')->assertSee('Live check')->assertSee('2 present so far');
    $this->actingAs($this->adviser)->get("/projects/{$this->team->id}")->assertSee('Consultation in progress since 10:00 AM')->assertSee('Live check');
});

test('the project page shows consultations and attendance to the adviser and the coordinator', function () {
    runSession($this, $this->lead, [], '2026-11-30 02:20:00');
    $coordinator = User::factory()->coordinator()->create();

    foreach ([$this->adviser, $coordinator] as $viewer) {
        $this->actingAs($viewer)->get("/projects/{$this->team->id}")->assertOk()->assertSee('Consultations and attendance')->assertSee('20 min')->assertSee('Absent: ');
    }
    $this->actingAs($this->adviser)->get("/projects/{$this->team->id}")->assertSee('Export CSV');
    $this->actingAs($coordinator)->get("/projects/{$this->team->id}")->assertDontSee('Export CSV');
});

test('an adviser of another team cannot see this team\'s attendance', function () {
    runSession($this, $this->lead, [], '2026-11-30 02:20:00');
    $stranger = User::factory()->faculty()->create();

    $this->actingAs($stranger)->get("/projects/{$this->team->id}")->assertForbidden();
});
