<?php

use App\Models\Defense;
use App\Models\Event;
use App\Models\Grade;
use App\Models\PeerEvaluation;
use App\Models\ProjectStaff;
use App\Models\User;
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

    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', ($this->ratings)(4, 5, 3));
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
        ->toBe([[5, 4.0, 1, 8.0], [5, 4.0, 1, 8.0], [null, 2.5, 2, 5.0]]);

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
