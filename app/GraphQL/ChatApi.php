<?php

namespace App\GraphQL;

use App\Exceptions\RuleViolation;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use GraphQL\Error\Error;

/** Resolvers for the chat. The access rules live in ChatService. */
class ChatApi
{
    public function __construct(private ChatService $chat) {}

    public function conversations(): array
    {
        return $this->chat->conversationsFor($this->user())->map(function (Conversation $c) {
            $user = $this->user();
            $last = $c->messages()->latest('id')->first();

            return [
                'id' => $c->id, 'title' => $this->chat->titleFor($c, $user), 'group' => ! $c->isDirect(),
                'preview' => $last ? ($last->user_id === $user->id ? 'You: ' : '').mb_strimwidth($last->body, 0, 60, '…') : 'No messages yet',
                'at' => $last?->created_at ?? $c->created_at, 'unread' => $this->chat->unreadIn($c, $user), 'members' => $this->chat->memberNames($c, $user),
            ];
        })->sortByDesc('at')->values()->all();
    }

    public function messages($root, array $args): array
    {
        $user = $this->user();
        $conversation = $this->conversation($args['conversationId'], $user);
        $after = (int) ($args['after'] ?? 0);

        $messages = $conversation->messages()->with('author:id,name')
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->orderByDesc('id')->limit(100)->get()->reverse()->values();

        $this->chat->markRead($conversation, $user);

        return $messages->map(fn (Message $m) => $this->present($m))->all();
    }

    public function contacts(): array
    {
        return $this->chat->contacts($this->user())->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'role' => $u->role->label()])->all();
    }

    public function unread(): int
    {
        return $this->chat->unreadTotal($this->user());
    }

    public function send($root, array $args): array
    {
        $user = $this->user();
        $conversation = $this->conversation($args['conversationId'], $user);

        try {
            return $this->present($this->chat->send($conversation, $user, $args['body'])->load('author:id,name'));
        } catch (RuleViolation $e) {
            throw new Error($e->getMessage(), previous: $e);
        }
    }

    public function startDirect($root, array $args): array
    {
        $user = $this->user();
        $other = User::find($args['userId']) ?? throw new Error('That person does not exist.');

        try {
            $conversation = $this->chat->startDirect($user, $other);
        } catch (RuleViolation $e) {
            throw new Error($e->getMessage(), previous: $e);
        }

        return ['id' => $conversation->id, 'title' => $other->name, 'group' => false, 'preview' => 'No messages yet', 'at' => $conversation->created_at, 'unread' => 0, 'members' => $this->chat->memberNames($conversation, $user)];
    }

    private function user(): User
    {
        $user = auth()->user() ?? throw new Error('Sign in first.');

        return $this->chat->canChat($user) && $user->hasVerifiedEmail() ? $user : throw new Error('Chat is for students and advisers.');
    }

    private function conversation(int|string $id, User $user): Conversation
    {
        $conversation = Conversation::find($id);

        return $conversation && $this->chat->canAccess($user, $conversation) ? $conversation : throw new Error('You are not part of this chat.');
    }

    private function present(Message $m): array
    {
        return ['id' => $m->id, 'userId' => $m->user_id, 'author' => $m->author->name, 'body' => $m->body, 'at' => $m->created_at];
    }
}
