<?php

use App\Models\Consultation;
use App\Models\Defense;
use App\Models\Document;
use App\Models\Event;
use App\Models\Journal;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\ConsultationService;
use App\Services\PanelService;
use App\Services\ProjectService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-11-30 02:00:00');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->members = $this->team->activeMembers()->with('user')->get();
    $this->lead = $this->members[0]->user;
    $this->mate = $this->members[1]->user;
    $this->coordinator = User::factory()->coordinator()->create(['name' => 'Cora']);
    // The factories above create events too; start each test with a clean bell.
    DB::table('notifications')->delete();
});

afterEach(fn () => Carbon::setTestNow());

function titles(User $user): array
{
    return $user->fresh()->notifications()->get()->pluck('data.title')->all();
}

test('a submitted proposal tells the adviser, and not the student who submitted it', function () {
    Event::record('project.submitted', $this->project, $this->lead, null, ['status' => 'proposed']);

    expect(titles($this->adviser))->toBe(['Proposal submitted'])->and(titles($this->lead))->toBe([])->and(titles($this->mate))->toBe([]);
    $n = $this->adviser->notifications()->first()->data;
    expect($n['body'])->toContain('Team '.$this->team->alias)->and($n['url'])->toContain('/projects/'.$this->team->id)->and($n['icon'])->toBe('rule');
});

test('the adviser approving or sending back tells every team member', function () {
    Event::record('project.approved', $this->project, $this->adviser, null, ['status' => 'approved']);
    Event::record('project.revision_requested', $this->project, $this->adviser, null, ['status' => 'draft', 'note' => 'Narrow the scope to one partner site.']);

    foreach ([$this->lead, $this->mate, $this->members[2]->user] as $student) {
        expect(titles($student))->toContain('Your proposal was approved')->toContain('Your adviser asked for changes');
    }
    expect($this->lead->notifications()->get()->firstWhere('data.title', 'Your adviser asked for changes')->data['body'])->toContain('Narrow the scope');
    expect(titles($this->adviser))->toBe([]);
});

test('assigning an adviser tells the adviser and the team', function () {
    $new = User::factory()->faculty()->create(['name' => 'Prof New']);
    Event::record('project.adviser_chosen', $this->project, $this->coordinator, null, ['adviser_id' => $new->id]);

    expect(titles($new))->toBe(['You are now an adviser'])->and(titles($this->lead))->toBe(['Your adviser was set']);
    expect($this->lead->notifications()->first()->data['body'])->toContain('Prof New')->and(titles($this->coordinator))->toBe([]);
});

test('files and comments reach the other side', function () {
    $doc = Document::create(['project_id' => $this->project->id, 'deliverable' => 'D4']);
    Event::record('document.uploaded', $doc, $this->lead, null, ['deliverable' => 'D4', 'version' => 2]);
    expect(titles($this->adviser))->toBe(['New file from Team '.$this->team->alias]);

    Event::record('comment.added', $doc, $this->adviser, null, ['deliverable' => 'D4', 'version' => 2]);
    expect(titles($this->mate))->toBe(['New review comment'])->and(titles($this->lead))->toBe(['New review comment']);

    Event::record('comment.replied', $doc, $this->lead, null, ['deliverable' => 'D4', 'version' => 2]);
    expect(titles($this->adviser))->toContain('Team '.$this->team->alias.' replied');

    Event::record('document.revision_requested', $doc, $this->adviser, null, ['deliverable' => 'D4']);
    Event::record('document.approved', $doc, $this->adviser, null, ['deliverable' => 'D4']);
    expect(titles($this->lead))->toContain('Changes requested')->toContain('Deliverable approved');
});

test('scheduling a defense and seating a panelist notify the right people', function () {
    $panelist = User::factory()->faculty()->create(['name' => 'Prof Panel']);
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(5)->setTime(9, 0), 'venue' => 'Hall B']);
    app(PanelService::class)->assign($defense, $panelist, 'chair', $this->coordinator);

    expect(titles($panelist))->toBe(['You were added to a panel']);
    expect($panelist->notifications()->first()->data['body'])->toContain('Chair')->and($panelist->notifications()->first()->data['url'])->toContain('/evaluations/'.$defense->id);

    Event::record('defense.scheduled', $defense, $this->coordinator, null, ['team' => $this->team->alias]);
    expect(titles($this->lead))->toBe(['Defense scheduled'])->and(titles($this->adviser))->toBe(['Defense scheduled'])->and(titles($panelist))->toContain('Defense scheduled');
    expect($this->lead->notifications()->first()->data['body'])->toContain('Hall B');

    Event::record('defense.updated', $defense, $this->coordinator, null, ['venue' => 'Hall C']);
    expect(titles($this->mate))->toContain('Defense changed');

    app(PanelService::class)->remove($defense->panel()->first(), $this->coordinator);
    expect(titles($panelist))->toContain('You were removed from a panel');

    Event::record('evaluation.issued', $defense, $panelist, null, ['kind' => 'final']);
    expect(titles($this->lead))->toContain('Your defense result is out')->and(titles($this->adviser))->toContain('Verdict issued');
});

test('a team running a consultation tells the adviser when it starts and ends', function () {
    $this->actingAs($this->lead)->post('/student/consultations/start', ['topic' => 'Chapter 3']);
    expect(titles($this->adviser))->toBe(['Consultation started']);

    Carbon::setTestNow('2026-11-30 02:45:00');
    $this->actingAs($this->lead)->post('/student/consultations/'.Consultation::first()->id.'/end');

    expect(titles($this->adviser))->toContain('Consultation finished');
    expect($this->adviser->notifications()->first()->data['body'])->toContain('45 min')->and(titles($this->lead))->toBe([]);

    app(ConsultationService::class)->log($this->project, $this->adviser, '2026-11-20', 'Checked the outline.', []);
    expect(titles($this->mate))->toBe(['Consultation logged']);
});

test('an acknowledged journal entry tells its author', function () {
    $journal = Journal::create(['team_member_id' => $this->members[1]->id, 'week_of' => '2026-11-23', 'body' => 'Worked on chapter 3.', 'hours' => 4]);
    Event::record('journal.acknowledged', $journal, $this->adviser, null, ['week_of' => '2026-11-23']);

    expect(titles($this->mate))->toBe(['Your journal was read'])->and(titles($this->lead))->toBe([]);
});

test('a new teammate is announced to the team but not to themselves', function () {
    $joiner = User::factory()->student()->create(['name' => 'Newbie']);
    Event::record('team.joined', $this->team, $joiner, null, ['role' => 'dev']);

    expect(titles($this->lead))->toBe(['New teammate'])->and(titles($joiner))->toBe([]);
});

test('events that concern nobody, or are broken, never fail the action', function () {
    Event::record('criteria.added', $this->coordinator, $this->coordinator, null, []);
    Event::record('project.submitted', $this->coordinator, $this->lead, null, []);   // subject is not a project

    expect(DB::table('notifications')->count())->toBe(0);
});

test('the feed gives the unread count and the latest, newest first', function () {
    Event::record('project.approved', $this->project, $this->adviser, null, []);
    Carbon::setTestNow('2026-11-30 03:00:00');
    Event::record('project.revision_requested', $this->project, $this->adviser, null, ['note' => 'x']);

    $feed = $this->actingAs($this->lead)->getJson('/notifications/feed')->assertOk()->json();
    expect($feed['unread'])->toBe(2)->and($feed['items'])->toHaveCount(2)->and($feed['items'][0]['title'])->toBe('Your adviser asked for changes')
        ->and($feed['items'][0]['read'])->toBeFalse()->and($feed['items'][0]['href'])->toContain('/notifications/');
    $this->getJson('/notifications/feed')->assertOk();
    auth()->logout();
    $this->getJson('/notifications/feed')->assertUnauthorized();
});

test('opening one marks it read and goes where it points', function () {
    Event::record('project.approved', $this->project, $this->adviser, null, []);
    $n = $this->lead->notifications()->first();

    $this->actingAs($this->lead)->get("/notifications/{$n->id}/open")->assertRedirect(route('student.project.show'));

    expect($n->fresh()->read_at)->not->toBeNull()->and($this->lead->unreadNotifications()->count())->toBe(0);
});

test('only the owner can open a notification, and an outside address is never followed', function () {
    Event::record('project.approved', $this->project, $this->adviser, null, []);
    $n = $this->lead->notifications()->first();

    $this->actingAs($this->mate)->get("/notifications/{$n->id}/open")->assertNotFound();
    expect($n->fresh()->read_at)->toBeNull();

    $this->lead->notify(new AppNotification('Odd', 'Odd', 'https://evil.example/phish', 'warning'));
    $odd = $this->lead->notifications()->get()->firstWhere('data.title', 'Odd');
    $this->actingAs($this->lead)->get("/notifications/{$odd->id}/open")->assertRedirect(route('dashboard'));
});

test('mark all as read clears the count for the person only', function () {
    Event::record('project.approved', $this->project, $this->adviser, null, []);

    $this->actingAs($this->lead)->postJson('/notifications/read-all')->assertOk()->assertJson(['unread' => 0]);

    expect($this->lead->unreadNotifications()->count())->toBe(0)->and($this->mate->unreadNotifications()->count())->toBe(1);
});

test('the bell shows the unread count, and the page lists them with an unread filter', function () {
    Event::record('project.approved', $this->project, $this->adviser, null, []);
    Event::record('project.revision_requested', $this->project, $this->adviser, null, []);
    $this->lead->notifications()->first()->markAsRead();

    $this->actingAs($this->lead)->get('/student')->assertSee('Notifications', false)->assertSee('unread: 1', false)->assertSee('See all notifications');
    $this->actingAs($this->lead)->get('/notifications')->assertOk()->assertSee('1 unread')->assertSee('Your proposal was approved')->assertSee('Your adviser asked for changes');
    $this->actingAs($this->lead)->get('/notifications?show=unread')->assertOk()->assertSee('Show all');

    $empty = User::factory()->student()->create();
    $this->actingAs($empty)->get('/notifications')->assertSee('No notifications yet.');
});

test('a guest cannot see notifications', function () {
    $this->get('/notifications')->assertRedirect('/login');
});
