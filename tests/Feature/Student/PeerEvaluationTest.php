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
    // An answer: one rating for each teammate of $from (a member), in team order. Nobody rates themselves.
    $this->ratings = fn ($from, int|float ...$scores) => array_combine(collect([$this->a, $this->b, $this->c])->reject(fn ($m) => $m->id === $from->id)->pluck('id')->all(), $scores);
    $this->given = fn ($member) => PeerEvaluation::where('evaluator_id', $member->id)->pluck('score', 'subject_id')->all();
});

test('guests go to login, staff are refused and a student without a team is sent to make one', function () {
    $this->get(route('student.peer-evaluation.index'))->assertRedirect('/login');
    $this->actingAs(User::factory()->faculty()->create())->get(route('student.peer-evaluation.index'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('student.peer-evaluation.index'))->assertRedirect(route('student.team.show'));
});

test('the page is in the student menu and lists only the teammates, never the student', function () {
    $this->actingAs($this->b->user)->get(route('student.dashboard'))->assertSee('Peer Evaluation');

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

    $this->actingAs($this->b->user)->get(route('student.peer-evaluation.index'))->assertViewHas('given', ($this->ratings)($this->b, 4, 3));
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
