<?php

use App\Models\Defense;
use App\Models\Event;
use App\Models\Grade;
use App\Models\PeerEvaluation;
use App\Models\PeerNote;
use App\Models\ProjectStaff;
use App\Models\RubricCriterion;
use App\Models\User;
use App\Services\CriteriaService;
use App\Services\PanelService;
use App\Services\PeerEvaluationService;
use App\Services\ProjectService;

beforeEach(function () {
    legacyProposalParts();
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    [$this->a, $this->b, $this->c] = $this->team->activeMembers()->with('user')->orderBy('id')->get()->all();
    // An answer: one rating for each teammate of $from (a member), in team order. Nobody rates themselves.
    $this->ratings = fn ($from, int|float ...$scores) => array_combine(collect([$this->a, $this->b, $this->c])->reject(fn ($m) => $m->id === $from->id)->pluck('id')->all(), $scores);
    $this->given = fn ($member) => PeerEvaluation::where('evaluator_id', $member->id)->pluck('score', 'subject_id')->all();
});

test('guests go to login, staff are refused and a student without a team is sent to make one', function () {
    $this->get(route('student.peer-evaluation.index'))->assertRedirect('/login');
    $this->actingAs(User::factory()->faculty()->create())->get(route('student.peer-evaluation.index'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('student.peer-evaluation.index'))->assertRedirect(route('student.team.show'));
});

test('the page is a tab of the student project and lists only the teammates, never the student', function () {
    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertSee('Peer Evaluation');

    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertOk()
        ->assertSee($this->a->user->name)->assertSee($this->c->user->name)
        ->assertViewHas('members', fn ($members) => $members->pluck('id')->all() === [$this->a->id, $this->c->id]);
});

test('a student rates every teammate and can change it', function () {
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3)])
        ->assertRedirect()->assertSessionHas('status');
    expect(($this->given)($this->a))->toEqual(($this->ratings)($this->a, 4, 3));

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 2)])->assertSessionHasNoErrors();
    expect(($this->given)($this->a))->toEqual(($this->ratings)($this->a, 4, 2))
        ->and(PeerEvaluation::count())->toBe(2);
});

test('the audit log keeps that a student answered, not what they gave', function () {
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3)]);

    expect(Event::where('type', 'peer.evaluated')->sole()->after)->toBe(['rated' => 2]);
});

test('a student only ever sees the ratings they gave', function () {
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(5), 'venue' => 'Hall A']);
    $service = app(PeerEvaluationService::class);
    $service->save($this->a, ($this->ratings)($this->a, 2, 1), $this->a->user);
    $service->save($this->b, ($this->ratings)($this->b, 4, 3), $this->b->user);

    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', array_map(fn ($score) => ['' => $score], ($this->ratings)($this->b, 4, 3)));
    $this->actingAs($this->c->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', []);
    // The page where staff read the results stays closed to the team.
    $this->actingAs($this->c->user)->get(route('evaluations.show', $proposal))->assertForbidden();
});

test('an answer rates every teammate with a whole number from 1 to 5, or nothing is saved', function () {
    $outsider = teamWith($this->term, 2)->activeMembers()->first();
    $answers = [
        'a teammate is missing' => [$this->b->id => 4],
        'above 5' => ($this->ratings)($this->a, 6, 3),
        'below 1' => ($this->ratings)($this->a, 4, 0),
        'not a whole number' => ($this->ratings)($this->a, 3.5, 3),
        'themselves' => [$this->a->id => 5] + ($this->ratings)($this->a, 4, 3),
        'someone from another team' => ($this->ratings)($this->a, 4, 3) + [$outsider->id => 5],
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
    $service->save($this->a, ($this->ratings)($this->a, 4, 3), $this->a->user);
    $service->save($this->b, ($this->ratings)($this->b, 4, 2), $this->b->user);

    // The average comes from the teammates, scaled to the 10 points of the peer part.
    $results = $service->results($this->team, 10);
    expect($results['answered'])->toBe(2)->and($results['members'])->toBe(3)
        ->and(collect($results['rows'])->map(fn ($r) => [$r['average'], $r['count'], $r['points']])->all())
        ->toBe([[4.0, 1, 8.0], [4.0, 1, 8.0], [2.5, 2, 5.0]]);

    $this->actingAs($adviser)->get(route('evaluations.show', $proposal))->assertOk()
        ->assertSee('Peer evaluation from the team')->assertSee('2 of 3 members answered');
    $this->actingAs($coordinator)->get(route('evaluations.show', $proposal))->assertSee('Peer evaluation from the team');
    $this->actingAs($panelist)->get(route('evaluations.show', $proposal))->assertOk()
        ->assertDontSee('Peer evaluation from the team')->assertViewHas('peer', fn ($peer) => $peer === null);
    // The final defense has no peer part.
    $this->actingAs($adviser)->get(route('evaluations.show', $final))->assertOk()->assertViewHas('peer', fn ($peer) => $peer === null);
});

test('ratings can no longer change once the proposal verdict is issued', function () {
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3)]);

    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->subDay(), 'venue' => 'Hall A']);
    Grade::create(['defense_id' => $proposal->id, 'team_member_id' => $this->a->id, 'kind' => 'proposal', 'components' => [], 'total' => 90, 'verdict' => 'Approved', 'issued_by' => User::factory()->faculty()->create()->id, 'issued_at' => now()]);

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 1, 1)])->assertSessionHasErrors('ratings');
    expect(($this->given)($this->a))->toEqual(($this->ratings)($this->a, 4, 3));
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertOk()->assertSee('the peer evaluation is closed');
});

test('a student with no teammates sees nothing to rate', function () {
    $solo = teamWith($this->term, 1)->activeMembers()->with('user')->first();

    $this->actingAs($solo->user)->get(route('student.peer-evaluation.index'))->assertOk()->assertSee('no teammates to rate');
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

test('students rate every teammate on each of the coordinator\'s criteria', function () {
    [$teamwork, $quality] = peerCriteria();
    $on = fn (int $t, int $q) => [$teamwork => $t, $quality => $q];

    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertOk()
        ->assertSee('Teamwork')->assertSee('Shows up and helps the others.')->assertSee('Quality of work');

    // A criterion left out for one teammate, or one overall rating per teammate: nothing is saved.
    foreach ([[$this->b->id => $on(4, 4), $this->c->id => [$teamwork => 5]], ($this->ratings)($this->a, 4, 3)] as $ratings) {
        $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => $ratings])->assertSessionHasErrors('ratings');
        expect(PeerEvaluation::count())->toBe(0);
    }

    // Rating yourself on the criteria is refused too.
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => [$this->a->id => $on(5, 5), $this->b->id => $on(4, 4), $this->c->id => $on(5, 3)]])->assertSessionHasErrors('ratings');
    expect(PeerEvaluation::count())->toBe(0);

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => [$this->b->id => $on(4, 4), $this->c->id => $on(5, 3)]])->assertSessionHasNoErrors();
    $this->actingAs($this->b->user)->put(route('student.peer-evaluation.update'), ['ratings' => [$this->a->id => $on(4, 4), $this->c->id => $on(4, 4)]])->assertSessionHasNoErrors();
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', [$this->b->id => $on(4, 4), $this->c->id => $on(5, 3)]);

    // A rating counts for its criterion's weight: A gave C 5 x 40% + 3 x 60% = 3.8, B gave C 4, so C averages 3.9.
    $results = app(PeerEvaluationService::class)->results($this->team, 10);
    expect($results['answered'])->toBe(2)
        ->and(collect($results['rows'])->map(fn ($r) => [$r['average'], $r['count'], $r['points']])->all())
        ->toBe([[4.0, 1, 8.0], [4.0, 1, 8.0], [3.9, 2, 7.8]]);
});

test('ratings given before the coordinator set the criteria no longer count', function () {
    $service = app(PeerEvaluationService::class);
    $service->save($this->a, ($this->ratings)($this->a, 4, 3), $this->a->user);
    [$teamwork, $quality] = peerCriteria();

    expect($service->results($this->team, 10)['answered'])->toBe(0);
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', []);

    // The answer on the criteria is what counts from then on.
    $answer = array_fill_keys([$this->b->id, $this->c->id], [$teamwork => 4, $quality => 4]);
    $service->save($this->a, $answer, $this->a->user);
    expect($service->results($this->team, 10)['answered'])->toBe(1);
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', $answer);
});

test('ratings on the criteria are not lost while the coordinator has the weights below 100%', function () {
    $service = app(PeerEvaluationService::class);
    $criteria = app(CriteriaService::class);
    $coordinator = User::factory()->coordinator()->create();
    [$teamwork, $quality] = peerCriteria();
    $answer = array_fill_keys([$this->b->id, $this->c->id], [$teamwork => 4, $quality => 4]);
    $service->save($this->a, $answer, $this->a->user);

    // With 10% taken off, the criteria are out of use and a student answers with one overall rating.
    $criteria->update(RubricCriterion::find($teamwork), 'Teamwork', 30, null, null, null, $coordinator);
    $service->save($this->a, ($this->ratings)($this->a, 4, 3), $this->a->user);

    $criteria->update(RubricCriterion::find($teamwork), 'Teamwork', 40, null, null, null, $coordinator);
    expect($service->results($this->team, 10)['answered'])->toBe(1)->and($service->given($this->a))->toEqual($answer);
});

// ---- optional notes -----------------------------------------------------------------------------------

test('a student can leave an optional note about each teammate, change it and clear it', function () {
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertOk()
        ->assertSee('name="notes['.$this->b->id.']"', false)->assertSee('name="notes['.$this->c->id.']"', false)->assertDontSee('name="notes['.$this->a->id.']"', false);

    // No notes at all is fine.
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3)])->assertSessionHasNoErrors();
    expect(PeerNote::count())->toBe(0);

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3), 'notes' => [$this->b->id => '  Kept the team on schedule.  ', $this->c->id => '']])->assertSessionHasNoErrors();
    expect(app(PeerEvaluationService::class)->givenNotes($this->a))->toBe([$this->b->id => 'Kept the team on schedule.']);
    $this->actingAs($this->a->user)->get(route('student.peer-evaluation.index'))->assertSee('Kept the team on schedule.');

    // A blank note removes the one given before.
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3), 'notes' => [$this->b->id => ' ']])->assertSessionHasNoErrors();
    expect(PeerNote::count())->toBe(0);
});

test('notes about yourself, about someone outside the team, too long, or without the ratings are refused', function () {
    $outsider = teamWith($this->term, 1)->activeMembers()->first();
    $ratings = ($this->ratings)($this->a, 4, 3);

    foreach ([[$this->a->id => 'Me.'], [$outsider->id => 'Them.'], [$this->b->id => str_repeat('x', PeerEvaluationService::NOTE_MAX + 1)]] as $notes) {
        $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => $ratings, 'notes' => $notes])->assertSessionHasErrors();
    }
    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => [$this->b->id => 4], 'notes' => [$this->b->id => 'Good.']])->assertSessionHasErrors('ratings');

    expect(PeerNote::count())->toBe(0)->and(PeerEvaluation::count())->toBe(0);
});

test('only the adviser and the coordinator read the notes, never the teammate they are about', function () {
    $coordinator = User::factory()->coordinator()->create();
    $adviser = User::factory()->faculty()->create();
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(5), 'venue' => 'Hall A']);
    app(PeerEvaluationService::class)->save($this->a, ($this->ratings)($this->a, 4, 3), $this->a->user, [$this->c->id => 'Missed two meetings.']);

    expect(app(PeerEvaluationService::class)->results($this->team, 10)['rows'][2]['notes'])->toBe([['from' => $this->a->user->name, 'note' => 'Missed two meetings.']]);
    $this->actingAs($adviser)->get(route('evaluations.show', $proposal))->assertOk()->assertSee('Missed two meetings.');
    $this->actingAs($coordinator)->get(route('evaluations.show', $proposal))->assertOk()->assertSee('Missed two meetings.');

    $this->actingAs($this->c->user)->get(route('student.peer-evaluation.index'))->assertOk()->assertDontSee('Missed two meetings.');
    $this->actingAs($this->c->user)->get(route('evaluations.show', $proposal))->assertForbidden();
});

test('notes can no longer change once the proposal verdict is issued', function () {
    app(PeerEvaluationService::class)->save($this->a, ($this->ratings)($this->a, 4, 3), $this->a->user, [$this->b->id => 'Helpful.']);
    $proposal = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->subDay(), 'venue' => 'Hall A']);
    Grade::create(['defense_id' => $proposal->id, 'team_member_id' => $this->a->id, 'kind' => 'proposal', 'components' => [], 'total' => 90, 'verdict' => 'Approved', 'issued_by' => User::factory()->faculty()->create()->id, 'issued_at' => now()]);

    $this->actingAs($this->a->user)->put(route('student.peer-evaluation.update'), ['ratings' => ($this->ratings)($this->a, 4, 3), 'notes' => [$this->b->id => 'Changed.']])->assertSessionHasErrors('ratings');
    expect(PeerNote::sole()->note)->toBe('Helpful.');
});
