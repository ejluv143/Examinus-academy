<?php

use App\Models\Event;
use App\Models\Journal;
use App\Models\User;
use App\Services\JournalService;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 2);
    $this->member = $this->team->activeMembers()->first();
    $this->user = $this->member->user;
    $this->monday = app(JournalService::class)->weekStart(now())->toDateString();
});

test('a student with no team is sent to create one', function () {
    $this->actingAs(User::factory()->create())->get(route('student.journal.index'))->assertRedirect(route('student.team.show'));
});

const SAVE = 'mutation($w: Date!, $b: String!, $h: Float!) { saveJournal(weekOf: $w, body: $b, hours: $h) { id weekOf hours locked } }';

function saveEntry(string $week, array $over = []): TestResponse
{
    $e = array_merge(['week_of' => $week, 'body' => 'Wrote the data model and tests.', 'hours' => 6.5], $over);

    return gql(SAVE, ['w' => $e['week_of'], 'b' => $e['body'], 'h' => $e['hours']]);
}

test('the journal page loads its entries through the api', function () {
    $this->actingAs($this->user)->get(route('student.journal.index'))->assertOk()->assertSee('Progress Journal')->assertSee('journalApp()', false);
    gql('{ journal { entries { id } weeks } }')->assertJsonCount(0, 'data.journal.entries')->assertJsonCount(4, 'data.journal.weeks');
});

test('a member writes this weeks entry and it is audited', function () {
    $this->actingAs($this->user);
    saveEntry($this->monday)->assertJsonPath('data.saveJournal.weekOf', $this->monday)->assertJsonPath('data.saveJournal.hours', 6.5);

    $journal = Journal::sole();
    expect($journal->team_member_id)->toBe($this->member->id)->and($journal->hours)->toBe(6.5);
    expect(Event::where('type', 'journal.written')->count())->toBe(1);
    gql('{ journal { entries { body } } }')->assertJsonPath('data.journal.entries.0.body', 'Wrote the data model and tests.');
});

test('a date in the middle of the week counts as that weeks Monday', function () {
    $this->actingAs($this->user);
    saveEntry(app(JournalService::class)->weekStart(now())->addDays(2)->toDateString());

    expect(Journal::sole()->week_of->toDateString())->toBe($this->monday);
});

test('writing the same week again edits the entry', function () {
    $this->actingAs($this->user);
    saveEntry($this->monday);
    saveEntry($this->monday, ['body' => 'Changed my mind about the plan.', 'hours' => 8]);

    expect(Journal::count())->toBe(1)->and(Journal::sole()->body)->toBe('Changed my mind about the plan.');
    expect(Event::where('type', 'journal.updated')->count())->toBe(1);
});

test('an acknowledged entry is locked', function () {
    $this->actingAs($this->user);
    saveEntry($this->monday);
    Journal::sole()->update(['adviser_ack_at' => now()]);

    saveEntry($this->monday, ['body' => 'Sneaky change to the entry.'])->assertJsonPath('errors.0.message', 'Your adviser already acknowledged this entry, so it can no longer be changed.');

    expect(Journal::sole()->body)->toBe('Wrote the data model and tests.');
    gql('{ journal { entries { locked } } }')->assertJsonPath('data.journal.entries.0.locked', true);
});

test('weeks in the future or too far back are refused', function () {
    $this->actingAs($this->user);
    saveEntry(now()->addWeeks(2)->toDateString())->assertJsonPath('errors.0.message', 'You can write an entry for this week or the 3 weeks before it.');
    saveEntry(now()->subWeeks(10)->toDateString())->assertJsonPath('errors.0.message', 'You can write an entry for this week or the 3 weeks before it.');

    expect(Journal::count())->toBe(0);
});

test('the entry is validated', function () {
    $this->actingAs($this->user);

    expect(saveEntry($this->monday, ['body' => 'short'])->json('errors.0.message'))->toContain('Validation failed');
    expect(saveEntry($this->monday, ['hours' => 200])->json('errors.0.message'))->toContain('Validation failed');
});

test('journals are individual: teammates do not see each other', function () {
    $this->actingAs($this->user);
    saveEntry($this->monday);
    $mate = $this->team->activeMembers()->where('user_id', '!=', $this->user->id)->first()->user;

    $this->actingAs($mate);
    gql('{ journal { entries { body } } }')->assertJsonCount(0, 'data.journal.entries');
    saveEntry($this->monday, ['body' => 'My own different entry.']);

    expect(Journal::count())->toBe(2);
});
