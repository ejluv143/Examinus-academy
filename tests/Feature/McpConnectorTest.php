<?php

use App\Mcp\ExaminusServer;
use App\Mcp\Tools\AddReviewCommentTool;
use App\Mcp\Tools\ListCommentsTool;
use App\Mcp\Tools\MyTeamsTool;
use App\Mcp\Tools\ReadManuscriptTool;
use App\Mcp\Tools\TeamOverviewTool;
use App\Models\Comment;
use App\Models\Defense;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\McpToken;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\PanelService;
use App\Services\ProjectService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\PendingTestResponse;
use Livewire\Volt\Volt;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->other = teamWith($this->term, 2);
    $this->adviser = User::factory()->faculty()->create();
    $this->coordinator = User::factory()->coordinator()->create();
    $project = app(ProjectService::class)->forTeam($this->team);
    ProjectStaff::create(['project_id' => $project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);

    $pdf = tmpPdf('The scope of the capstone tracking system is described here for the reviewers to read carefully.');
    Storage::disk('local')->put('x/m.pdf', $pdf);
    $doc = Document::create(['project_id' => $project->id, 'deliverable' => 'D4']);
    $this->version = DocumentVersion::create(['document_id' => $doc->id, 'number' => 1, 'path' => 'x/m.pdf', 'original_name' => 'm.pdf', 'mime' => 'application/pdf', 'size' => strlen($pdf), 'sha256' => hash('sha256', $pdf), 'uploaded_by' => $this->team->activeMembers()->first()->user->id]);

    $otherDoc = Document::create(['project_id' => app(ProjectService::class)->forTeam($this->other)->id, 'deliverable' => 'D4']);
    $this->otherVersion = DocumentVersion::create(['document_id' => $otherDoc->id, 'number' => 1, 'path' => 'x/m.pdf', 'original_name' => 'o.pdf', 'mime' => 'application/pdf', 'size' => 1, 'sha256' => str_repeat('b', 64), 'uploaded_by' => $this->other->activeMembers()->first()->user->id]);
});

function mcp(User $u): PendingTestResponse
{
    return ExaminusServer::actingAs($u);
}

test('the server offers exactly the five tools', function () {
    mcp($this->adviser)->tools()->assertRegistered([MyTeamsTool::class, TeamOverviewTool::class, ReadManuscriptTool::class, ListCommentsTool::class, AddReviewCommentTool::class]);
});

test('the tools carry plain names Claude can call', function () {
    foreach (['my_teams' => MyTeamsTool::class, 'team_overview' => TeamOverviewTool::class, 'read_manuscript' => ReadManuscriptTool::class, 'list_comments' => ListCommentsTool::class, 'add_review_comment' => AddReviewCommentTool::class] as $name => $class) {
        expect((new $class)->name())->toBe($name);
    }
});

test('an adviser sees only their own teams', function () {
    mcp($this->adviser)->tool(MyTeamsTool::class)->assertOk()->assertSee($this->team->alias)->assertDontSee($this->other->alias);
});

test('only faculty may use the connector, students and coordinators are refused', function () {
    mcp($this->coordinator)->tool(MyTeamsTool::class)->assertHasErrors(['for faculty']);
    mcp($this->team->activeMembers()->first()->user)->tool(MyTeamsTool::class)->assertHasErrors(['for faculty']);
});

test('a team you do not advise looks like it does not exist', function () {
    mcp($this->adviser)->tool(TeamOverviewTool::class, ['team' => $this->other->alias])->assertHasErrors(['among your teams']);
    mcp($this->adviser)->tool(ReadManuscriptTool::class, ['version_id' => $this->otherVersion->id])->assertHasErrors(['among your teams']);
    mcp($this->adviser)->tool(AddReviewCommentTool::class, ['version_id' => $this->otherVersion->id, 'comment' => 'x'])->assertHasErrors(['among your teams']);
    expect(Comment::count())->toBe(0);
});

test('overview, reading and listing work on an advised team', function () {
    mcp($this->adviser)->tool(TeamOverviewTool::class, ['team' => $this->team->alias])->assertOk()->assertSee(['D4', 'version id '.$this->version->id]);
    mcp($this->adviser)->tool(ReadManuscriptTool::class, ['version_id' => $this->version->id])->assertOk()->assertSee(['[Page 1]', 'scope of the capstone tracking system']);
    mcp($this->adviser)->tool(ListCommentsTool::class, ['version_id' => $this->version->id])->assertOk()->assertSee('No comments yet.');
});

test('posting goes through the review service and is audited under the teacher', function () {
    mcp($this->adviser)->tool(AddReviewCommentTool::class, ['version_id' => $this->version->id, 'comment' => 'Define the scope.', 'page' => 1])->assertOk()->assertSee('Posted comment');

    $c = Comment::first();
    expect($c->author_id)->toBe($this->adviser->id)->and($c->page)->toBe(1)->and($c->body)->toBe('Define the scope.');
    expect(Event::where('type', 'comment.added')->where('actor_id', $this->adviser->id)->exists())->toBeTrue();
    mcp($this->adviser)->tool(AddReviewCommentTool::class, ['version_id' => $this->version->id, 'comment' => '   '])->assertHasErrors(['Write a comment']);
});

test('a panelist can read and comment on the team they sit on, and no other', function () {
    $panelist = User::factory()->faculty()->create();
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'proposal', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall A']);
    app(PanelService::class)->assign($defense, $panelist, 'member', $this->coordinator);

    mcp($panelist)->tool(MyTeamsTool::class)->assertSee($this->team->alias)->assertDontSee($this->other->alias);
    mcp($panelist)->tool(AddReviewCommentTool::class, ['version_id' => $this->version->id, 'comment' => 'Panel note.'])->assertOk();
    mcp($panelist)->tool(ReadManuscriptTool::class, ['version_id' => $this->otherVersion->id])->assertHasErrors(['among your teams']);
});

test('the local door identifies the teacher by a personal token, stored only as a hash', function () {
    [$record, $plain] = McpToken::issue($this->adviser, 'My Claude');

    expect($plain)->toStartWith('exm_')->and(DB::table('mcp_tokens')->value('token_hash'))->not->toContain($plain)
        ->and(McpToken::userFor($plain)?->id)->toBe($this->adviser->id)
        ->and($record->fresh()->last_used_at)->not->toBeNull()
        ->and(McpToken::userFor('exm_wrong'))->toBeNull()->and(McpToken::userFor(null))->toBeNull();

    putenv('EXAMINUS_MCP_TOKEN='.$plain);
    ExaminusServer::tool(MyTeamsTool::class)->assertOk()->assertSee($this->team->alias);
    putenv('EXAMINUS_MCP_TOKEN');
    ExaminusServer::tool(MyTeamsTool::class)->assertHasErrors(['Not signed in']);
});

test('settings let a teacher create, see once, and revoke tokens, only for faculty', function () {
    $this->actingAs($this->adviser)->get('/settings')->assertOk()->assertSeeVolt('profile.mcp-access-form');
    $this->actingAs($this->team->activeMembers()->first()->user)->get('/settings')->assertDontSeeVolt('profile.mcp-access-form');

    $this->actingAs($this->adviser);
    $c = Volt::test('profile.mcp-access-form')->set('name', 'Laptop')->call('create')->assertHasNoErrors();
    expect($c->get('plain'))->toStartWith('exm_')->and(McpToken::count())->toBe(1);
    $c->assertSee('Gemini CLI')->assertSee('OpenAI Codex')->assertSee('.codex/config.toml')->assertSee('[mcp_servers.examinus]', false)->assertSee('~/.gemini/settings.json');

    $other = McpToken::issue(User::factory()->faculty()->create(), 'theirs')[0];
    $c->call('revoke', $other->id);                       // someone else's token is untouched
    expect(McpToken::count())->toBe(2);
    $c->call('revoke', McpToken::where('name', 'Laptop')->value('id'));
    expect(McpToken::count())->toBe(1);
});
