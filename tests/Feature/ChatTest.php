<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ChatService;
use App\Services\ProjectService;

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    [$this->a, $this->b, $this->c] = $this->team->activeMembers()->with('user')->get()->pluck('user')->all();
    $this->adviser = User::factory()->faculty()->create();
    $project = app(ProjectService::class)->forTeam($this->team);
    ProjectStaff::create(['project_id' => $project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->team_chat = fn () => Conversation::where('team_id', $this->team->id)->firstOrFail();
});

test('the top bar has a chat button and no search box', function () {
    $this->actingAs($this->a)->get(route('student.dashboard'))
        ->assertOk()->assertSee('aria-label="Messages"', false)->assertDontSee('Search projects, student IDs');
});

test('coordinators have no chat', function () {
    $coordinator = User::factory()->create(['role' => 'coordinator']);

    $this->actingAs($coordinator)->get(route('chat.index'))->assertForbidden();
    $this->actingAs($coordinator)->get(route('dashboard'))->assertDontSee('aria-label="Messages"', false);
});

const CONVS = '{ conversations { id title group unread preview } }';
const SEND = 'mutation($c: ID!, $b: String!) { sendMessage(conversationId: $c, body: $b) { id body author } }';
const READ = 'query($c: ID!, $a: ID) { messages(conversationId: $c, after: $a) { id body author } }';

test('each team gets a group chat that members and the adviser see', function () {
    foreach ([$this->a, $this->adviser] as $user) {
        $this->actingAs($user);
        gql(CONVS)->assertJsonPath('data.conversations.0.title', $this->team->alias)->assertJsonPath('data.conversations.0.group', true);
    }
    expect(Conversation::count())->toBe(1);
});

test('a member sends a message and the team and adviser read it', function () {
    $this->actingAs($this->a);
    gql(CONVS);
    $chat = ($this->team_chat)()->id;

    gql(SEND, ['c' => $chat, 'b' => '  Meeting at 3pm  '])->assertJsonPath('data.sendMessage.body', 'Meeting at 3pm');

    foreach ([$this->b, $this->adviser] as $reader) {
        $this->actingAs($reader);
        gql(READ, ['c' => $chat])->assertJsonPath('data.messages.0.body', 'Meeting at 3pm')->assertJsonPath('data.messages.0.author', $this->a->name);
    }
});

test('people outside the team cannot read or write its chat', function () {
    $this->actingAs($this->a);
    gql(CONVS);
    $chat = ($this->team_chat)()->id;
    $outsider = teamWith($this->term, 1)->activeMembers()->first()->user;
    $otherAdviser = User::factory()->faculty()->create();

    foreach ([$outsider, $otherAdviser] as $user) {
        $this->actingAs($user);
        gql(READ, ['c' => $chat])->assertJsonPath('errors.0.message', 'You are not part of this chat.');
        gql(SEND, ['c' => $chat, 'b' => 'hi'])->assertJsonPath('errors.0.message', 'You are not part of this chat.');
    }
    expect(Message::count())->toBe(0);
});

test('a member who left the team loses the chat', function () {
    $this->actingAs($this->a);
    gql(CONVS);
    $chat = ($this->team_chat)()->id;
    $this->team->activeMembers()->where('user_id', $this->c->id)->update(['left_at' => now()]);

    $this->actingAs($this->c);
    gql(READ, ['c' => $chat])->assertJsonPath('errors.0.message', 'You are not part of this chat.');
});

test('messages are validated', function () {
    $this->actingAs($this->a);
    gql(CONVS);
    $chat = ($this->team_chat)()->id;

    // The web middleware trims blanks to null, so a blank message never reaches the service.
    expect(gql(SEND, ['c' => $chat, 'b' => '   '])->json('errors.0.message'))->toContain('must not be null');
    expect(gql(SEND, ['c' => $chat, 'b' => str_repeat('x', 2001)])->json('errors.0.message'))->toContain('Validation failed');
});

test('unread counts go up for others and clear when read', function () {
    $this->actingAs($this->a);
    gql(CONVS);
    $chat = ($this->team_chat)()->id;
    gql(SEND, ['c' => $chat, 'b' => 'one']);
    gql(SEND, ['c' => $chat, 'b' => 'two']);

    gql('{ unreadMessages }')->assertJsonPath('data.unreadMessages', 0);
    $this->actingAs($this->b);
    gql(CONVS)->assertJsonPath('data.conversations.0.unread', 2);
    gql('{ unreadMessages }')->assertJsonPath('data.unreadMessages', 2);

    gql(READ, ['c' => $chat]);
    gql('{ unreadMessages }')->assertJsonPath('data.unreadMessages', 0);
});

test('reading with after returns only newer messages', function () {
    $this->actingAs($this->a);
    gql(CONVS);
    $chat = ($this->team_chat)()->id;
    $first = gql(SEND, ['c' => $chat, 'b' => 'one'])->json('data.sendMessage.id');
    gql(SEND, ['c' => $chat, 'b' => 'two']);

    $this->actingAs($this->b);
    gql(READ, ['c' => $chat, 'a' => $first])->assertJsonCount(1, 'data.messages')->assertJsonPath('data.messages.0.body', 'two');
});

test('direct chats work between teammates and with the adviser, one chat per pair', function () {
    $start = 'mutation($u: ID!) { startDirectChat(userId: $u) { id title group } }';

    $this->actingAs($this->a);
    $first = gql($start, ['u' => $this->b->id])->assertJsonPath('data.startDirectChat.title', $this->b->name)->json('data.startDirectChat.id');
    $this->actingAs($this->b);
    gql($start, ['u' => $this->a->id])->assertJsonPath('data.startDirectChat.id', $first);
    $this->actingAs($this->adviser);
    gql($start, ['u' => $this->a->id])->assertJsonPath('data.startDirectChat.title', $this->a->name);

    expect(Conversation::where('type', 'direct')->count())->toBe(2);

    $this->actingAs($this->a);
    gql(SEND, ['c' => $first, 'b' => 'psst']);
    $this->actingAs($this->b);
    gql(CONVS)->assertJsonFragment(['title' => $this->a->name, 'group' => false]);
    $this->actingAs($this->c);
    gql(READ, ['c' => $first])->assertJsonPath('errors.0.message', 'You are not part of this chat.');
});

test('direct chats are refused with strangers', function () {
    $stranger = teamWith($this->term, 1)->activeMembers()->first()->user;
    $otherAdviser = User::factory()->faculty()->create();
    $start = 'mutation($u: ID!) { startDirectChat(userId: $u) { id } }';

    $this->actingAs($this->a);
    gql($start, ['u' => $stranger->id])->assertJsonPath('errors.0.message', 'You can only message your teammates and your adviser.');
    gql($start, ['u' => $otherAdviser->id])->assertJsonPath('errors.0.message', 'You can only message your teammates and your adviser.');
    expect(app(ChatService::class)->contacts($this->a)->pluck('id')->sort()->values()->all())
        ->toBe(collect([$this->b->id, $this->c->id, $this->adviser->id])->sort()->values()->all());
});

test('the chat page renders for students and advisers', function () {
    foreach ([$this->a, $this->adviser] as $user) {
        $this->actingAs($user)->get(route('chat.index'))->assertOk()->assertSee('Chats');
    }
});
