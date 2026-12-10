<?php

use App\Models\User;

test('guests are sent to login from every student page', function (string $route) {
    $this->get(route($route))->assertRedirect('/login');
})->with(['student.dashboard', 'student.team.show', 'student.project.show', 'student.projects.index']);

test('students are sent from the dashboard route to their own dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertRedirect(route('student.dashboard'));
});

test('coordinators and admins get the coordinator overview, advisers their own', function (string $state, string $heading) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee($heading);
})->with([['coordinator', 'Capstone Coordinator Dashboard'], ['admin', 'Capstone Coordinator Dashboard'], ['faculty', 'Adviser Dashboard']]);

test('students cannot open the staff screens', function (string $path) {
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
})->with(['/projects', '/defense-schedules', '/evaluations', '/approvals', '/document-reviews', '/reports']);

test('staff cannot open the student area', function (string $state, string $route) {
    $this->actingAs(User::factory()->{$state}()->create())->get(route($route))->assertForbidden();
})->with(['faculty', 'coordinator', 'admin'])->with(['student.dashboard', 'student.team.show', 'student.project.show', 'student.projects.index']);

test('staff can open the staff screens', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())->get('/projects')->assertOk();
})->with(['faculty', 'coordinator', 'admin']);

test('students and staff can open their profile', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())->get('/profile')->assertOk();
})->with(['student', 'faculty', 'coordinator']);

test('an unverified student is sent to verify the email first', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('student.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('students see the student sidebar and staff see the staff sidebar', function () {
    openTerm();

    $this->actingAs(User::factory()->create())->get(route('student.dashboard'))
        ->assertSee('Student navigation')->assertDontSee('Panel Assignments');

    $this->actingAs(User::factory()->coordinator()->create())->get('/projects')
        ->assertSee('Defense Schedules')->assertDontSee('Student navigation');
});

test('only a coordinator or admin account can have a staff role by default', function () {
    expect(User::factory()->create()->isStudent())->toBeTrue()
        ->and(User::factory()->faculty()->create()->isStaff())->toBeTrue()
        ->and(User::factory()->create()->isStaff())->toBeFalse();
});

test('a student sees their team projects on the Projects page, with a New project button', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get(route('student.projects.index'))->assertOk()->assertSee('Projects')->assertSee('Create or join a team first');
    $this->actingAs($student)->get(route('student.team.show'))->assertOk()->assertSee('href="'.route('student.projects.index').'"', false);
});
