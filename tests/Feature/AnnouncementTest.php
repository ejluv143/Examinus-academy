<?php

use App\Models\Announcement;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function postAnnouncement(User $by, array $over = [])
{
    return test()->actingAs($by)->post(route('announcements.store'), $over + ['title' => 'Defense dates', 'body' => "Check the schedule.\nThanks.", 'audience' => 'everyone']);
}

test('a coordinator posts an announcement, it is logged, and the audience is notified once', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = User::factory()->student()->create();
    $faculty = User::factory()->faculty()->create();
    $gone = User::factory()->student()->create(['deactivated_at' => now()]);
    $boss = User::factory()->superAdmin()->create();

    postAnnouncement($coordinator)->assertRedirect(route('announcements.index'))->assertSessionHas('status');

    expect(Announcement::count())->toBe(1)
        ->and(Event::where('type', 'announcement.posted')->count())->toBe(1);
    expect($student->notifications()->count())->toBe(1)
        ->and($faculty->notifications()->count())->toBe(1)
        ->and($gone->notifications()->count())->toBe(0)
        ->and($boss->notifications()->count())->toBe(0)
        ->and($coordinator->notifications()->count())->toBe(0);
});

test('an announcement for students reaches students only', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = User::factory()->student()->create();
    $faculty = User::factory()->faculty()->create();

    postAnnouncement($coordinator, ['audience' => 'students']);

    expect($student->notifications()->count())->toBe(1)->and($faculty->notifications()->count())->toBe(0);
});

test('dashboards show what is meant for the person, and not expired or other-audience notices', function () {
    $coordinator = User::factory()->coordinator()->create();
    Announcement::create(['title' => 'For all hands', 'body' => 'x', 'audience' => 'everyone', 'created_by' => $coordinator->id]);
    Announcement::create(['title' => 'Students only', 'body' => 'x', 'audience' => 'students', 'created_by' => $coordinator->id]);
    Announcement::create(['title' => 'Faculty only', 'body' => 'x', 'audience' => 'faculty', 'created_by' => $coordinator->id]);
    Announcement::create(['title' => 'Old news', 'body' => 'x', 'audience' => 'everyone', 'expires_on' => now()->subDay()->toDateString(), 'created_by' => $coordinator->id]);

    $this->actingAs(User::factory()->student()->create())->get(route('student.dashboard'))->assertOk()
        ->assertSee('For all hands')->assertSee('Students only')->assertDontSee('Faculty only')->assertDontSee('Old news');

    $this->actingAs(User::factory()->faculty()->create())->get(route('dashboard'))->assertOk()
        ->assertSee('For all hands')->assertSee('Faculty only')->assertDontSee('Students only')->assertDontSee('Old news');
});

test('a coordinator can edit and delete, and editing does not notify again', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = User::factory()->student()->create();
    postAnnouncement($coordinator);
    $a = Announcement::first();

    $this->actingAs($coordinator)->get(route('announcements.index', ['edit' => $a->id]))->assertOk()->assertSee('Edit announcement');
    $this->actingAs($coordinator)->put(route('announcements.update', $a), ['title' => 'Defense dates (moved)', 'body' => 'New room.', 'audience' => 'students'])->assertSessionHas('status');

    expect($a->fresh()->title)->toBe('Defense dates (moved)')->and($student->notifications()->count())->toBe(1)
        ->and(Event::where('type', 'announcement.updated')->count())->toBe(1);

    $this->actingAs($coordinator)->delete(route('announcements.destroy', $a))->assertRedirect();
    expect(Announcement::count())->toBe(0)->and(Event::where('type', 'announcement.deleted')->count())->toBe(1);
});

test('the form is validated', function () {
    $coordinator = User::factory()->coordinator()->create();

    postAnnouncement($coordinator, ['title' => ''])->assertSessionHasErrors('title');
    postAnnouncement($coordinator, ['body' => ''])->assertSessionHasErrors('body');
    postAnnouncement($coordinator, ['audience' => 'robots'])->assertSessionHasErrors('audience');
    postAnnouncement($coordinator, ['expires_on' => now()->subDay()->toDateString()])->assertSessionHasErrors('expires_on');
    expect(Announcement::count())->toBe(0);
});

test('only people with the announcements permission can open or change them', function () {
    $a = Announcement::create(['title' => 'T', 'body' => 'b', 'audience' => 'everyone']);

    foreach ([User::factory()->student()->create(), User::factory()->faculty()->create(), User::factory()->superAdmin()->create()] as $user) {
        $this->actingAs($user)->get(route('announcements.index'))->assertForbidden();
        $this->actingAs($user)->post(route('announcements.store'), ['title' => 'x', 'body' => 'y', 'audience' => 'everyone'])->assertForbidden();
        $this->actingAs($user)->delete(route('announcements.destroy', $a))->assertForbidden();
    }
    expect(Announcement::count())->toBe(1);
});

test('the coordinator sees Announcements in the menu', function () {
    $this->actingAs(User::factory()->coordinator()->create())->get(route('announcements.index'))->assertOk()->assertSee('Announcements');
});

test('students and advisers read announcements on their own page, and see a pinned row in Messages and the bell links there', function () {
    $coordinator = User::factory()->coordinator()->create();
    Announcement::create(['title' => 'Bring your logbook', 'body' => 'Friday, room 4.', 'audience' => 'everyone', 'created_by' => $coordinator->id]);
    Announcement::create(['title' => 'Staff meeting', 'body' => 'Tuesday.', 'audience' => 'faculty', 'created_by' => $coordinator->id]);
    $student = User::factory()->student()->create();
    $adviser = User::factory()->faculty()->create();

    $this->actingAs($student)->get(route('notices.index'))->assertOk()->assertSee('Bring your logbook')->assertSee('Friday, room 4.')->assertDontSee('Staff meeting');
    $this->actingAs($adviser)->get(route('notices.index'))->assertOk()->assertSee('Bring your logbook')->assertSee('Staff meeting');

    $this->actingAs($student)->get(route('student.dashboard'))->assertSee(route('notices.index'), false);
    $this->actingAs($adviser)->get(route('chat.index'))->assertOk()->assertSee('2 current', false)->assertSee(route('notices.index'), false);

    postAnnouncement($coordinator, ['title' => 'New one']);
    expect($student->notifications()->latest()->first()->data['url'])->toBe(route('notices.index'));
});

test('the announcements page is closed to a super admin and to signed-out visitors', function () {
    $this->get(route('notices.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->superAdmin()->create())->get(route('notices.index'))->assertForbidden();
});
