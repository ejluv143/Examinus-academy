<?php

use App\Enums\ProjectStatus;
use App\Models\Defense;
use App\Models\Journal;
use App\Models\ProjectStaff;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\FindingService;
use App\Services\GradingService;
use App\Services\PanelService;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Issue a final-defense verdict for a team: every panelist gives every student $oral and $skills, and $output for the team. */
function reportVerdict($test, $team, int $output, int $oral, int $skills, string $kind = 'final'): Defense
{
    $defense = Defense::create(['team_id' => $team->id, 'kind' => $kind, 'scheduled_at' => now()->subDays(2), 'venue' => 'Hall '.uniqid()]);
    $svc = app(PanelService::class);
    $panel = [User::factory()->faculty()->create(), User::factory()->faculty()->create(), User::factory()->faculty()->create()];
    foreach ([[0, 'chair'], [1, 'member'], [2, 'member']] as [$i, $role]) {
        $svc->assign($defense, $panel[$i], $role, $test->coordinator);
    }
    $ids = $team->activeMembers()->pluck('id');
    $grading = app(GradingService::class);
    foreach ($panel as $user) {
        $grading->save($defense, $user, ['output' => $output, 'oral' => $ids->mapWithKeys(fn ($id) => [$id => $oral])->all(), 'skills' => $ids->mapWithKeys(fn ($id) => [$id => $skills])->all()]);
    }
    $grading->issue($defense, $panel[0]);

    return $defense->fresh();
}

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->coordinator = User::factory()->coordinator()->create();
    $this->team = teamWith($this->term, 3);
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
});

test('guests are sent to login and only the coordinator and admin open the reports', function () {
    $this->get('/reports')->assertRedirect('/login');
    foreach ([$this->adviser, $this->team->activeMembers()->first()->user] as $user) {
        $this->actingAs($user)->get('/reports')->assertForbidden();
        $this->actingAs($user)->get(route('reports.export', 'grades'))->assertForbidden();
    }
    $this->actingAs(User::factory()->admin()->create())->get('/reports')->assertOk();
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Reports');
    $this->actingAs($this->adviser)->get('/dashboard')->assertDontSee('Reports');
});

test('the reports are real: no sample data and no made-up figures', function () {
    $this->actingAs($this->coordinator)->get('/reports')->assertOk()->assertSeeText('Term reports')->assertDontSee('Sample data')->assertDontSee('ABET')->assertDontSee('Turnitin')
        ->assertSee('No verdicts issued yet.')->assertSee('Grades per student (.csv)');
});

test('without an open term the page says so', function () {
    Term::query()->update(['is_current' => false]);

    $this->actingAs($this->coordinator)->get('/reports')->assertOk()->assertSee('No term is open yet');
});

test('the summary counts teams, students, proposals, defenses, verdicts and approvals', function () {
    teamWith($this->term, 2);
    $this->project->update(['status' => ProjectStatus::Proposed]);
    reportVerdict($this, $this->team, 55, 16, 12);
    Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall Z']);

    $summary = $this->actingAs($this->coordinator)->get('/reports')->viewData('report')['summary'];

    expect($summary)->toBe(['teams' => 2, 'students' => 5, 'submitted' => 1, 'defenses' => 2, 'verdicts' => 1, 'approved' => 0]);
});

test('verdicts are counted per student with the mean total and the guidelines bands', function () {
    $second = teamWith($this->term, 3);
    $third = teamWith($this->term, 3);
    reportVerdict($this, $this->team, 55, 16, 12);   // 83 Accepted
    reportVerdict($this, $second, 55, 5, 5);         // 65 Re-defense
    reportVerdict($this, $third, 30, 5, 5);          // 40 Not Accepted

    $final = $this->actingAs($this->coordinator)->get('/reports')->viewData('report')['verdicts']['final'];

    expect($final['total'])->toBe(9)->and($final['mean'])->toBe(round((83 + 65 + 40) / 3, 2))
        ->and(collect($final['bands'])->pluck('count', 'verdict')->all())->toBe(['Accepted' => 3, 'Re-defense' => 3, 'Not Accepted' => 3]);
    $this->actingAs($this->coordinator)->get('/reports')->assertSee('Accepted 70–100')->assertSee('Re-defense 65–69')->assertSee('Mean score by part');
});

test('the mean of each part is worked out against its weight', function () {
    reportVerdict($this, $this->team, 50, 10, 20);
    reportVerdict($this, teamWith($this->term, 3), 60, 20, 10);

    $parts = collect($this->actingAs($this->coordinator)->get('/reports')->viewData('report')['components']['final']['parts'])->pluck('mean', 'label');

    expect($parts['Capstone project output (system / application)'])->toBe(55.0)->and($parts['Individual oral examination'])->toBe(15.0)->and($parts['Skills test (debugging and code explanation)'])->toBe(15.0);
});

test('categories show teams, the mean final score and finished approvals', function () {
    $this->project->update(['category' => 'web']);
    $other = teamWith($this->term, 3);
    app(ProjectService::class)->forTeam($other)->update(['category' => 'mobile']);
    reportVerdict($this, $this->team, 55, 16, 12);

    $categories = collect($this->actingAs($this->coordinator)->get('/reports')->viewData('report')['categories'])->keyBy('label');

    expect($categories)->toHaveCount(2)->and($categories['Web applications (at least alpha tested on a live server)']['mean'])->toBe(83.0)
        ->and($categories['Mobile computing systems']['mean'])->toBeNull();
});

test('teams by status and uploads by deliverable are counted', function () {
    $second = teamWith($this->term, 3);
    app(ProjectService::class)->forTeam($second)->update(['status' => ProjectStatus::Proposed]);
    $this->actingAs($this->team->activeMembers()->first()->user);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4 a'));

    $report = $this->actingAs($this->coordinator)->get('/reports')->viewData('report');

    expect(collect($report['statuses'])->pluck('count', 'value')->all())->toBe(['draft' => 1, 'proposed' => 1, 'revision_requested' => 0, 'approved_by_adviser' => 0])
        ->and(collect($report['deliverables'])->firstWhere('code', 'D4')['count'])->toBe(1)->and(collect($report['deliverables'])->firstWhere('code', 'D21')['count'])->toBe(0);
});

test('workload counts teams advised, panels and consultations on track', function () {
    $this->project->consultations()->createMany([
        ['adviser_id' => $this->adviser->id, 'held_on' => now()->toDateString(), 'notes' => 'one'],
        ['adviser_id' => $this->adviser->id, 'held_on' => now()->toDateString(), 'notes' => 'two'],
    ]);
    $other = Defense::create(['team_id' => teamWith($this->term, 3)->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(9), 'venue' => 'Hall Q']);
    app(PanelService::class)->assign($other, $this->adviser, 'member', $this->coordinator);

    $row = collect($this->actingAs($this->coordinator)->get('/reports')->viewData('report')['faculty'])->firstWhere('name', 'Dr. Ada Adviser');

    expect($row)->toBe(['name' => 'Dr. Ada Adviser', 'advised' => 1, 'panels' => 1, 'max' => 5, 'onTrack' => 1]);
});

test('compliance counts advisers, consultations, journals, open comments and critical findings', function () {
    teamWith($this->term, 3);   // a team with no adviser
    Journal::create(['team_member_id' => $this->team->activeMembers()->first()->id, 'week_of' => now()->startOfWeek(), 'body' => 'Did the work this week.', 'hours' => 3]);
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(2), 'venue' => 'Hall B']);
    app(FindingService::class)->add($defense, $this->adviser, 'Security', 'Open hole.', 'critical', 'Close it.');

    $c = $this->actingAs($this->coordinator)->get('/reports')->viewData('report')['compliance'];

    expect($c['advisers'])->toBe(['done' => 1, 'total' => 2])->and($c['consultations'])->toBe(['done' => 0, 'total' => 1])->and($c['journals'])->toBe(['done' => 1, 'total' => 6])
        ->and($c['criticalFindings'])->toBe(1)->and($c['openComments'])->toBe(0);
});

test('another term can be chosen and shows its own numbers', function () {
    $old = Term::factory()->create(['school_year' => '2025-2026', 'semester' => 1, 'label' => 'AY 2025–2026 • Term 1', 'is_current' => false]);
    $oldTeam = Team::create(['term_id' => $old->id, 'alias' => 'Old Guard', 'join_code' => 'OLDCODE2', 'created_by' => $this->team->created_by]);

    $this->actingAs($this->coordinator)->get('/reports')->assertSee('AY 2025–2026 • Term 1');
    $report = $this->actingAs($this->coordinator)->get('/reports?term='.$old->id)->assertOk()->viewData('report');

    expect($report['summary']['teams'])->toBe(1);
});

// ---- downloads ----------------------------------------------------------------------------------------

test('the grades download lists every issued grade per student', function () {
    reportVerdict($this, $this->team, 55, 16, 12);
    $csv = $this->actingAs($this->coordinator)->get(route('reports.export', ['type' => 'grades']))->assertOk();

    expect($csv->headers->get('Content-Type'))->toContain('text/csv')->and($csv->headers->get('Content-Disposition'))->toContain('examinus-grades-');
    $lines = array_values(array_filter(explode("\n", str_replace("\r\n", "\n", $csv->streamedContent()))));
    expect($lines)->toHaveCount(4)->and($lines[0])->toContain('Student')->toContain('Verdict')->and($lines[1])->toContain($this->team->alias)->toContain('Final defense')->toContain('83.00')->toContain('Accepted')->toContain('output 55; oral 16; skills 12');
});

test('the projects and workload downloads have their columns and rows', function () {
    $this->project->update(['title' => 'Crop Doctor', 'category' => 'web', 'status' => ProjectStatus::Proposed]);

    $projects = $this->actingAs($this->coordinator)->get(route('reports.export', ['type' => 'projects']))->streamedContent();
    expect($projects)->toContain('Team,"Project code"')->toContain('Crop Doctor')->toContain('Dr. Ada Adviser')->toContain('Proposed');

    $workload = $this->actingAs($this->coordinator)->get(route('reports.export', ['type' => 'workload']))->streamedContent();
    expect($workload)->toContain('Faculty,"Teams advised"')->toContain('"Dr. Ada Adviser",1,0,0');
});

test('a cell that would run as a spreadsheet formula is neutralised', function () {
    $this->project->update(['title' => '=HYPERLINK("http://evil.example","click")']);
    $this->team->update(['alias' => '+cmd']);

    $csv = $this->actingAs($this->coordinator)->get(route('reports.export', ['type' => 'projects']))->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")->toContain("'+cmd")->not->toContain(',=HYPERLINK')->not->toContain("\n+cmd");
});

test('an unknown download is not found and the file starts with a byte order mark for Excel', function () {
    $this->actingAs($this->coordinator)->get(route('reports.export', ['type' => 'secrets']))->assertNotFound();
    expect($this->actingAs($this->coordinator)->get(route('reports.export', ['type' => 'projects']))->streamedContent())->toStartWith("\xEF\xBB\xBF");
});
