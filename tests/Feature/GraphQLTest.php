<?php

use App\Models\DocumentVersion;
use App\Models\ProjectStaff;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/** A GraphQL multipart request (graphql-multipart-request-spec) with one file as variable $f. */
function gqlUpload(string $query, UploadedFile $file): TestResponse
{
    return test()->call('POST', '/graphql', [
        'operations' => json_encode(['query' => $query, 'variables' => ['f' => null]]),
        'map' => json_encode(['0' => ['variables.f']]),
    ], [], ['0' => $file], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data']);
}

function gql(string $query, array $variables = []): TestResponse
{
    return test()->postJson('/graphql', ['query' => $query, 'variables' => $variables]);
}

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->student = User::factory()->create();
});

test('the api needs a signed-in user', function () {
    gql('{ me { id } }')->assertJsonPath('errors.0.message', 'Unauthenticated.');
});

test('me returns the signed-in user', function () {
    $this->actingAs($this->student);

    gql('{ me { name email role } }')->assertJsonPath('data.me.role', 'student')->assertJsonPath('data.me.email', $this->student->email);
});

test('an unverified email is refused', function () {
    $this->actingAs(User::factory()->unverified()->create());

    gql('{ team { id } }')->assertJsonPath('errors.0.message', 'Verify your email first.');
});

test('staff cannot use the student api', function () {
    $this->actingAs(User::factory()->create(['role' => 'coordinator']));

    gql('{ team { id } }')->assertJsonPath('errors.0.message', 'This is for students.');
});

test('a student creates a team, sees it, changes role and leaves', function () {
    $this->actingAs($this->student);

    gql('{ team { id } }')->assertJsonPath('data.team', null);

    $created = gql('mutation { createTeam(alias: "Synapse Core", role: "pm") { alias joinCode memberCount maxMembers me { roleLabel } } }');
    $created->assertJsonPath('data.createTeam.alias', 'Synapse Core')->assertJsonPath('data.createTeam.memberCount', 1)
        ->assertJsonPath('data.createTeam.me.roleLabel', 'Project Manager');
    expect($created->json('data.createTeam.joinCode'))->toHaveLength(8);

    gql('mutation { changeTeamRole(role: "developer") { me { role } takenRoles } }')
        ->assertJsonPath('data.changeTeamRole.me.role', 'developer');

    gql('mutation { leaveTeam }')->assertJsonPath('data.leaveTeam', true);
    expect(Team::count())->toBe(0);
});

test('team rules still apply through the api', function () {
    $team = teamWith($this->term, 2);
    $this->actingAs($this->student);

    gql('mutation($c: String!) { joinTeam(code: $c, role: "pm") { id } }', ['c' => $team->join_code])
        ->assertJsonPath('errors.0.message', 'The role "Project Manager" is already taken in this team. Pick another role.');
    gql('mutation { joinTeam(code: "ZZZZZZZZ", role: "qa") { id } }')
        ->assertJsonPath('errors.0.message', 'That join code does not match a team this term.');
    gql('mutation { createTeam(alias: "ab", role: "pm") { id } }')->assertJsonPath('errors.0.message', 'Validation failed for the field [createTeam].');
});

test('the proposal is saved and only the Project Manager submits it', function () {
    $team = teamWith($this->term, 3);
    $pm = $team->activeMembers()->where('role', 'pm')->first()->user;
    $other = $team->activeMembers()->where('role', '!=', 'pm')->first()->user;
    $adviser = User::factory()->faculty()->create();

    // Only a coordinator assigns the adviser; a student's save keeps whoever is assigned.
    app(ProjectService::class)->assignAdviser($team, $adviser, User::factory()->coordinator()->create());

    $input = 'input: { title: "Crop Doctor", category: "web", scope: "s", limitations: "l", plan: "p" }';
    $this->actingAs($other);
    gql("mutation { saveProposal($input) { title isComplete adviser { name } canSubmit } }")
        ->assertJsonPath('data.saveProposal.title', 'Crop Doctor')->assertJsonPath('data.saveProposal.adviser.name', $adviser->name)
        ->assertJsonPath('data.saveProposal.canSubmit', false);
    gql('mutation { submitProposal { status } }')->assertJsonPath('errors.0.message', 'You are not allowed to do that.');

    $this->actingAs($pm);
    gql('mutation { submitProposal { status statusLabel code } }')->assertJsonPath('data.submitProposal.status', 'proposed');

    gql("mutation { saveProposal($input) { id } }")->assertJsonPath('errors.0.message', 'You are not allowed to do that.');
});

test('a deliverable is uploaded with the multipart protocol and listed with its versions', function () {
    $team = teamWith($this->term, 2);
    $member = $team->activeMembers()->first()->user;
    $this->actingAs($member);

    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f, note: "first") { number originalName note uploadedBy } }', UploadedFile::fake()->createWithContent('thesis.pdf', '%PDF-1.4 hello'))
        ->assertJsonPath('data.uploadDeliverable.number', 1)->assertJsonPath('data.uploadDeliverable.uploadedBy', $member->name);

    expect(DocumentVersion::count())->toBe(1);

    $list = gql('{ deliverables { code isUpload versions { number note downloadUrl } } }')->json('data.deliverables');
    $d4 = collect($list)->firstWhere('code', 'D4');
    expect($list)->toHaveCount(13)->and($d4['versions'])->toHaveCount(1)->and($d4['versions'][0]['note'])->toBe('first');
});

test('a wrong file type is refused through the api', function () {
    $team = teamWith($this->term, 2);
    $this->actingAs($team->activeMembers()->first()->user);

    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "D4", file: $f) { number } }', UploadedFile::fake()->createWithContent('a.docx', 'x'))
        ->assertJsonPath('errors.0.message', 'D4 accepts PDF files only.');
});

test('the journal is read and written through the api', function () {
    $team = teamWith($this->term, 2);
    $this->actingAs($team->activeMembers()->first()->user);
    $monday = now()->startOfWeek()->toDateString();

    gql('mutation($w: Date!) { saveJournal(weekOf: $w, body: "Built the schema and tests.", hours: 5.5) { weekOf hours locked } }', ['w' => $monday])
        ->assertJsonPath('data.saveJournal.weekOf', $monday)->assertJsonPath('data.saveJournal.hours', 5.5);

    gql('{ journal { entries { body } weeks } }')->assertJsonCount(1, 'data.journal.entries')->assertJsonCount(4, 'data.journal.weeks');
    gql('mutation { saveJournal(weekOf: "2000-01-03", body: "Way too long ago for this.", hours: 1) { id } }')
        ->assertJsonPath('errors.0.message', 'You can write an entry for this week or the 3 weeks before it.');
});

test('chat works through the api and keeps its access rules', function () {
    $team = teamWith($this->term, 2);
    [$a, $b] = $team->activeMembers()->with('user')->get()->pluck('user')->all();
    $adviser = User::factory()->faculty()->create();
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($team)->id, 'user_id' => $adviser->id, 'type' => 'adviser']);

    $this->actingAs($a);
    $chat = gql('{ conversations { id title group unread } }')->assertJsonPath('data.conversations.0.title', $team->alias)->json('data.conversations.0.id');

    gql('mutation($c: ID!) { sendMessage(conversationId: $c, body: "Meeting at 3") { body author userId } }', ['c' => $chat])
        ->assertJsonPath('data.sendMessage.body', 'Meeting at 3');

    $this->actingAs($b);
    gql('{ unreadMessages }')->assertJsonPath('data.unreadMessages', 1);
    gql('query($c: ID!) { messages(conversationId: $c) { body author } }', ['c' => $chat])->assertJsonPath('data.messages.0.author', $a->name);
    gql('{ unreadMessages }')->assertJsonPath('data.unreadMessages', 0);

    $this->actingAs($adviser);
    gql('query($c: ID!) { messages(conversationId: $c) { body } }', ['c' => $chat])->assertJsonPath('data.messages.0.body', 'Meeting at 3');

    $outsider = teamWith($this->term, 1)->activeMembers()->first()->user;
    $this->actingAs($outsider);
    gql('query($c: ID!) { messages(conversationId: $c) { body } }', ['c' => $chat])->assertJsonPath('errors.0.message', 'You are not part of this chat.');
    gql('mutation($u: ID!) { startDirectChat(userId: $u) { id } }', ['u' => $a->id])->assertJsonPath('errors.0.message', 'You can only message your teammates and your adviser.');
});

test('a team created while the system defense term is picked belongs to that term, so staff there can see it', function () {
    $sys = Term::create(['school_year' => '2026-2027', 'semester' => 1, 'track' => 'system', 'label' => 'AY 2026–2027 • Term 1', 'is_current' => true]);
    $this->actingAs($this->student)->withSession(['viewing_term_id' => $sys->id]);

    gql('mutation { createTeam(alias: "Water Refilling", role: "pm") { alias } }')->assertJsonPath('data.createTeam.alias', 'Water Refilling');
    expect(Team::where('alias', 'Water Refilling')->first()->term_id)->toBe($sys->id);

    gql('{ team { alias } }')->assertJsonPath('data.team.alias', 'Water Refilling');

    $coordinator = User::factory()->coordinator()->create();
    $this->actingAs($coordinator)->withSession(['viewing_term_id' => $sys->id])->get('/projects')->assertOk()->assertSee('Water Refilling');
});
