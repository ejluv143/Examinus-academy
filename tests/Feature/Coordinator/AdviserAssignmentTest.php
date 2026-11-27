<?php

use App\Enums\ProjectStatus;
use App\Models\Event;
use App\Models\User;
use App\Services\ProjectService;

beforeEach(function () {
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->faculty = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
});

test('the coordinator sees every team and who is without an adviser', function () {
    $this->actingAs($this->coordinator)->get(route('advisers.index'))
        ->assertOk()->assertSee('Assign')->assertSee($this->team->alias)->assertSee('1 without an adviser')->assertSee('Dr. Ada Adviser (0 teams)');
});

test('the coordinator assigns an adviser and it is audited', function () {
    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => $this->faculty->id])
        ->assertRedirect()->assertSessionHas('status');

    $project = app(ProjectService::class)->forTeam($this->team);
    expect($project->adviser()->id)->toBe($this->faculty->id);
    $event = Event::where('type', 'project.adviser_chosen')->latest('id')->first();
    expect($event->actor_id)->toBe($this->coordinator->id)->and($event->after['adviser_id'])->toBe($this->faculty->id);

    $this->actingAs($this->coordinator)->get(route('advisers.index'))->assertSee('Every team has an adviser')->assertSee('Dr. Ada Adviser (1 team)');
});

test('changing and removing an adviser works, even after the proposal is submitted', function () {
    $service = app(ProjectService::class);
    $project = $service->forTeam($this->team);
    $project->update(['status' => ProjectStatus::Proposed]);
    $second = User::factory()->faculty()->create();

    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => $this->faculty->id]);
    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => $second->id]);
    expect($project->fresh()->adviser()->id)->toBe($second->id)->and($project->staff()->count())->toBe(1);

    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => '']);
    expect($project->fresh()->adviser())->toBeNull();
});

test('only faculty can be assigned', function () {
    $student = User::factory()->create();

    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => $student->id])->assertSessionHasErrors('adviser_id');
    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => User::factory()->coordinator()->create()->id])->assertSessionHasErrors('adviser_id');
    expect(app(ProjectService::class)->forTeam($this->team)->adviser())->toBeNull();
});

test('students and faculty cannot assign advisers', function () {
    foreach ([$this->team->activeMembers()->first()->user, $this->faculty] as $user) {
        $this->actingAs($user)->get(route('advisers.index'))->assertForbidden();
        $this->actingAs($user)->post(route('advisers.update', $this->team), ['adviser_id' => $this->faculty->id])->assertForbidden();
    }
    expect(app(ProjectService::class)->forTeam($this->team)->adviser())->toBeNull();
});

test('a team from an earlier term cannot be changed', function () {
    $old = teamWith(openTerm(), 1);
    $this->term->update(['is_current' => true]);
    $old->term->update(['is_current' => false]);

    $this->actingAs($this->coordinator)->post(route('advisers.update', $old), ['adviser_id' => $this->faculty->id])->assertNotFound();
});

test('the assigned adviser joins the team chat', function () {
    $this->actingAs($this->coordinator)->post(route('advisers.update', $this->team), ['adviser_id' => $this->faculty->id]);

    $this->actingAs($this->faculty);
    gql('{ conversations { title group } }')->assertJsonPath('data.conversations.0.title', $this->team->alias);
});

test('only coordinators see the menu entry', function () {
    $this->actingAs($this->coordinator)->get(route('dashboard'))->assertSee('Assign Advisers');
    $this->actingAs($this->faculty)->get(route('dashboard'))->assertDontSee('Assign Advisers');
});
