<?php

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\EvaluationScore;
use App\Models\Event;
use App\Models\Finding;
use App\Models\Grade;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\GradingService;
use App\Services\PanelService;
use App\Services\ProjectService;

function panelFor(Defense $defense, $coordinator): array
{
    $service = app(PanelService::class);
    $users = ['chair' => User::factory()->faculty()->create(['name' => 'Chair C']), 'm1' => User::factory()->faculty()->create(['name' => 'Member A']), 'm2' => User::factory()->faculty()->create(['name' => 'Member B'])];
    $service->assign($defense, $users['chair'], 'chair', $coordinator);
    $service->assign($defense, $users['m1'], 'member', $coordinator);
    $service->assign($defense, $users['m2'], 'member', $coordinator);

    return $users;
}

/** Every panelist scores every panel part of a final defense for all students. */
function scoreFinal(Defense $defense, array $panel, array $output, array $oral, array $skills): void
{
    $students = $defense->team->activeMembers()->pluck('id')->values();
    foreach (array_values($panel) as $i => $user) {
        $scores = ['output' => $output[$i]];
        foreach ($students as $j => $id) {
            $scores['oral'][$id] = $oral[$i][$j];
            $scores['skills'][$id] = $skills[$i][$j];
        }
        app(GradingService::class)->save($defense, $user, $scores);
    }
}

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->final = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(5), 'venue' => 'Hall A']);
    $this->service = app(GradingService::class);
});

// ---- access -------------------------------------------------------------------------------------------

test('guests are sent to login and students are refused', function () {
    $this->get('/evaluations')->assertRedirect('/login');
    $this->actingAs($this->team->activeMembers()->first()->user)->get('/evaluations')->assertForbidden();
    $this->actingAs($this->team->activeMembers()->first()->user)->get(route('evaluations.show', $this->final))->assertForbidden();
});

test('the coordinator reads every evaluation, a panelist and the adviser only theirs', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $other = Defense::create(['team_id' => teamWith($this->term, 3)->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(6), 'venue' => 'Hall B']);
    $stranger = User::factory()->faculty()->create();

    $this->actingAs($this->coordinator)->get('/evaluations')->assertOk()->assertSee('Team '.$this->team->alias)->assertSee('Team '.$other->team->alias)->assertDontSee('Sample data');
    $this->actingAs($panel['m1'])->get('/evaluations')->assertSee('Team '.$this->team->alias)->assertDontSee('Team '.$other->team->alias);
    $this->actingAs($this->adviser)->get(route('evaluations.show', $this->final))->assertOk();
    $this->actingAs($stranger)->get(route('evaluations.show', $this->final))->assertForbidden();
    $this->actingAs($stranger)->post(route('evaluations.save', $this->final), ['scores' => ['output' => 50]])->assertForbidden();
});

test('the menu has Evaluations for the coordinator and for advisers', function () {
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Evaluations');
    $this->actingAs($this->adviser)->get('/dashboard')->assertSee('Evaluations');
});

// ---- scoring ------------------------------------------------------------------------------------------

test('a panelist saves scores and can change them until the verdict', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $ids = $this->team->activeMembers()->pluck('id');
    $scores = ['output' => 50, 'oral' => [$ids[0] => 15, $ids[1] => 16, $ids[2] => 17], 'skills' => [$ids[0] => 12, $ids[1] => 13, $ids[2] => 14]];

    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => $scores])->assertRedirect()->assertSessionHas('status');
    expect(EvaluationScore::where('scorer_id', $panel['m1']->id)->count())->toBe(7);

    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['output' => 55]]);
    expect(EvaluationScore::where('scorer_id', $panel['m1']->id)->where('part', 'output')->sole()->score)->toBe(55.0)->and(EvaluationScore::count())->toBe(7);
    expect(Event::where('type', 'evaluation.scored')->count())->toBe(2);
    $this->actingAs($panel['m1'])->get(route('evaluations.show', $this->final))->assertSee('TOTAL SCORE', false)->assertSee('Save my scores');
});

test('scores must be within the maximum of their part', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $id = $this->team->activeMembers()->first()->id;

    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['output' => 61]])->assertSessionHasErrors('evaluation');
    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['oral' => [$id => 21]]])->assertSessionHasErrors('evaluation');
    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['oral' => [$id => -1]]])->assertSessionHasErrors('evaluation');
    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['oral' => [$id => 'abc']]])->assertSessionHasErrors('evaluation');

    expect(EvaluationScore::count())->toBe(0);
});

test('a student from another team cannot be scored', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $stranger = teamWith($this->term, 1)->activeMembers()->first();

    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['oral' => [$stranger->id => 10]]])->assertSessionHasErrors('evaluation');
    expect(EvaluationScore::count())->toBe(0);
});

test('people can only fill in their own parts', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $id = $this->team->activeMembers()->first()->id;

    // the adviser and the coordinator have no part in a final defense, and a panelist cannot score the adviser part
    $this->actingAs($this->coordinator)->post(route('evaluations.save', $this->final), ['scores' => ['output' => 50]])->assertSessionHasErrors('evaluation');
    $this->actingAs($this->adviser)->post(route('evaluations.save', $this->final), ['scores' => ['output' => 50]])->assertSessionHasErrors('evaluation');
    expect(fn () => $this->service->save($this->final, $panel['m1'], ['adviser' => [$id => 20]]))->toThrow(RuleViolation::class, 'cannot score');
    expect(EvaluationScore::count())->toBe(0);
});

// ---- totals and verdicts ------------------------------------------------------------------------------

test('panel scores are averaged across the three panelists and added up per student', function () {
    $panel = panelFor($this->final, $this->coordinator);
    // output: 50, 55, 60 -> 55 ; oral: student1 15,16,17 -> 16 ; skills: student1 10,12,14 -> 12  => 83
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 10], [16, 10, 10], [17, 10, 10]], [[10, 10, 10], [12, 10, 10], [14, 10, 10]]);

    $row = $this->service->summary($this->final->fresh())['students'][0];

    expect($row['values'])->toBe(['output' => 55.0, 'oral' => 16.0, 'skills' => 12.0])->and($row['total'])->toBe(83.0)->and($row['verdict'])->toBe('Accepted');
});

test('verdict bands for the final defense follow the guidelines', function () {
    expect($this->service->verdict('final', 100))->toBe('Accepted')->and($this->service->verdict('final', 70))->toBe('Accepted')
        ->and($this->service->verdict('final', 69.99))->toBe('Re-defense')->and($this->service->verdict('final', 65))->toBe('Re-defense')
        ->and($this->service->verdict('final', 64.99))->toBe('Not Accepted')->and($this->service->verdict('final', 0))->toBe('Not Accepted');
});

test('verdict bands for the proposal follow the guidelines', function () {
    expect($this->service->verdict('proposal', 100))->toBe('Approved')->and($this->service->verdict('proposal', 86))->toBe('Approved')
        ->and($this->service->verdict('proposal', 85.99))->toBe('Approved with Revisions')->and($this->service->verdict('proposal', 70))->toBe('Approved with Revisions')
        ->and($this->service->verdict('proposal', 69.99))->toBe('Disapproved');
});

test('rounding is two decimals half up, applied once at the end', function () {
    expect($this->service->round(69.995))->toBe(70.0)->and($this->service->round(84.125))->toBe(84.13)->and($this->service->round(33.333333))->toBe(33.33);
});

test('the weights come from the grading profile and add up to 100', function () {
    foreach (config('grading.kinds') as $kind) {
        expect(collect($kind['parts'])->sum('max'))->toBe(100);
    }
});

test('a total is not worked out until every part is in', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $this->service->save($this->final, $panel['chair'], ['output' => 50]);

    $summary = $this->service->summary($this->final);

    expect($summary['students'][0]['total'])->toBeNull()->and($summary['students'][0]['verdict'])->toBeNull()->and($summary['ready'])->toBeFalse()
        ->and($summary['missing'])->not->toBeEmpty();
});

test('the panel must be complete before there is a verdict', function () {
    expect($this->service->summary($this->final)['missing'][0])->toBe('The panel needs a chair and at least two members.');
});

// ---- issuing ------------------------------------------------------------------------------------------

test('the chair issues the verdict and every student gets a final grade', function () {
    $panel = panelFor($this->final, $this->coordinator);
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 5], [16, 10, 5], [17, 10, 5]], [[10, 10, 5], [12, 10, 5], [14, 10, 5]]);

    $this->actingAs($panel['chair'])->get(route('evaluations.show', $this->final))->assertSee('Ready to issue')->assertSee('Issue verdict')->assertDontSee('aria-disabled="true"', false);
    $this->actingAs($panel['chair'])->post(route('evaluations.issue', $this->final))->assertRedirect()->assertSessionHas('status');

    $grades = Grade::orderBy('id')->get();
    expect($grades)->toHaveCount(3)->and($grades[0]->total)->toBe(83.0)->and($grades[0]->verdict)->toBe('Accepted')
        ->and($grades[0]->issued_by)->toBe($panel['chair']->id)->and($grades[0]->components)->toEqual(['output' => 55, 'oral' => 16, 'skills' => 12]);
    expect($grades[2]->total)->toBe(55.0 + 5 + 5.0)->and($grades[2]->verdict)->toBe('Re-defense');
    expect(Event::where('type', 'evaluation.issued')->count())->toBe(1);
    $this->actingAs($this->coordinator)->get('/evaluations')->assertSee('Verdict issued');
});

test('only the chair can issue and only when everything is in', function () {
    $panel = panelFor($this->final, $this->coordinator);

    $this->actingAs($panel['chair'])->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
    $this->actingAs($panel['chair'])->get(route('evaluations.show', $this->final))->assertSee('Issue verdict')->assertSee('aria-disabled="true"', false);
    $this->actingAs($panel['m1'])->get(route('evaluations.show', $this->final))->assertDontSee('Issue verdict');
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 10], [16, 10, 10], [17, 10, 10]], [[10, 10, 10], [12, 10, 10], [14, 10, 10]]);

    $this->actingAs($panel['m1'])->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
    $this->actingAs($this->coordinator)->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
    $this->actingAs($this->adviser)->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
    expect(Grade::count())->toBe(0);
    $this->actingAs($panel['m1'])->get(route('evaluations.show', $this->final))->assertDontSee('Issue verdict');
});

test('after the verdict nothing can change', function () {
    $panel = panelFor($this->final, $this->coordinator);
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 10], [16, 10, 10], [17, 10, 10]], [[10, 10, 10], [12, 10, 10], [14, 10, 10]]);
    $this->service->issue($this->final, $panel['chair']);

    $this->actingAs($panel['m1'])->post(route('evaluations.save', $this->final), ['scores' => ['output' => 1]])->assertSessionHasErrors('evaluation');
    expect(fn () => $this->service->issue($this->final, $panel['chair']))->toThrow(RuleViolation::class, 'already issued');
    expect(fn () => Grade::first()->update(['total' => 100]))->toThrow(LogicException::class);
    expect(fn () => Grade::first()->delete())->toThrow(LogicException::class);
    $this->actingAs($panel['m1'])->get(route('evaluations.show', $this->final))->assertDontSee('Your scores')->assertSee('These grades are final');
});

test('a proposal needs the adviser and peer parts too', function () {
    legacyProposalParts();
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(2), 'venue' => 'Hall B']);
    $panel = panelFor($proposal, $this->coordinator);
    $ids = $this->team->activeMembers()->pluck('id');

    foreach (array_values($panel) as $i => $user) {
        $this->service->save($proposal, $user, ['manuscript' => [48, 51, 54][$i]]);   // average 51
    }
    $this->actingAs($this->adviser)->get(route('evaluations.show', $proposal))->assertSee("Adviser's evaluation")->assertDontSee('Capstone project output');
    $this->service->save($proposal, $this->adviser, ['adviser' => [$ids[0] => 27, $ids[1] => 24, $ids[2] => 21]]);

    expect($this->service->summary($proposal)['ready'])->toBeFalse();
    $this->actingAs($this->coordinator)->get(route('evaluations.show', $proposal))->assertSee('Peer evaluation for')->assertSee('View only');

    $this->service->save($proposal, $this->adviser, ['peer' => [$ids[0] => 9, $ids[1] => 8, $ids[2] => 7]]);
    $summary = $this->service->summary($proposal);
    expect($summary['ready'])->toBeTrue()->and($summary['students'][0]['total'])->toBe(87.0)->and($summary['students'][0]['verdict'])->toBe('Approved')
        ->and($summary['students'][1]['total'])->toBe(83.0)->and($summary['students'][1]['verdict'])->toBe('Approved with Revisions')
        ->and($summary['students'][2]['total'])->toBe(79.0);

    $this->service->issue($proposal, $panel['chair']);
    expect(Grade::where('kind', 'proposal')->count())->toBe(3);
});

test('a student sees their own result on the dashboard and nobody elses', function () {
    $panel = panelFor($this->final, $this->coordinator);
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 5], [16, 10, 5], [17, 10, 5]], [[10, 10, 5], [12, 10, 5], [14, 10, 5]]);
    $this->service->issue($this->final, $panel['chair']);
    $first = $this->team->activeMembers()->orderBy('id')->first()->user;
    $stranger = teamWith($this->term, 1)->activeMembers()->first()->user;

    $this->actingAs($first)->get(route('student.dashboard'))->assertSee('Your result')->assertSee('83')->assertSee('Accepted');
    $this->actingAs($stranger)->get(route('student.dashboard'))->assertDontSee('Your result');
});

test('students see no result before the verdict is issued', function () {
    $panel = panelFor($this->final, $this->coordinator);
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 5], [16, 10, 5], [17, 10, 5]], [[10, 10, 5], [12, 10, 5], [14, 10, 5]]);

    $this->actingAs($this->team->activeMembers()->first()->user)->get(route('student.dashboard'))->assertDontSee('Your result');
});

// ---- the coordinator only reads -----------------------------------------------------------------------

test('the coordinator and admin only view evaluations: they cannot score, record findings or issue', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $this->actingAs($panel['m1'])->post(route('evaluations.findings.add', $this->final), ['finding' => 'Something to fix', 'severity' => 'major', 'corrective_action' => 'Fix it']);
    $finding = Finding::sole();

    foreach ([$this->coordinator, User::factory()->admin()->create()] as $viewer) {
        $this->actingAs($viewer)->get(route('evaluations.show', $this->final))
            ->assertOk()->assertSee('View only')->assertSee('Something to fix')->assertDontSee('Your scores')->assertDontSee('Save my scores')
            ->assertDontSee('Request a revision')->assertDontSee('Mark as verified')->assertDontSee('Issue verdict');
        $this->actingAs($viewer)->post(route('evaluations.save', $this->final), ['scores' => ['output' => 50]])->assertSessionHasErrors('evaluation');
        $this->actingAs($viewer)->post(route('evaluations.findings.add', $this->final), ['finding' => 'x', 'severity' => 'minor', 'corrective_action' => 'y'])->assertForbidden();
        $this->actingAs($viewer)->post(route('evaluations.findings.verify', $finding))->assertForbidden();
        $this->actingAs($viewer)->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');
    }

    expect(EvaluationScore::count())->toBe(0)->and(Finding::count())->toBe(1)->and($finding->fresh()->isOpen())->toBeTrue();
});

test('the coordinator still sees every score and result', function () {
    $panel = panelFor($this->final, $this->coordinator);
    scoreFinal($this->final, $panel, [50, 55, 60], [[15, 10, 10], [16, 10, 10], [17, 10, 10]], [[10, 10, 10], [12, 10, 10], [14, 10, 10]]);

    $this->actingAs($this->coordinator)->get(route('evaluations.show', $this->final))->assertSee('83')->assertSee('Accepted')->assertSee('Ready to issue');
    $this->actingAs($this->coordinator)->get('/evaluations')->assertSee('Ready to issue')->assertSee('Read only');
});

test('the adviser enters both the adviser and the peer part of a proposal', function () {
    legacyProposalParts();
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(2), 'venue' => 'Hall C']);

    expect($this->service->partsFor($proposal, $this->adviser))->toBe(['adviser', 'peer'])->and($this->service->partsFor($proposal, $this->coordinator))->toBe([]);
});

test('the final defense is scored per criterion with the official form\'s points and they add up to the part', function () {
    $panel = panelFor($this->final, $this->coordinator);
    $ids = $this->team->activeMembers()->pluck('id');

    foreach (array_values($panel) as $user) {
        $scores = ['output' => ['objectives' => 25, 'modules' => 20, 'debugging' => 10]];
        foreach ($ids as $id) {
            $scores['oral']['comprehension'][$id] = 8;
            $scores['oral']['contribution'][$id] = 4;
            $scores['oral']['delivery'][$id] = 4;
            $scores['skills']['demonstrated'][$id] = 18;
        }
        $this->service->save($this->final, $user, $scores);
    }

    $row = $this->service->summary($this->final->fresh())['students'][0];
    expect($row['values']['output'])->toBe(55.0)->and($row['values']['oral'])->toBe(16.0)->and($row['values']['skills'])->toBe(18.0)
        ->and($row['total'])->toBe(89.0);

    foreach (config('grading.kinds.final.parts') as $part) {
        expect(collect($part['items'])->sum('max'))->toBe($part['max']);
    }
});

test('an item cannot be scored above its own points, and an unfinished set of items has no value yet', function () {
    $panel = panelFor($this->final, $this->coordinator);

    expect(fn () => $this->service->save($this->final, $panel['chair'], ['output' => ['debugging' => 11]]))->toThrow(RuleViolation::class);

    $this->service->save($this->final, $panel['chair'], ['output' => ['objectives' => 25]]);
    expect($this->service->summary($this->final->fresh())['students'][0]['values']['output'])->toBeNull();
});

test('the score sheet shows the form\'s criteria with their points', function () {
    $panel = panelFor($this->final, $this->coordinator);

    $this->actingAs($panel['chair'])->get(route('evaluations.show', $this->final))->assertOk()
        ->assertSee('Group Debugging', false)->assertSee('Comprehensiveness of the Answer', false)->assertSee('Skills Demonstrated', false)->assertSee('TOTAL SCORE', false);
});

// ---- the coordinator reviews each panelist -------------------------------------------------------------

/** The chair fills the official items in; the two members enter a plain total for each part. */
function chairAndMembersScored($test, array $panel): void
{
    $students = $test->final->team->activeMembers()->pluck('id')->values();
    $items = ['output' => ['objectives' => 20, 'modules' => 20, 'debugging' => 8]];
    foreach ($students as $id) {
        $items['oral'][('comprehension')][$id] = 8;
        $items['oral']['contribution'][$id] = 4;
        $items['oral']['delivery'][$id] = 3;
        $items['skills']['demonstrated'][$id] = 15;
    }
    $test->service->save($test->final, $panel['chair'], $items);
    foreach (['m1', 'm2'] as $key) {
        $plain = ['output' => 54];
        foreach ($students as $id) {
            $plain['oral'][$id] = 16;
            $plain['skills'][$id] = 18;
        }
        $test->service->save($test->final, $panel[$key], $plain);
    }
}

test('a coordinator reads the evaluation by panelist: tabs, each panelist\'s own form, nothing to change', function () {
    $panel = panelFor($this->final, $this->coordinator);
    chairAndMembersScored($this, $panel);

    $page = $this->actingAs($this->coordinator)->get(route('evaluations.show', $this->final))->assertOk();
    $page->assertSee('Panel total')->assertSee($panel['chair']->name)->assertSee($panel['m1']->name)->assertSee($panel['m2']->name)
        ->assertSee('Finished')->assertDontSee('Save my scores')->assertDontSee('Issue verdict')->assertDontSee('name="scores[', false);

    // the chair's own form: the points they typed into each item, their own total, and nothing to type into
    $chair = $this->actingAs($this->coordinator)->get(route('evaluations.show', ['defense' => $this->final, 'panelist' => $panel['chair']->id]))->assertOk();
    $chair->assertSee($panel['chair']->name."'s own evaluation", false)->assertSee('Group Debugging', false)
        ->assertDontSee('Save my scores')->assertDontSee('<input type="number"', false)->assertDontSee('name="scores[', false);
    expect(preg_match_all('/>\s*48\s*<\/td>/', $chair->getContent()))->toBeGreaterThan(0)  // output 20 + 20 + 8
        ->and($this->service->summaryFor($this->final->fresh(), $panel['chair'])['students'][0]['total'])->toBe(48.0 + 15.0 + 15.0);

    // a member's page shows their own numbers, not the chair's
    $member = $this->service->summaryFor($this->final->fresh(), $panel['m1'])['students'][0];
    expect($member['values'])->toBe(['output' => 54.0, 'oral' => 16.0, 'skills' => 18.0])->and($member['total'])->toBe(88.0);

    // the download form carries the same panelist
    $this->actingAs($this->coordinator)->get(route('evaluations.form', ['defense' => $this->final, 'panelist' => $panel['chair']->id]))->assertOk();
});

test('a reviewer cannot ask for someone who is not on the panel, and a panelist cannot read another panelist\'s form', function () {
    $panel = panelFor($this->final, $this->coordinator);
    chairAndMembersScored($this, $panel);

    $this->actingAs($this->coordinator)->get(route('evaluations.show', ['defense' => $this->final, 'panelist' => $this->adviser->id]))->assertNotFound();
    $this->actingAs($this->coordinator)->get(route('evaluations.form', ['defense' => $this->final, 'panelist' => $this->adviser->id]))->assertNotFound();

    // a panelist ignores ?panelist and keeps seeing their own scores
    $page = $this->actingAs($panel['m1'])->get(route('evaluations.show', ['defense' => $this->final, 'panelist' => $panel['chair']->id]))->assertOk();
    $page->assertDontSee('Panel total')->assertDontSee("'s own evaluation", false)->assertSee('Save my scores');
});

test('the coordinator view refuses every change, but the same person in panel mode still scores', function () {
    $both = User::factory()->coordinator()->create(['extra_roles' => ['panel']]);
    $service = app(PanelService::class);
    $users = ['chair' => $both, 'm1' => User::factory()->faculty()->create(), 'm2' => User::factory()->faculty()->create()];
    $service->assign($this->final, $users['chair'], 'chair', $this->coordinator);
    $service->assign($this->final, $users['m1'], 'member', $this->coordinator);
    $service->assign($this->final, $users['m2'], 'member', $this->coordinator);

    // as coordinator: read-only, and the server refuses a save, a finding and the verdict
    $this->actingAs($both)->withSession(['faculty_mode' => 'coordinator'])->get(route('evaluations.show', $this->final))->assertOk()
        ->assertDontSee('Save my scores')->assertSee('Panel total');
    $this->actingAs($both)->withSession(['faculty_mode' => 'coordinator'])->post(route('evaluations.save', $this->final), ['scores' => ['output' => ['objectives' => 20]]])->assertSessionHasErrors('evaluation');
    expect(EvaluationScore::where('scorer_id', $both->id)->count())->toBe(0);
    $this->actingAs($both)->withSession(['faculty_mode' => 'coordinator'])->post(route('evaluations.findings.add', $this->final), ['finding' => 'x', 'severity' => 'minor', 'corrective_action' => 'y'])->assertForbidden();
    $this->actingAs($both)->withSession(['faculty_mode' => 'coordinator'])->post(route('evaluations.issue', $this->final))->assertSessionHasErrors('evaluation');

    // in panel mode: their own editable sheet, and saving works
    $this->actingAs($both)->withSession(['faculty_mode' => 'panel'])->get(route('evaluations.show', $this->final))->assertOk()
        ->assertSee('Save my scores')->assertDontSee('Panel total');
    $this->actingAs($both)->withSession(['faculty_mode' => 'panel'])->post(route('evaluations.save', $this->final), ['scores' => ['output' => ['objectives' => 20]]])->assertSessionHasNoErrors();
    expect(EvaluationScore::where('scorer_id', $both->id)->count())->toBe(1);
});
