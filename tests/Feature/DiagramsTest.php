<?php

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Diagram;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\DiagramService;
use App\Services\PanelService;
use App\Services\ProjectService;
use App\Support\FlowGraph;

const FLOW = "flowchart TD\n  A[Login] --> B[Dashboard]";

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->member = $this->team->activeMembers()->first()->user;
    $this->other = teamWith($this->term, 2);
    $this->outsider = $this->other->activeMembers()->first()->user;
    $this->service = app(DiagramService::class);
});

test('a member creates, edits and deletes a diagram, and every step is audited', function () {
    $d = $this->service->save($this->team, $this->member, null, ' Workflow ', FLOW);
    expect($d->title)->toBe('Workflow')->and($d->created_by)->toBe($this->member->id);

    $this->service->save($this->team, $this->member, $d->id, 'Workflow v2', FLOW."\n  B --> C[Done]");
    expect($d->fresh()->title)->toBe('Workflow v2');

    $this->service->delete($this->team, $this->member, $d->id);
    expect(Diagram::count())->toBe(0)
        ->and(Event::whereIn('type', ['diagram.created', 'diagram.updated', 'diagram.deleted'])->orderBy('id')->pluck('type')->all())->toBe(['diagram.created', 'diagram.updated', 'diagram.deleted']);
});

test('the rules on size, count and blanks hold', function () {
    expect(fn () => $this->service->save($this->team, $this->member, null, '', FLOW))->toThrow(RuleViolation::class, 'title');
    expect(fn () => $this->service->save($this->team, $this->member, null, str_repeat('x', 81), FLOW))->toThrow(RuleViolation::class, 'title');
    expect(fn () => $this->service->save($this->team, $this->member, null, 'T', '   '))->toThrow(RuleViolation::class, 'Write the diagram');
    expect(fn () => $this->service->save($this->team, $this->member, null, 'T', str_repeat('a', Diagram::MAX_SOURCE + 1)))->toThrow(RuleViolation::class, 'too long');

});

test('a team can keep ten diagrams and no more', function () {
    foreach (range(1, Diagram::MAX_PER_TEAM) as $i) {
        $this->service->save($this->team, $this->member, null, "D$i", FLOW);
    }
    expect(fn () => $this->service->save($this->team, $this->member, null, 'One more', FLOW))->toThrow(RuleViolation::class, '10 diagrams');
});

test('only members change a team diagram, and a diagram id from another team is refused', function () {
    $d = $this->service->save($this->team, $this->member, null, 'Mine', FLOW);

    expect(fn () => $this->service->save($this->team, $this->outsider, null, 'Hack', FLOW))->toThrow(RuleViolation::class, 'team members');
    expect(fn () => $this->service->delete($this->team, $this->outsider, $d->id))->toThrow(RuleViolation::class, 'team members');
    expect(fn () => $this->service->save($this->other, $this->outsider, $d->id, 'Steal', FLOW))->toThrow(RuleViolation::class, 'not in your team');
    expect(Diagram::count())->toBe(1)->and($d->fresh()->title)->toBe('Mine');
});

test('the GraphQL API saves, lists and deletes the signed-in student\'s team diagrams only', function () {
    $this->actingAs($this->member);
    $r = gql('mutation($t: String!, $s: String!) { saveDiagram(title: $t, source: $s) { id title updatedBy } }', ['t' => 'Flow', 's' => FLOW]);
    $id = $r
        ->assertJsonPath('data.saveDiagram.title', 'Flow')->assertJsonPath('data.saveDiagram.updatedBy', $this->member->name)->json('data.saveDiagram.id');

    gql('{ diagrams { id updatedAt } }')->assertJsonPath('data.diagrams.0.updatedAt', fn ($t) => preg_match('/T.*(Z|[+-]\d\d:\d\d)$/', $t) === 1);
    gql('{ diagrams { id title source } }')->assertJsonCount(1, 'data.diagrams')->assertJsonPath('data.diagrams.0.source', FLOW);

    $this->actingAs($this->outsider);
    gql('{ diagrams { id } }')->assertJsonCount(0, 'data.diagrams');
    gql('mutation($id: ID!) { deleteDiagram(id: $id) }', ['id' => $id])->assertJsonPath('errors.0.message', 'That diagram is not in your team.');
    expect(Diagram::count())->toBe(1);

    $this->actingAs($this->member);
    gql('mutation($id: ID!) { deleteDiagram(id: $id) }', ['id' => $id])->assertJsonPath('data.deleteDiagram', true);
    expect(Diagram::count())->toBe(0);
});

test('the GraphQL API validates input and needs a signed-in student', function () {
    gql('{ diagrams { id } }')->assertJsonPath('errors.0.message', 'Unauthenticated.');
    $this->actingAs($this->member);
    gql('mutation($t: String!, $s: String!) { saveDiagram(title: $t, source: $s) { id } }', ['t' => str_repeat('x', 81), 's' => FLOW])->assertJsonPath('errors.0.extensions.validation.title.0', fn ($m) => str_contains($m, '80'));
    $this->actingAs(User::factory()->faculty()->create());
    gql('{ diagrams { id } }')->assertJsonPath('errors.0.message', 'This is for students.');
});

test('the student page lists the sidebar item and is for students with a team only', function () {
    $this->actingAs($this->member)->get('/student/diagrams')->assertOk()->assertSee('Diagrams')->assertSee('Mermaid')->assertSee('Team '.$this->team->alias);
    $this->actingAs(User::factory()->create())->get('/student/diagrams')->assertRedirect(route('student.team.show'));
    $this->actingAs(User::factory()->faculty()->create())->get('/student/diagrams')->assertForbidden();
    auth()->forgetGuards();
    $this->get('/student/diagrams')->assertRedirect('/login');
});

test('the adviser, a panelist and the coordinator read the diagrams on the project page; other faculty cannot', function () {
    $this->service->save($this->team, $this->member, null, 'Our workflow', FLOW);
    $adviser = User::factory()->faculty()->create();
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
    $panelist = User::factory()->faculty()->create();
    $coordinator = User::factory()->coordinator()->create();
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    app(PanelService::class)->assign($defense, $panelist, 'member', $coordinator);

    foreach ([$panelist, $coordinator] as $reader) {
        $this->actingAs($reader)->get(route('projects.show', $this->team))->assertOk()->assertSee('Our workflow')->assertSee('flowchart TD', false);
    }
    // The adviser sees the team's diagrams in the Diagrams tab too.
    $this->actingAs($adviser)->get(route('projects.show', $this->team))->assertOk()->assertSee('flowchart TD', false);
    $this->actingAs(User::factory()->faculty()->create())->get(route('projects.show', $this->team))->assertForbidden();
});

test('diagram text is stored as text and shown escaped, never as markup', function () {
    $evil = "flowchart TD\n  A[<img src=x onerror=alert(1)>] --> B";
    $this->service->save($this->team, $this->member, null, '<script>alert(1)</script>', $evil);
    $coordinator = User::factory()->coordinator()->create();

    $html = $this->actingAs($coordinator)->get(route('projects.show', $this->team))->getContent();
    expect($html)->not->toContain('<script>alert(1)</script>')->and($html)->not->toContain('<img src=x onerror');
});

// ---- the visual editor -------------------------------------------------------------------------------

function drawing(array $over = []): array
{
    return array_replace_recursive([
        'direction' => 'TD',
        'nodes' => [
            ['id' => 'n1', 'shape' => 'terminator', 'label' => 'Start', 'x' => 0, 'y' => 0],
            ['id' => 'n2', 'shape' => 'decision', 'label' => 'Has a team?', 'x' => 10, 'y' => 100],
            ['id' => 'n3', 'shape' => 'process', 'label' => 'Create a team', 'x' => 0, 'y' => 200],
        ],
        'edges' => [
            ['id' => 'e1', 'source' => 'n1', 'target' => 'n2'],
            ['id' => 'e2', 'source' => 'n2', 'target' => 'n3', 'label' => 'No'],
        ],
    ], $over);
}

test('boxes and arrows become Mermaid text', function () {
    expect(FlowGraph::toMermaid(FlowGraph::clean(drawing())))->toBe(implode("\n", [
        'flowchart TD',
        '    N1(["Start"])',
        '    N2{"Has a team?"}',
        '    N3["Create a team"]',
        '    N1 --> N2',
        '    N2 -->|"No"| N3',
    ]));
});

test('a label cannot break out of its quotes or add Mermaid syntax', function () {
    $g = drawing();
    $g['nodes'][2]['label'] = "x\"]\nend\n N1 --> N3 <img src=x onerror=alert(1)> `md` | y \\";
    $text = FlowGraph::toMermaid(FlowGraph::clean($g));

    expect($text)->not->toContain('<img')->not->toContain("\nend")->toContain('#quot;')->toContain('#lt;img');
    expect(substr_count($text, "\n"))->toBe(5);      // header + 3 boxes + 2 arrows = 6 lines, nothing added by the label
});

test('the drawing is checked box by box', function (array $change, string $message) {
    expect(fn () => FlowGraph::clean(array_replace(drawing(), $change)))->toThrow(RuleViolation::class, $message);
})->with([
    'no boxes' => [['nodes' => []], 'at least one box'],
    'unknown shape' => [['nodes' => [['id' => 'n1', 'shape' => 'star', 'label' => 'x']]], 'unknown shape'],
    'bad id' => [['nodes' => [['id' => 'n1; drop', 'shape' => 'process', 'label' => 'x']]], 'invalid box'],
    'empty name' => [['nodes' => [['id' => 'n1', 'shape' => 'process', 'label' => '   ']]], 'needs a name'],
    'arrow to nowhere' => [['edges' => [['id' => 'e1', 'source' => 'n1', 'target' => 'zz']]], 'does not join'],
    'arrow to itself' => [['edges' => [['id' => 'e1', 'source' => 'n1', 'target' => 'n1']]], 'does not join'],
]);

test('duplicate ids and oversized drawings are refused', function () {
    $dup = drawing();
    $dup['nodes'][1]['id'] = 'n1';
    expect(fn () => FlowGraph::clean($dup))->toThrow(RuleViolation::class, 'invalid box');

    $big = ['direction' => 'TD', 'edges' => [], 'nodes' => array_map(fn ($i) => ['id' => 'n'.$i, 'shape' => 'process', 'label' => 'x'], range(1, FlowGraph::MAX_NODES + 1))];
    expect(fn () => FlowGraph::clean($big))->toThrow(RuleViolation::class, 'too big');
});

test('saving a drawing stores the graph and writes the text from it; the text is never taken from the client', function () {
    $d = $this->service->save($this->team, $this->member, null, 'Flow', 'flowchart TD; EVIL', drawing());

    expect($d->source)->toStartWith('flowchart TD')->not->toContain('EVIL')->and($d->graph['nodes'])->toHaveCount(3)->and($d->graph['edges'][1]['label'])->toBe('No');

    $this->service->save($this->team, $this->member, $d->id, 'Flow', null, drawing(['direction' => 'LR']));
    expect($d->fresh()->source)->toStartWith('flowchart LR');

    $text = $this->service->save($this->team, $this->member, null, 'Plain', FLOW);
    expect($text->graph)->toBeNull();
});

test('the GraphQL API saves and returns a drawing', function () {
    $this->actingAs($this->member);
    $r = gql('mutation($t: String!, $g: String) { saveDiagram(title: $t, graph: $g) { id source graph } }', ['t' => 'Visual', 'g' => json_encode(drawing())])
        ->assertJsonPath('data.saveDiagram.source', fn ($s) => str_starts_with($s, 'flowchart TD'));
    expect(json_decode($r->json('data.saveDiagram.graph'), true)['nodes'])->toHaveCount(3);

    gql('mutation($t: String!, $g: String) { saveDiagram(title: $t, graph: $g) { id } }', ['t' => 'Bad', 'g' => 'not json'])->assertJsonPath('errors.0.message', 'The drawing could not be read.');
    gql('mutation($t: String!, $g: String) { saveDiagram(title: $t, graph: $g) { id } }', ['t' => 'Bad', 'g' => json_encode(['nodes' => []])])->assertJsonPath('errors.0.message', 'Add at least one box first.');
    expect(Diagram::count())->toBe(1);
});

test('staff see a drawing as the generated diagram', function () {
    $this->service->save($this->team, $this->member, null, 'Drawn flow', null, drawing());
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->get(route('projects.show', $this->team))->assertOk()->assertSee('Drawn flow')->assertSee('N2{', false);
});

// ---- the staff browser ---------------------------------------------------------------------------------

test('the page starts with a list of projects and shows no diagram until one is picked', function () {
    $coordinator = User::factory()->coordinator()->create();
    $this->service->save($this->team, $this->member, null, 'Our workflow', FLOW);

    $this->actingAs($coordinator)->get(route('diagrams.index'))->assertOk()
        ->assertSee('Choose a team to see the diagrams it drew')->assertSee($this->team->alias)->assertSee('1 diagram')->assertSee('No diagrams yet')   // the other team has none
        ->assertDontSee('Our workflow')->assertDontSee('flowchart TD', false);

    $this->actingAs($coordinator)->get(route('diagrams.index', ['team' => $this->team->id]))->assertOk()
        ->assertSee('Our workflow')->assertSee('All projects')->assertDontSee('Choose a team to see the diagrams it drew');
});

test('an adviser can pick only their own teams', function () {
    $adviser = User::factory()->faculty()->create();
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
    $this->service->save($this->team, $this->member, null, 'Our workflow', FLOW);
    $this->service->save($this->other, $this->outsider, null, 'Their secret flow', FLOW);

    $this->actingAs($adviser)->get(route('diagrams.index'))->assertSee($this->team->alias)->assertDontSee($this->other->alias);
    $this->actingAs($adviser)->get(route('diagrams.index', ['team' => $this->team->id]))->assertSee('Our workflow');
    // another team's id falls back to the list and leaks nothing
    $this->actingAs($adviser)->get(route('diagrams.index', ['team' => $this->other->id]))->assertOk()->assertSee('Choose a team to see the diagrams it drew')->assertDontSee('Their secret flow');
});

test('a panelist can pick the team they sit on', function () {
    $panelist = User::factory()->faculty()->create();
    $coordinator = User::factory()->coordinator()->create();
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    app(PanelService::class)->assign($defense, $panelist, 'member', $coordinator);
    $this->service->save($this->team, $this->member, null, 'Our workflow', FLOW);
    $this->service->save($this->other, $this->outsider, null, 'Other flow', FLOW);

    $this->actingAs($panelist)->get(route('diagrams.index'))->assertSee($this->team->alias)->assertDontSee($this->other->alias);
    $this->actingAs($panelist)->get(route('diagrams.index', ['team' => $this->team->id]))->assertSee('Our workflow')->assertDontSee('Other flow');
    $this->actingAs($panelist)->get(route('diagrams.index', ['team' => $this->other->id]))->assertDontSee('Other flow');
});

test('a team with no diagrams yet cannot be opened from the list but says so when its page is asked for', function () {
    $coordinator = User::factory()->coordinator()->create();

    $html = $this->actingAs($coordinator)->get(route('diagrams.index'))->getContent();
    expect($html)->not->toContain('team='.$this->team->id);
    $this->actingAs($coordinator)->get(route('diagrams.index', ['team' => $this->team->id]))->assertSee('has not drawn a diagram yet');
});

test('students and guests cannot open the staff diagram browser, and staff find it in the menu', function () {
    $this->actingAs($this->member)->get(route('diagrams.index'))->assertForbidden();
    auth()->forgetGuards();
    $this->get(route('diagrams.index'))->assertRedirect('/login');

    $html = $this->actingAs(User::factory()->faculty()->create())->get('/dashboard')->getContent();
    expect($html)->not->toContain(route('diagrams.index'));   // an adviser opens diagrams from the project page
    $html = $this->actingAs(User::factory()->coordinator()->create())->get('/dashboard')->getContent();
    expect($html)->not->toContain(route('diagrams.index'));   // and so does the coordinator
});

test('diagram text reaches the page as escaped data, never as markup', function () {
    $this->service->save($this->team, $this->member, null, '<b>bold</b>', "flowchart TD\n  A[<img src=x onerror=alert(1)>] --> B");
    $html = $this->actingAs(User::factory()->coordinator()->create())->get(route('diagrams.index', ['team' => $this->team->id]))->getContent();

    expect($html)->not->toContain('<b>bold</b>')->and($html)->not->toContain('<img src=x onerror');
});
