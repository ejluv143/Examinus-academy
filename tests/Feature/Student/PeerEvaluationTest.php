<?php

use App\Models\Defense;
use App\Models\Event;
use App\Models\Grade;
use App\Models\PeerEvaluation;
use App\Models\ProjectStaff;
use App\Models\RubricCriterion;
use App\Models\User;
use App\Services\CriteriaService;
use App\Services\PanelService;
use App\Services\PeerEvaluationService;
use App\Services\ProjectService;

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    [$this->a, $this->b, $this->c] = $this->team->activeMembers()->with('user')->orderBy('id')->get()->all();
    // An answer: one rating for each of the three members, in that order.
    $this->ratings = fn (int|float ...$scores) => array_combine([$this->a->id, $this->b->id, $this->c->id], $scores);
    $this->given = fn ($member) => PeerEvaluation::where('evaluator_id', $member->id)->pluck('score', 'subject_id')->all();
});

test('guests go to login, staff are refused and a student without a team is sent to make one', function () {
    $this->get(route('student.peer-evaluation.index'))->assertRedirect('/login');
    $this->actingAs(User::factory()->faculty()->create())->get(route('student.peer-evaluation.index'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('student.peer-evaluation.index'))->assertRedirect(route('student.team.show'));
});

test('the page is in the student menu and lists the team with the student first', function () {
    $this->actingAs($this->b->user)->get(route('student.dashboard'))->assertSee('Peer Evaluation');

    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertOk()
        ->assertSee($this->a->user->name)->assertSee($this->c->user->name)
        ->assertViewHas('members', fn ($members) => $members->pluck('id')->all() === [$this->b->id, $this->a->id, $this->c->id]);
});

test('a student rates themselves and every teammate and can change it', function () {
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)(5, 4, 3)])
        ->assertRedirect()->assertSessionHas('status');
    expect(($this->given)($this->a))->toEqual(($this->ratings)(5, 4, 3));

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)(4, 4, 2)])->assertSessionHasNoErrors();
    expect(($this->given)($this->a))->toEqual(($this->ratings)(4, 4, 2))
        ->and(PeerEvaluation::count())->toBe(3);
});

test('the audit log keeps that a student answered, not what they gave', function () {
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)(5, 4, 3)]);

    expect(Event::where('type', 'peer.evaluated')->sole()->after)->toBe(['rated' => 3]);
});

test('a student only ever sees the ratings they gave', function () {
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(5), 'venue' => 'Hall A']);
    $service = app(PeerEvaluationService::class);
    $service->save($this->a, ($this->ratings)(5, 2, 1), $this->a->user);
    $service->save($this->b, ($this->ratings)(4, 5, 3), $this->b->user);

    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', array_map(fn ($score) => ['' => $score], ($this->ratings)(4, 5, 3)));
    $this->actingAs($this->c->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', []);
    // The page where staff read the results stays closed to the team.
    $this->actingAs($this->c->user)->get(route('evaluations.show', $proposal))->assertForbidden();
});

test('an answer rates every member of the team with a whole number from 1 to 5, or nothing is saved', function () {
    $outsider = teamWith($this->term, 2)->activeMembers()->first();
    $answers = [
        'a member is missing' => [$this->a->id => 5, $this->b->id => 4],
        'above 5' => ($this->ratings)(6, 4, 3),
        'below 1' => ($this->ratings)(5, 4, 0),
        'not a whole number' => ($this->ratings)(5, 3.5, 3),
        'someone from another team' => ($this->ratings)(5, 4, 3) + [$outsider->id => 5],
    ];

    foreach ($answers as $case => $ratings) {
        $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => $ratings])->assertSessionHasErrors('ratings');
        expect(PeerEvaluation::count())->toBe(0, $case);
    }
});

test('the adviser and the coordinator read the results, a panelist does not', function () {
    $coordinator = User::factory()->coordinator()->create();
    $adviser = User::factory()->faculty()->create();
    $panelist = User::factory()->faculty()->create();
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(5), 'venue' => 'Hall A']);
    $final = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(40), 'venue' => 'Hall A']);
    app(PanelService::class)->assign($proposal, $panelist, 'member', $coordinator);

    $service = app(PeerEvaluationService::class);
    $service->save($this->a, ($this->ratings)(5, 4, 3), $this->a->user);
    $service->save($this->b, ($this->ratings)(4, 5, 2), $this->b->user);

    // A student's own rating is listed but not counted: the average comes from the teammates, scaled to the 10 points of the peer part.
    $results = $service->results($this->team, 10);
    expect($results['answered'])->toBe(2)->and($results['members'])->toBe(3)
        ->and(collect($results['rows'])->map(fn ($r) => [$r['self'], $r['average'], $r['count'], $r['points']])->all())
        ->toBe([[5.0, 4.0, 1, 8.0], [5.0, 4.0, 1, 8.0], [null, 2.5, 2, 5.0]]);

    $this->actingAs($adviser)->get(route('evaluations.show', $proposal))->assertOk()
        ->assertSee('Peer evaluation from the team')->assertSee('2 of 3 members answered');
    $this->actingAs($coordinator)->get(route('evaluations.show', $proposal))->assertSee('Peer evaluation from the team');
    $this->actingAs($panelist)->get(route('evaluations.show', $proposal))->assertOk()
        ->assertDontSee('Peer evaluation from the team')->assertViewHas('peer', fn ($peer) => $peer === null);
    // The final defense has no peer part.
    $this->actingAs($adviser)->get(route('evaluations.show', $final))->assertOk()->assertViewHas('peer', fn ($peer) => $peer === null);
});

test('ratings can no longer change once the proposal verdict is issued', function () {
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)(5, 4, 3)]);

    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->subDay(), 'venue' => 'Hall A']);
    Grade::create(['defense_id' => $proposal->id, 'team_member_id' => $this->a->id, 'kind' => 'proposal', 'components' => [], 'total' => 90, 'verdict' => 'Approved', 'issued_by' => User::factory()->faculty()->create()->id, 'issued_at' => now()]);

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)(1, 1, 1)])->assertSessionHasErrors('ratings');
    expect(($this->given)($this->a))->toEqual(($this->ratings)(5, 4, 3));
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertOk()->assertSee('the peer evaluation is closed');
});

// ---- the coordinator's criteria -----------------------------------------------------------------------

/** The coordinator splits the peer evaluation into Teamwork (40%) and Quality of work (60%). @return array{0: string, 1: string} their keys */
function peerCriteria(): array
{
    $coordinator = User::factory()->coordinator()->create();
    $criteria = app(CriteriaService::class);

    return [
        (string) $criteria->add('proposal', 'peer', 'Teamwork', 40, 'Shows up and helps the others.', null, null, $coordinator)->id,
        (string) $criteria->add('proposal', 'peer', 'Quality of work', 60, null, null, null, $coordinator)->id,
    ];
}

test('the criteria page tells the coordinator that students answer the peer criteria', function () {
    $this->actingAs(User::factory()->coordinator()->create())->get(route('criteria.index'))->assertOk()->assertSee('on their Peer Evaluation page');
});

test('the coordinator starts the peer evaluation from the peer criteria and students answer them', function () {
    $coordinator = User::factory()->coordinator()->create();
    $this->actingAs($coordinator)->get(route('criteria.index'))->assertSee('Start from the peer evaluation criteria');

    $this->actingAs($coordinator)->post(route('criteria.defaults'), ['kind' => 'proposal', 'part' => 'peer'])->assertSessionHas('status');

    $criteria = app(CriteriaService::class);
    expect($criteria->for('proposal', 'peer')->pluck('label')->all())->toBe(['Contribution', 'Quality of work', 'Reliability', 'Communication', 'Teamwork'])
        ->and($criteria->isUsable('proposal', 'peer'))->toBeTrue();
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertSee('Contribution')->assertSee('Meets deadlines and keeps commitments.');
});

test('students rate every member on each of the coordinator\'s criteria', function () {
    [$teamwork, $quality] = peerCriteria();
    $on = fn (int $t, int $q) => [$teamwork => $t, $quality => $q];
    $answer = fn (array $a, array $b, array $c) => [$this->a->id => $a, $this->b->id => $b, $this->c->id => $c];

    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertOk()
        ->assertSee('Teamwork')->assertSee('Shows up and helps the others.')->assertSee('Quality of work');

    // A criterion left out for one member, or one overall rating per member: nothing is saved.
    foreach ([$answer($on(5, 5), $on(4, 4), [$teamwork => 5]), ($this->ratings)(5, 4, 3)] as $ratings) {
        $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => $ratings])->assertSessionHasErrors('ratings');
        expect(PeerEvaluation::count())->toBe(0);
    }

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => $answer($on(5, 5), $on(4, 4), $on(5, 3))])->assertSessionHasNoErrors();
    $this->actingAs($this->b->user)->put(route('student.peer-evaluation.update'), ['ratings' => $answer($on(4, 4), $on(5, 5), $on(4, 4))])->assertSessionHasNoErrors();
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', $answer($on(5, 5), $on(4, 4), $on(5, 3)));

    // A rating counts for its criterion's weight: A gave C 5 x 40% + 3 x 60% = 3.8, B gave C 4, so C averages 3.9.
    $results = app(PeerEvaluationService::class)->results($this->team, 10);
    expect($results['answered'])->toBe(2)
        ->and(collect($results['rows'])->map(fn ($r) => [$r['self'], $r['average'], $r['count'], $r['points']])->all())
        ->toBe([[5.0, 4.0, 1, 8.0], [5.0, 4.0, 1, 8.0], [null, 3.9, 2, 7.8]]);
});

test('ratings given before the coordinator set the criteria no longer count', function () {
    $service = app(PeerEvaluationService::class);
    $service->save($this->a, ($this->ratings)(5, 4, 3), $this->a->user);
    [$teamwork, $quality] = peerCriteria();

    expect($service->results($this->team, 10)['answered'])->toBe(0);
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', []);

    // The answer on the criteria is what counts from then on.
    $service->save($this->a, array_fill_keys([$this->a->id, $this->b->id, $this->c->id], [$teamwork => 4, $quality => 4]), $this->a->user);
    expect($service->results($this->team, 10)['answered'])->toBe(1);
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', array_fill_keys([$this->a->id, $this->b->id, $this->c->id], [$teamwork => 4, $quality => 4]));
});

test('ratings on the criteria are not lost while the coordinator has the weights below 100%', function () {
    $service = app(PeerEvaluationService::class);
    $criteria = app(CriteriaService::class);
    $coordinator = User::factory()->coordinator()->create();
    [$teamwork, $quality] = peerCriteria();
    $answer = array_fill_keys([$this->a->id, $this->b->id, $this->c->id], [$teamwork => 4, $quality => 4]);
    $service->save($this->a, $answer, $this->a->user);

    // With 10% taken off, the criteria are out of use and a student answers with one overall rating.
    $criteria->update(RubricCriterion::find($teamwork), 'Teamwork', 30, null, null, null, $coordinator);
    $service->save($this->a, ($this->ratings)(5, 4, 3), $this->a->user);

    $criteria->update(RubricCriterion::find($teamwork), 'Teamwork', 40, null, null, null, $coordinator);
    expect($service->results($this->team, 10)['answered'])->toBe(1)->and($service->given($this->a))->toEqual($answer);
});
