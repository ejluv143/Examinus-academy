<?php

use App\Models\Defense;
use App\Models\EvaluationScore;
use App\Models\Event;
use App\Models\Finding;
use App\Models\Grade;
use App\Models\ProjectStaff;
use App\Models\RubricCriterion;
use App\Models\User;
use App\Services\CriteriaService;
use App\Services\GradingService;
use App\Services\PanelService;
use App\Services\ProjectService;
use App\Support\IsoQualityCriteria;

beforeEach(function () {
    config(['grading.final_uses_criteria' => true]);
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->final = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(5), 'venue' => 'Hall A']);
    $this->criteria = app(CriteriaService::class);
    $this->grading = app(GradingService::class);

    $svc = app(PanelService::class);
    $this->panel = [User::factory()->faculty()->create(['name' => 'Chair C']), User::factory()->faculty()->create(['name' => 'Member A']), User::factory()->faculty()->create(['name' => 'Member B'])];
    $svc->assign($this->final, $this->panel[0], 'chair', $this->coordinator);
    $svc->assign($this->final, $this->panel[1], 'member', $this->coordinator);
    $svc->assign($this->final, $this->panel[2], 'member', $this->coordinator);
});

/** Rate every criterion of the final defense output with the same rating, for each given panelist. */
function rateOutput($test, int $rating, ?array $panelists = null): void
{
    foreach ($panelists ?? $test->panel as $user) {
        $scores = ['output' => RubricCriterion::where('kind', 'final')->where('part', 'output')->pluck('id')->mapWithKeys(fn ($id) => [(string) $id => $rating])->all()];
        $test->grading->save($test->final->fresh(), $user, $scores);
    }
}

function skillsAndOral($test): void
{
    $ids = $test->team->activeMembers()->pluck('id');
    foreach ($test->panel as $user) {
        $test->grading->save($test->final->fresh(), $user, ['oral' => $ids->mapWithKeys(fn ($id) => [$id => 10])->all(), 'skills' => $ids->mapWithKeys(fn ($id) => [$id => 10])->all()]);
    }
}

// ---- the criteria page --------------------------------------------------------------------------------

test('only the coordinator and admin can manage the criteria', function () {
    $this->get('/evaluation-criteria')->assertRedirect('/login');
    foreach ([$this->adviser, $this->team->activeMembers()->first()->user] as $user) {
        $this->actingAs($user)->get('/evaluation-criteria')->assertForbidden();
        $this->actingAs($user)->post(route('criteria.defaults'), ['kind' => 'final', 'part' => 'output'])->assertForbidden();
    }
    $this->actingAs($this->coordinator)->get('/evaluation-criteria')->assertOk()->assertSee('Evaluation')->assertSee('Capstone project output')->assertSee('Start from the ISO/IEC 25010 characteristics');
    $this->actingAs(User::factory()->admin()->create())->get('/evaluation-criteria')->assertOk();
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Evaluation Criteria');
    $this->actingAs($this->adviser)->get('/dashboard')->assertDontSee('Evaluation Criteria');
});

test('the ISO/IEC 25010 characteristics load with the guides weights, checklist and evidence', function () {
    $this->actingAs($this->coordinator)->post(route('criteria.defaults'), ['kind' => 'final', 'part' => 'output'])->assertSessionHas('status');

    $criteria = $this->criteria->for('final', 'output');
    expect($criteria)->toHaveCount(9)->and($criteria->sum('weight'))->toBe(100.0)->and($this->criteria->isUsable('final', 'output'))->toBeTrue()
        ->and($criteria->pluck('weight', 'label')->all())->toBe(['Functional suitability' => 20.0, 'Performance efficiency' => 10.0, 'Compatibility' => 5.0, 'Interaction capability' => 10.0, 'Reliability' => 10.0, 'Security' => 15.0, 'Maintainability' => 10.0, 'Flexibility' => 10.0, 'Safety' => 10.0]);
    $security = $criteria->firstWhere('label', 'Security');
    expect($security->checklist)->toHaveCount(7)->and($security->evidence)->toContain('Permission tests');
    $this->actingAs($this->coordinator)->get('/evaluation-criteria')->assertSee('In use · 100%')->assertSee('Functional suitability');

    $this->actingAs($this->coordinator)->post(route('criteria.defaults'), ['kind' => 'final', 'part' => 'output'])->assertSessionHasErrors('criteria');
    expect(RubricCriterion::count())->toBe(9);
});

test('the guides rating scale has five levels', function () {
    expect(array_keys(IsoQualityCriteria::SCALE))->toBe([5, 4, 3, 2, 1])->and(IsoQualityCriteria::SCALE[5][0])->toBe('Excellent')->and(IsoQualityCriteria::SCALE[1][0])->toBe('Poor');
});

test('the coordinator adds, edits, orders and removes criteria', function () {
    $post = fn ($data) => $this->actingAs($this->coordinator)->post(route('criteria.store'), ['kind' => 'final', 'part' => 'oral'] + $data);

    $post(['label' => 'Explains the design', 'weight' => 40, 'checklist' => "Names the main modules\nExplains one trade-off", 'description' => 'Oral', 'evidence' => 'Live Q&A'])->assertSessionHas('status');
    $post(['label' => 'Answers questions', 'weight' => 60])->assertSessionHas('status');
    [$a, $b] = $this->criteria->for('final', 'oral')->all();
    expect($a->checklist)->toBe(['Names the main modules', 'Explains one trade-off'])->and($this->criteria->isUsable('final', 'oral'))->toBeTrue();

    $this->actingAs($this->coordinator)->put(route('criteria.update', $a), ['label' => 'Explains the design well', 'weight' => 30, 'checklist' => '', 'description' => '', 'evidence' => ''])->assertSessionHas('status');
    expect($a->fresh()->label)->toBe('Explains the design well')->and($a->fresh()->checklist)->toBe([])->and($this->criteria->isUsable('final', 'oral'))->toBeFalse()->and($this->criteria->remaining('final', 'oral'))->toBe(10.0);

    $this->actingAs($this->coordinator)->post(route('criteria.move', $b), ['direction' => 'up']);
    expect($this->criteria->for('final', 'oral')->first()->id)->toBe($b->id);

    $this->actingAs($this->coordinator)->delete(route('criteria.destroy', $b))->assertSessionHas('status');
    expect(RubricCriterion::where('part', 'oral')->count())->toBe(1);
    expect(Event::whereIn('type', ['criteria.added', 'criteria.updated', 'criteria.removed'])->count())->toBe(4);
});

test('weights are percentages that cannot go over 100 in a part', function () {
    $post = fn ($data) => $this->actingAs($this->coordinator)->post(route('criteria.store'), ['kind' => 'final', 'part' => 'skills', 'label' => 'X'] + $data);

    $post(['weight' => 0])->assertSessionHasErrors('weight');
    $post(['weight' => 101])->assertSessionHasErrors('weight');
    $post(['weight' => 70])->assertSessionHasNoErrors();
    $post(['weight' => 40])->assertSessionHasErrors('criteria');
    $this->actingAs($this->coordinator)->post(route('criteria.store'), ['kind' => 'final', 'part' => 'skills', 'label' => '', 'weight' => 10])->assertSessionHasErrors('label');
    $this->actingAs($this->coordinator)->post(route('criteria.store'), ['kind' => 'final', 'part' => 'nonsense', 'label' => 'X', 'weight' => 10])->assertSessionHasErrors('criteria');

    expect($this->criteria->total('final', 'skills'))->toBe(70.0);
});

// ---- scoring with criteria ----------------------------------------------------------------------------

test('a part whose weights do not add up to 100 stays a single score', function () {
    $this->criteria->add('final', 'output', 'Half done', 50, null, null, null, $this->coordinator);

    expect($this->grading->rubric($this->final))->toBe([]);
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertSee('Group Debugging')->assertDontSee('Half done');
});

test('panelists rate each criterion from 1 to 5 and the guides formula gives the points', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertSee('EVALUATION FOR CAPSTONE FINAL DEFENSE')->assertSee('group grade (60%)')->assertSee('Functional suitability')->assertSee('All stated objectives and approved requirements are implemented.')->assertSee('Suggested evidence:');

    rateOutput($this, 5);
    $ids = RubricCriterion::pluck('id', 'label');
    foreach ($this->panel as $p) {
        $summary = $this->grading->summary($this->final->fresh());
    }

    expect($this->grading->summary($this->final->fresh())['students'][0]['values']['output'])->toBe(60.0);

    // Replace chair and member ratings: weights 20/10/5/10/10/15/10/10/10, ratings 4,3,5,4,3,5,4,3,5
    // Contribution (rating/5 x weight) = 16 + 6 + 5 + 8 + 6 + 15 + 8 + 6 + 10 = 80 -> 80% of 60 = 48
    $ratings = [4, 3, 5, 4, 3, 5, 4, 3, 5];
    $scores = ['output' => RubricCriterion::orderBy('position')->pluck('id')->mapWithKeys(fn ($id, $i) => [(string) $id => $ratings[$i]])->all()];
    foreach ($this->panel as $p) {
        $this->grading->save($this->final->fresh(), $p, $scores);
    }

    expect($this->grading->summary($this->final->fresh())['students'][0]['values']['output'])->toBe(48.0);
});

test('the panel average is taken over the three panelists points', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 5, [$this->panel[0]]);   // 60 points
    rateOutput($this, 3, [$this->panel[1]]);   // 60% -> 36 points
    rateOutput($this, 4, [$this->panel[2]]);   // 80% -> 48 points

    expect($this->grading->summary($this->final->fresh())['students'][0]['values']['output'])->toBe(48.0);
});

test('a panelist who skipped a criterion has no value yet', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    $ids = RubricCriterion::pluck('id');
    $this->grading->save($this->final, $this->panel[0], ['output' => $ids->take(8)->mapWithKeys(fn ($id) => [(string) $id => 5])->all()]);

    $summary = $this->grading->summary($this->final->fresh());

    expect($summary['students'][0]['values']['output'])->toBeNull()->and(implode(' ', $summary['missing']))->toContain('Capstone project output (system / application): 0 of 3 panelists finished');
});

test('ratings are whole numbers from 1 to 5 for known criteria only', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    $id = (string) RubricCriterion::first()->id;
    $save = fn ($v) => $this->actingAs($this->panel[0])->post(route('evaluations.save', $this->final), ['scores' => ['output' => [$id => $v]]]);

    foreach ([0, 6, 3.5, 'abc', -1] as $bad) {
        $save($bad)->assertSessionHasErrors('evaluation');
    }
    $this->actingAs($this->panel[0])->post(route('evaluations.save', $this->final), ['scores' => ['output' => ['99999' => 3]]])->assertSessionHasErrors('evaluation');
    expect(EvaluationScore::count())->toBe(0);

    $save(4)->assertSessionHasNoErrors();
    expect(EvaluationScore::sole()->score)->toBe(4.0);
});

test('a defense keeps the criteria it was scored with when the coordinator changes them later', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 5, [$this->panel[0]]);
    expect($this->final->fresh()->rubric['output'])->toHaveCount(9);

    // later: the coordinator changes the weights and drops a criterion
    $security = RubricCriterion::where('label', 'Security')->first();
    $this->criteria->update($security, 'Security', 5, null, null, null, $this->coordinator);
    $this->criteria->remove(RubricCriterion::where('label', 'Safety')->first(), $this->coordinator);
    expect($this->criteria->isUsable('final', 'output'))->toBeFalse();

    expect($this->grading->rubric($this->final->fresh())['output'])->toHaveCount(9)->and(collect($this->grading->rubric($this->final->fresh())['output'])->firstWhere('label', 'Security')['weight'])->toEqual(15);
    rateOutput($this, 5, [$this->panel[1], $this->panel[2]]);   // still works against the snapshot
    expect($this->grading->summary($this->final->fresh())['students'][0]['values']['output'])->toBe(60.0);
});

test('a defense scored before criteria existed stays on single scores', function () {
    $this->grading->save($this->final, $this->panel[0], ['output' => 50]);
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);

    expect($this->final->fresh()->rubric)->toBe([])->and($this->grading->rubric($this->final->fresh()))->toBe([]);
    $this->grading->save($this->final->fresh(), $this->panel[1], ['output' => 55]);
    expect(EvaluationScore::where('part', 'output')->pluck('score')->all())->toBe([50.0, 55.0]);
});

test('criteria apply to per-student parts too', function () {
    legacyProposalParts();
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(2), 'venue' => 'Hall B']);
    $this->criteria->add('proposal', 'adviser', 'Initiative', 50, null, null, null, $this->coordinator);
    $this->criteria->add('proposal', 'adviser', 'Quality of work', 50, null, null, null, $this->coordinator);
    [$c1, $c2] = RubricCriterion::where('part', 'adviser')->pluck('id');
    $students = $this->team->activeMembers()->pluck('id');

    $this->grading->save($proposal, $this->adviser, ['adviser' => [(string) $c1 => [$students[0] => 5, $students[1] => 4, $students[2] => 3], (string) $c2 => [$students[0] => 5, $students[1] => 4, $students[2] => 1]]]);

    $by = collect($this->grading->summary($proposal->fresh())['students'])->pluck('values.adviser')->all();
    // (5/5*50 + 5/5*50) = 100% of 30 = 30 ; (4/5*100) = 80% = 24 ; (3/5*50 + 1/5*50) = 40% = 12
    expect($by)->toBe([30.0, 24.0, 12.0]);
});

test('with criteria the whole verdict still works end to end', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 4);        // 48 points
    skillsAndOral($this);        // 10 + 10 = 20
    $summary = $this->grading->summary($this->final->fresh());

    expect($summary['students'][0]['total'])->toBe(68.0)->and($summary['students'][0]['verdict'])->toBe('Re-defense')->and($summary['ready'])->toBeTrue();
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertOk()->assertSee('group grade (60%)')->assertSee('Issue verdict')->assertSee('The output should be consistent with the objectives')->assertDontSee('Suggested evidence:')->assertDontSee('5 · Excellent');
    $this->actingAs($this->panel[1])->get(route('evaluations.show', $this->final))->assertOk()->assertDontSee('Issue verdict');
    $this->actingAs($this->panel[0])->post(route('evaluations.issue', $this->final))->assertSessionHasNoErrors();
    expect(Grade::count())->toBe(3)->and(Grade::first()->components['output'])->toBe(48);
});

// ---- findings -----------------------------------------------------------------------------------------

test('evaluators record findings and strangers cannot', function () {
    $stranger = User::factory()->faculty()->create();
    $data = ['characteristic' => 'Security', 'finding' => 'Role check missing on the grades page.', 'severity' => 'major', 'corrective_action' => 'Add a policy check and a test.'];

    $this->actingAs($this->panel[1])->post(route('evaluations.findings.add', $this->final), $data)->assertSessionHas('status');
    $this->actingAs($this->adviser)->post(route('evaluations.findings.add', $this->final), $data)->assertForbidden();   // an adviser reads the panel's results
    $this->actingAs($stranger)->post(route('evaluations.findings.add', $this->final), $data)->assertForbidden();
    $this->actingAs($this->team->activeMembers()->first()->user)->post(route('evaluations.findings.add', $this->final), $data)->assertForbidden();

    expect(Finding::count())->toBe(1);
    $this->actingAs($this->coordinator)->get(route('evaluations.show', $this->final))->assertSee('Role check missing on the grades page.')->assertSee('Add a policy check and a test.')->assertSee('Major');
    expect(Event::where('type', 'finding.added')->count())->toBe(1);
});

test('findings are validated', function () {
    $this->actingAs($this->panel[0])->post(route('evaluations.findings.add', $this->final), ['finding' => '', 'severity' => 'major', 'corrective_action' => 'x'])->assertSessionHasErrors('finding');
    $this->actingAs($this->panel[0])->post(route('evaluations.findings.add', $this->final), ['finding' => 'x', 'severity' => 'huge', 'corrective_action' => 'x'])->assertSessionHasErrors('severity');
    $this->actingAs($this->panel[0])->post(route('evaluations.findings.add', $this->final), ['finding' => 'x', 'severity' => 'minor', 'corrective_action' => ''])->assertSessionHasErrors('corrective_action');
    expect(Finding::count())->toBe(0);
});

test('the person who raised an open finding can edit it, and the change is logged', function () {
    $data = ['characteristic' => 'Security', 'finding' => 'Role check missing.', 'severity' => 'minor', 'corrective_action' => 'Add a check.'];
    $this->actingAs($this->panel[1])->post(route('evaluations.findings.add', $this->final), $data);
    $finding = Finding::sole();

    $this->actingAs($this->panel[1])->put(route('evaluations.findings.update', $finding), ['characteristic' => '', 'finding' => 'Role check missing on grades.', 'severity' => 'major', 'corrective_action' => 'Add a policy and a test.'])
        ->assertSessionHas('status')->assertSessionHasNoErrors();

    expect($finding->fresh())->finding->toBe('Role check missing on grades.')->severity->toBe('major')->corrective_action->toBe('Add a policy and a test.')->characteristic->toBeNull()->status->toBe('open');
    $event = Event::where('type', 'finding.updated')->sole();
    expect($event->before['severity'])->toBe('minor')->and($event->after['severity'])->toBe('major');
});

test('findings cannot be edited by someone else, by a stranger, or once verified', function () {
    $data = ['finding' => 'Role check missing.', 'severity' => 'minor', 'corrective_action' => 'Add a check.'];
    $this->actingAs($this->panel[1])->post(route('evaluations.findings.add', $this->final), $data);
    $finding = Finding::sole();
    $edit = ['finding' => 'Changed.', 'severity' => 'major', 'corrective_action' => 'Changed.'];

    $this->actingAs($this->panel[0])->put(route('evaluations.findings.update', $finding), $edit)->assertSessionHasErrors('finding_edit');
    $this->actingAs(User::factory()->faculty()->create())->put(route('evaluations.findings.update', $finding), $edit)->assertForbidden();
    $this->actingAs($this->panel[1])->put(route('evaluations.findings.update', $finding), ['finding' => '', 'severity' => 'major', 'corrective_action' => 'x'])->assertSessionHasErrors('finding');

    $this->actingAs($this->panel[1])->post(route('evaluations.findings.verify', $finding));
    $this->actingAs($this->panel[1])->put(route('evaluations.findings.update', $finding), $edit)->assertSessionHasErrors('finding_edit');
    expect($finding->fresh()->finding)->toBe('Role check missing.')->and(Event::where('type', 'finding.updated')->count())->toBe(0);
});

test('an open critical finding blocks the verdict until it is verified', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 5);
    skillsAndOral($this);
    $this->actingAs($this->panel[1])->post(route('evaluations.findings.add', $this->final), ['characteristic' => 'Security', 'finding' => 'Any user can open another role\'s data by changing the URL.', 'severity' => 'critical', 'corrective_action' => 'Add authorization checks.']);

    $summary = $this->grading->summary($this->final->fresh());
    expect($summary['ready'])->toBeFalse()->and(implode(' ', $summary['missing']))->toContain('Critical finding still open');
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertSee('Critical finding still open')->assertSee('Issue verdict')->assertSee('aria-disabled="true"', false);
    $this->actingAs($this->panel[0])->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
    expect(Grade::count())->toBe(0);

    $this->actingAs($this->panel[1])->post(route('evaluations.findings.verify', Finding::sole()))->assertSessionHas('status');
    expect(Finding::sole()->status)->toBe('verified')->and(Finding::sole()->verified_by)->toBe($this->panel[1]->id);
    $this->actingAs($this->panel[0])->post(route('evaluations.issue', $this->final))->assertSessionHasNoErrors();
    expect(Grade::count())->toBe(3);
});

test('major and minor findings do not block the verdict', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 5);
    skillsAndOral($this);
    foreach (['major', 'minor'] as $sev) {
        $this->actingAs($this->panel[1])->post(route('evaluations.findings.add', $this->final), ['finding' => "A $sev issue", 'severity' => $sev, 'corrective_action' => 'Fix it.']);
    }

    expect($this->grading->summary($this->final->fresh())['ready'])->toBeTrue();
});

test('findings can be verified only by people on the evaluation', function () {
    $this->actingAs($this->panel[0])->post(route('evaluations.findings.add', $this->final), ['finding' => 'x', 'severity' => 'minor', 'corrective_action' => 'y']);

    $this->actingAs(User::factory()->faculty()->create())->post(route('evaluations.findings.verify', Finding::sole()))->assertForbidden();
    expect(Finding::sole()->isOpen())->toBeTrue();
});

test('the defense questions from the guide are shown to panelists', function () {
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertSee('Questions to ask at the defense')->assertSee('Who will maintain the system after the proponents graduate?');
    $this->actingAs($this->adviser)->get(route('evaluations.show', $this->final))->assertDontSee('Questions to ask at the defense');
});

// ---- paper form by default ---------------------------------------------------------------------------

test('a final defense uses the official paper form by default, even when criteria exist', function () {
    config(['grading.final_uses_criteria' => false]);
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);

    expect($this->grading->rubric($this->final->fresh()))->toBe([]);
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertOk()
        ->assertSee('EVALUATION FOR CAPSTONE FINAL DEFENSE')->assertDontSee('Your scores')->assertDontSee('Functional suitability');
});

test('turning criteria on makes a final defense use them, and a defense keeps what it started with', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertOk()->assertSee('EVALUATION FOR CAPSTONE FINAL DEFENSE')->assertSee('Functional suitability')->assertSee('5 · Excellent')->assertDontSee('Your scores');

    rateOutput($this, 5);
    config(['grading.final_uses_criteria' => false]);

    expect($this->grading->rubric($this->final->fresh()))->toHaveKey('output');
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertOk()->assertSee('Functional suitability');
});

test('the downloadable form shows the scores the page shows', function () {
    config(['grading.final_uses_criteria' => false]);
    $member = $this->team->activeMembers()->first();

    $this->actingAs($this->panel[0])->post(route('evaluations.save', $this->final), ['scores' => [
        'output' => ['objectives' => 20, 'modules' => 21, 'debugging' => 7],
        'oral' => ['comprehension' => [$member->id => 8], 'contribution' => [$member->id => 4], 'delivery' => [$member->id => 3]],
        'skills' => ['demonstrated' => [$member->id => 17]],
    ]])->assertSessionHasNoErrors();

    $page = $this->actingAs($this->panel[0])->get(route('evaluations.form', $this->final))->assertOk();
    $page->assertSee('>48<', false)->assertSee('>15<', false)->assertSee('>17<', false)->assertSee('>20<', false);
});

test('a student on the team can download the blank evaluation form, with no panel scores, and nobody else can', function () {
    config(['grading.final_uses_criteria' => false]);
    $member = $this->team->activeMembers()->first();
    $this->actingAs($this->panel[0])->post(route('evaluations.save', $this->final), ['scores' => [
        'output' => ['objectives' => 21, 'modules' => 22, 'debugging' => 8],
        'oral' => ['comprehension' => [$member->id => 9], 'contribution' => [$member->id => 4], 'delivery' => [$member->id => 3]],
        'skills' => ['demonstrated' => [$member->id => 17]],
    ]])->assertSessionHasNoErrors();

    $page = $this->actingAs($member->user)->get(route('student.defense.form', $this->final))->assertOk();
    $page->assertSee('EVALUATION FOR CAPSTONE FINAL DEFENSE')->assertSee($member->user->name)->assertDontSee('>51<', false)->assertDontSee('>17<', false);

    $this->actingAs($member->user)->get(route('student.dashboard'))->assertOk()->assertSee(route('student.defense.form', $this->final), false)->assertSee('Evaluation form (PDF)');
    $this->actingAs(User::factory()->student()->create())->get(route('student.defense.form', $this->final))->assertForbidden();
    $this->actingAs($this->panel[0])->get(route('student.defense.form', $this->final))->assertForbidden();
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDay(), 'venue' => 'Hall B']);
    $this->actingAs($member->user)->get(route('student.defense.form', $proposal))->assertOk()->assertSee('EVALUATION FOR CAPSTONE PROPOSAL DEFENSE');
});

test('once every score is in, the official output table can still be filled in and its points replace that panelist\'s ratings', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 5);
    skillsAndOral($this);
    expect($this->grading->summary($this->final->fresh())['ready'])->toBeTrue()
        ->and($this->grading->summary($this->final->fresh())['students'][0]['values']['output'])->toBe(60.0);

    $page = $this->actingAs($this->panel[0])->get(route('evaluations.show', $this->final))->assertOk();
    $page->assertSee('The output should be consistent with the objectives')->assertSee('name="scores[output][objectives]"', false)->assertDontSee('5 · Excellent');

    $this->actingAs($this->panel[0])->post(route('evaluations.save', $this->final), ['scores' => ['output' => ['objectives' => 20, 'modules' => 20, 'debugging' => 8]]])
        ->assertSessionHasNoErrors();

    // 48 from the chair's own items, 60 from each of the two other panelists' ratings.
    expect($this->grading->summary($this->final->fresh())['students'][0]['values']['output'])->toBe(56.0)
        ->and(EvaluationScore::where('scorer_id', $this->panel[0]->id)->where('part', 'output')->where('criterion', 'objectives')->value('score'))->toBe(20.0)
        ->and(EvaluationScore::where('scorer_id', $this->panel[0]->id)->where('part', 'output')->whereIn('criterion', RubricCriterion::pluck('id')->map(fn ($id) => (string) $id))->count())->toBe(9);

    $this->actingAs($this->panel[0])->post(route('evaluations.save', $this->final), ['scores' => ['output' => ['objectives' => 26]]])->assertSessionHasErrors('evaluation');
});

test('a coordinator reading a panelist\'s form sees the official output table, never the criteria rows, even while scoring is open', function () {
    $this->criteria->loadDefaults('final', 'output', $this->coordinator);
    rateOutput($this, 4, [$this->panel[0]]);
    expect($this->grading->summary($this->final->fresh())['ready'])->toBeFalse();

    $page = $this->actingAs($this->coordinator)->get(route('evaluations.show', ['defense' => $this->final, 'panelist' => $this->panel[0]->id]))->assertOk();
    $page->assertSee('The output should be consistent with the objectives')->assertSee('Group Debugging')
        ->assertDontSee('Functional suitability')->assertDontSee('Checklist and evidence')->assertDontSee('Very Good')->assertDontSee('name="scores[', false);
    expect($this->grading->summaryFor($this->final->fresh(), $this->panel[0])['students'][0]['values']['output'])->toBe(48.0);
});

test('an adviser reads the panel results, read-only, with each panelist to pick', function () {
    $this->actingAs($this->adviser)->get(route('evaluations.show', $this->final))->assertOk()->assertSee('Panel total')->assertSee('Read-only')->assertDontSee('Issue verdict');
    $this->actingAs($this->adviser)->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
});

// ---- names and weights of a whole part ----------------------------------------------------------------

test('the coordinator renames criteria and moves weight between them in one save', function () {
    legacyProposalParts();
    $this->criteria->loadDefaults('proposal', 'peer', $this->coordinator);
    $criteria = $this->criteria->for('proposal', 'peer');
    $changes = $criteria->mapWithKeys(fn ($c) => [$c->id => ['label' => $c->label, 'weight' => $c->weight]])->all();

    // One criterion at a time it cannot be done: the part is at 100%, so no weight can go up.
    $this->actingAs($this->coordinator)->put(route('criteria.update', $criteria[0]), ['label' => $criteria[0]->label, 'weight' => 35])->assertSessionHasErrors('criteria');
    $this->actingAs($this->coordinator)->get('/evaluation-criteria')->assertSee('Edit names and weights');

    $changes[$criteria[0]->id] = ['label' => 'Share of the work', 'weight' => 35];
    $changes[$criteria[1]->id]['weight'] = 15;
    $this->actingAs($this->coordinator)->put(route('criteria.part', ['proposal', 'peer']), ['criteria' => $changes])->assertSessionHas('status');

    expect($this->criteria->for('proposal', 'peer')->pluck('weight', 'label')->all())->toBe(['Share of the work' => 35.0, 'Quality of work' => 15.0, 'Reliability' => 20.0, 'Communication' => 15.0, 'Teamwork' => 15.0])
        ->and($this->criteria->isUsable('proposal', 'peer'))->toBeTrue()
        ->and(Event::where('type', 'criteria.updated')->count())->toBe(2);
});

test('names and weights of a part are saved together or not at all', function () {
    legacyProposalParts();
    $this->criteria->loadDefaults('proposal', 'peer', $this->coordinator);
    $criteria = $this->criteria->for('proposal', 'peer');
    $changes = $criteria->mapWithKeys(fn ($c) => [$c->id => ['label' => $c->label, 'weight' => $c->weight]])->all();
    $renamed = fn (array $all) => array_map(fn ($c) => ['label' => 'Renamed', 'weight' => $c['weight']], $all);

    $over = $renamed($changes);
    $over[$criteria[0]->id]['weight'] = 30;
    $incomplete = array_slice($renamed($changes), 1, null, true);
    $unnamed = $renamed($changes);
    $unnamed[$criteria[4]->id]['label'] = ' ';

    foreach ([$over, $incomplete, $unnamed] as $bad) {
        $this->actingAs($this->coordinator)->put(route('criteria.part', ['proposal', 'peer']), ['criteria' => $bad])->assertSessionHasErrors();
    }
    $this->actingAs($this->adviser)->put(route('criteria.part', ['proposal', 'peer']), ['criteria' => $renamed($changes)])->assertForbidden();

    expect($this->criteria->for('proposal', 'peer')->pluck('label')->all())->toBe(['Contribution', 'Quality of work', 'Reliability', 'Communication', 'Teamwork']);
});
