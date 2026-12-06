<?php

use App\Models\Event;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->term = openTerm();
    $this->boss = User::factory()->superAdmin()->create(['name' => 'Sue Per']);
    $this->team = teamWith($this->term, 3);
    $this->student = $this->team->activeMembers()->first()->user;
});

test('a super admin can view the app as a student, and a banner says so', function () {
    $this->actingAs($this->boss)->post(route('super-admin.users.impersonate', $this->student))->assertRedirect(route('dashboard'));

    expect(auth()->id())->toBe($this->student->id)
        ->and(session('impersonator_id'))->toBe($this->boss->id);

    $this->get(route('student.dashboard'))->assertOk()
        ->assertSee('You are viewing as')->assertSee($this->student->name)->assertSee('Stop viewing');

    $event = Event::where('type', 'user.impersonation_started')->firstOrFail();
    expect($event->actor_id)->toBe($this->boss->id)->and($event->subject_id)->toBe($this->student->id);
});

test('nobody but a super admin can start it', function () {
    foreach (['admin', 'coordinator', 'faculty', 'student'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create())->post(route('super-admin.users.impersonate', $this->student))->assertForbidden();
    }
    expect(Event::where('type', 'user.impersonation_started')->count())->toBe(0);
});

test('it is refused for yourself, another super admin, a deactivated account, or while already viewing', function () {
    $other = User::factory()->superAdmin()->create();
    $off = User::factory()->faculty()->create(['deactivated_at' => now()]);

    foreach ([$this->boss, $other, $off] as $target) {
        $this->actingAs($this->boss)->post(route('super-admin.users.impersonate', $target))->assertSessionHasErrors('impersonate');
        expect(auth()->id())->toBe($this->boss->id);
    }

    $this->post(route('super-admin.users.impersonate', $this->student));
    // Now signed in as the student: the route is closed to them, and nested viewing is impossible.
    $this->post(route('super-admin.users.impersonate', User::factory()->faculty()->create()))->assertForbidden();
    expect(auth()->id())->toBe($this->student->id);
});

test('stopping returns to the super admin and clears the chosen mode', function () {
    $this->actingAs($this->boss)->withSession(['faculty_mode' => 'panel'])->post(route('super-admin.users.impersonate', $this->student));
    expect(session()->has('faculty_mode'))->toBeFalse();

    session(['faculty_mode' => 'panel']);
    $this->post(route('impersonation.stop'))->assertRedirect(route('super-admin.users.index'));

    expect(auth()->id())->toBe($this->boss->id)
        ->and(session()->has('impersonator_id'))->toBeFalse()
        ->and(session()->has('faculty_mode'))->toBeFalse();
    $stop = Event::where('type', 'user.impersonation_stopped')->firstOrFail();
    expect($stop->actor_id)->toBe($this->boss->id)->and($stop->impersonated_by)->toBe($this->boss->id);
});

test('stop does nothing for someone who is not viewing as anyone', function () {
    $this->actingAs($this->student)->post(route('impersonation.stop'))->assertRedirect(route('dashboard'));

    expect(auth()->id())->toBe($this->student->id)->and(Event::where('type', 'user.impersonation_stopped')->count())->toBe(0);
});

test('things done while viewing carry the super admin\'s name in the audit log', function () {
    $this->actingAs($this->boss)->post(route('super-admin.users.impersonate', $this->student));
    $done = Event::record('comment.added', $this->team, $this->student);
    expect($done->impersonated_by)->toBe($this->boss->id);

    $plain = Event::record('team.left', $this->team, $this->student, null, null);
    // Outside any viewing the column stays empty.
    $this->post(route('impersonation.stop'));
    session()->forget('impersonator_id');
    expect(Event::record('team.joined', $this->team, $this->boss)->impersonated_by)->toBeNull();

    $this->actingAs($this->boss)->get(route('super-admin.audit.index'))->assertOk()->assertSee('seen by Sue Per');
});

test('sign-in settings are locked while viewing as someone else', function () {
    $this->actingAs($this->boss)->post(route('super-admin.users.impersonate', $this->student));

    $this->get(route('settings'))->assertOk()->assertSee('turned off while you are viewing as someone else');
    $this->get(route('profile'))->assertOk()->assertSee('turned off while you are viewing as someone else');
    $this->post(route('profile.photo.store'))->assertForbidden();
    $this->delete(route('profile.photo.destroy'))->assertForbidden();
    $this->postJson(Livewire::getUpdateUri(), ['components' => [['snapshot' => '{"memo":{"name":"profile.update-password-form"}}', 'updates' => [], 'calls' => []]]])->assertForbidden();
});

test('the same pages work normally when nobody is viewing as anyone', function () {
    $this->actingAs($this->student)->get(route('settings'))->assertOk()->assertDontSee('turned off while you are viewing as someone else')->assertDontSee('You are viewing as');
});

test('the session ends if the super admin account is deactivated while viewing', function () {
    $this->actingAs($this->boss)->post(route('super-admin.users.impersonate', $this->student));
    $this->boss->forceFill(['deactivated_at' => now()])->save();

    $this->get(route('student.dashboard'))->assertRedirect(route('login'));
    expect(auth()->check())->toBeFalse();
});

test('the accounts page offers View as for people you can view, and not for yourself or other super admins', function () {
    $other = User::factory()->superAdmin()->create(['name' => 'Other Boss']);
    $off = User::factory()->faculty()->create(['name' => 'Off Duty', 'deactivated_at' => now()]);

    $page = $this->actingAs($this->boss)->get(route('super-admin.users.index'))->assertOk();
    $page->assertSee(route('super-admin.users.impersonate', $this->student), false);
    $page->assertDontSee(route('super-admin.users.impersonate', $this->boss), false)
        ->assertDontSee(route('super-admin.users.impersonate', $other), false)
        ->assertDontSee(route('super-admin.users.impersonate', $off), false);
});
