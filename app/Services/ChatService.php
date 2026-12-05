<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\RuleViolation;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Chat for students and advisers, limited to people who work together:
 * a group chat per team (its members and its adviser) and direct chats between those same people.
 */
class ChatService
{
    /** "Nothing read yet": the all-zero UUID sorts before every message id. */
    private const NONE = '00000000-0000-0000-0000-000000000000';

    public function canChat(User $user): bool
    {
        return $user->hasRole(UserRole::Student, UserRole::Faculty);
    }

    /** Teams this user belongs to (student) or advises (faculty) in the current term. @return Collection<int, Team> */
    public function teamsFor(User $user): Collection
    {
        $term = Term::current();
        if (! $term) {
            return collect();
        }

        $teams = Team::query()->where('term_id', $term->id);

        if ($user->isStudent()) {
            $teams->whereHas('members', fn ($q) => $q->where('user_id', $user->id)->whereNull('left_at'));
        } elseif ($user->hasRole(UserRole::Faculty)) {
            $teams->whereHas('project.staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'));
        } else {
            return collect();
        }

        return $teams->with(['activeMembers.user', 'project.staff.user'])->orderBy('alias')->get();
    }

    /** Everyone this user may start a direct chat with. @return Collection<int, User> */
    public function contacts(User $user): Collection
    {
        $people = collect();

        foreach ($this->teamsFor($user) as $team) {
            $people = $people->merge($team->activeMembers->pluck('user'));
            $people = $people->merge($team->project?->staff->where('type', 'adviser')->pluck('user') ?? []);
        }

        return $people->filter()->reject(fn (User $u) => $u->id === $user->id)->unique('id')->sortBy('name')->values();
    }

    /** Group chats and direct chats of this user, the team chats created on first use. @return Collection<int, Conversation> */
    public function conversationsFor(User $user): Collection
    {
        if (! $this->canChat($user)) {
            return collect();
        }

        foreach ($this->teamsFor($user) as $team) {
            Conversation::firstOrCreate(['team_id' => $team->id], ['type' => 'team']);
        }

        $teamIds = $this->teamsFor($user)->pluck('id');

        return Conversation::query()
            ->where(fn ($q) => $q->whereIn('team_id', $teamIds)->orWhere('user_low_id', $user->id)->orWhere('user_high_id', $user->id))
            ->with('team')
            ->get();
    }

    public function canAccess(User $user, Conversation $conversation): bool
    {
        if (! $this->canChat($user)) {
            return false;
        }

        if ($conversation->isDirect()) {
            return in_array($user->id, [$conversation->user_low_id, $conversation->user_high_id], true)
                && $this->contacts($user)->contains('id', $conversation->user_low_id === $user->id ? $conversation->user_high_id : $conversation->user_low_id);
        }

        return $this->teamsFor($user)->contains('id', $conversation->team_id);
    }

    public function startDirect(User $user, User $other): Conversation
    {
        if (! $this->canChat($user) || ! $this->contacts($user)->contains('id', $other->id)) {
            throw new RuleViolation('You can only message your teammates and your adviser.');
        }

        [$low, $high] = strcmp($user->id, $other->id) < 0 ? [$user->id, $other->id] : [$other->id, $user->id];

        return Conversation::firstOrCreate(['user_low_id' => $low, 'user_high_id' => $high], ['type' => 'direct']);
    }

    public function send(Conversation $conversation, User $user, string $body): Message
    {
        $body = trim($body);
        if ($body === '') {
            throw new RuleViolation('Write a message first.');
        }

        if (! $this->canAccess($user, $conversation)) {
            throw new RuleViolation('You are not part of this chat.');
        }

        return DB::transaction(function () use ($conversation, $user, $body) {
            $message = Message::create(['conversation_id' => $conversation->id, 'user_id' => $user->id, 'body' => $body]);
            $conversation->touch();
            $this->markRead($conversation, $user, $message->id);

            return $message;
        });
    }

    public function markRead(Conversation $conversation, User $user, ?string $upTo = null): void
    {
        $upTo ??= $conversation->messages()->max('id') ?? self::NONE;

        DB::table('conversation_reads')->upsert(
            [['conversation_id' => $conversation->id, 'user_id' => $user->id, 'last_read_message_id' => $upTo]],
            ['conversation_id', 'user_id'],
            ['last_read_message_id' => DB::raw('GREATEST(last_read_message_id, VALUES(last_read_message_id))')],
        );
    }

    /** Unread messages from other people in one conversation. */
    public function unreadIn(Conversation $conversation, User $user): int
    {
        $read = DB::table('conversation_reads')->where('conversation_id', $conversation->id)->where('user_id', $user->id)->value('last_read_message_id') ?? self::NONE;

        return $conversation->messages()->where('id', '>', $read)->where('user_id', '!=', $user->id)->count();
    }

    public function unreadTotal(User $user): int
    {
        return $this->conversationsFor($user)->sum(fn (Conversation $c) => $this->unreadIn($c, $user));
    }

    /**
     * Who is in a chat, for the header. A team chat is the team's students and its adviser, so anyone who joins the team
     * or is assigned as its adviser is in it from then on, and anyone who leaves is out.
     *
     * @return list<string> "Maria Santos", "Dr. Vance (adviser)"; the viewer is listed as "You" first
     */
    public function memberNames(Conversation $conversation, User $viewer): array
    {
        if ($conversation->isDirect()) {
            return ['You', $this->titleFor($conversation, $viewer)];
        }

        $team = $conversation->team()->with(['activeMembers.user', 'project.staff.user'])->first();
        $people = collect($team?->activeMembers->pluck('user') ?? [])->filter()
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name]);
        $advisers = collect($team?->project?->staff->where('type', 'adviser')->pluck('user') ?? [])->filter()
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name.' (adviser)']);

        $names = $people->merge($advisers)->unique('id');
        $me = $names->firstWhere('id', $viewer->id);

        return $names->reject(fn ($p) => $p['id'] === $viewer->id)->pluck('name')->prepend($me ? 'You' : null)->filter()->values()->all();
    }

    /** Name shown for a conversation from this user's side. */
    public function titleFor(Conversation $conversation, User $user): string
    {
        if (! $conversation->isDirect()) {
            return $conversation->team->alias;
        }

        return User::findOrFail($conversation->user_low_id === $user->id ? $conversation->user_high_id : $conversation->user_low_id)->name;
    }
}
