<?php

use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Exceptions\RuleViolation;
use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\TeamService;

beforeEach(function () {
    $this->term = openTerm();
    $this->service = app(ProjectService::class);
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    $this->full = [
        'title' => 'Federated Learning for Diagnostics',
        'category' => 'web',
        'scope' => 'Covers three partner sites.',
        'limitations' => 'No real patient data.',
        'plan' => 'Python, Flower and PostgreSQL on a small cluster.',
    ];
});

function pmOf($team): User
{
    return $team->activeMembers()->where('role', TeamRole::ProjectManager->value)->first()->user;
}

test('every team gets one empty draft project', function () {
    $team = teamWith($this->term, 3);

    $project = $this->service->forTeam($team);

    expect($project->status)->toBe(ProjectStatus::Draft)
        ->and($project->title)->toBeNull()
        ->and($this->service->forTeam($team)->id)->toBe($project->id)
        ->and(Project::count())->toBe(1);
});

test('a draft can be saved half filled and the adviser stored', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);

    $this->service->saveDraft($project, ['title' => 'Only a title'], $this->adviser, pmOf($team));

    expect($project->fresh()->title)->toBe('Only a title')
        ->and($project->fresh()->adviser()->id)->toBe($this->adviser->id)
        ->and($project->fresh()->isComplete())->toBeFalse();
});

test('only faculty can be chosen as adviser', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);

    expect(fn () => $this->service->saveDraft($project, $this->full, User::factory()->create(), pmOf($team)))
        ->toThrow(RuleViolation::class, 'faculty');
    expect(fn () => $this->service->saveDraft($project, $this->full, User::factory()->coordinator()->create(), pmOf($team)))
        ->toThrow(RuleViolation::class);
});

test('changing the adviser replaces the old one', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $second = User::factory()->faculty()->create();

    $this->service->saveDraft($project, $this->full, $this->adviser, pmOf($team));
    $this->service->saveDraft($project, $this->full, $second, pmOf($team));

    expect($project->fresh()->staff()->count())->toBe(1)
        ->and($project->fresh()->adviser()->id)->toBe($second->id);
});

test('a complete proposal from three members is submitted and gets a project code', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, $this->full, $this->adviser, $pm);

    $submitted = $this->service->submit($project, $pm);

    expect($submitted->status)->toBe(ProjectStatus::Proposed)
        ->and($submitted->submitted_at)->not->toBeNull()
        ->and($submitted->code)->toBe('CP-'.now()->year.'-001');
});

test('project codes count up within the year', function () {
    $codes = collect(range(1, 3))->map(function () {
        $team = teamWith($this->term, 3);
        $project = $this->service->forTeam($team);
        $pm = pmOf($team);
        $this->service->saveDraft($project, $this->full, $this->adviser, $pm);

        return $this->service->submit($project, $pm)->code;
    });

    expect($codes->all())->toBe(['CP-'.now()->year.'-001', 'CP-'.now()->year.'-002', 'CP-'.now()->year.'-003']);
});

test('a team of two cannot submit', function () {
    $team = teamWith($this->term, 2);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, $this->full, $this->adviser, $pm);

    expect(fn () => $this->service->submit($project, $pm))->toThrow(RuleViolation::class, 'at least 3 members');
    expect($project->fresh()->status)->toBe(ProjectStatus::Draft);
});

test('an incomplete proposal cannot be submitted', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, ['title' => 'Missing the rest'], $this->adviser, $pm);

    expect(fn () => $this->service->submit($project, $pm))->toThrow(RuleViolation::class, 'Fill in');
});

test('a proposal without an adviser cannot be submitted', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, $this->full, null, $pm);

    expect(fn () => $this->service->submit($project, $pm))->toThrow(RuleViolation::class, 'Choose an adviser');
});

test('only the Project Manager can submit', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $this->service->saveDraft($project, $this->full, $this->adviser, pmOf($team));
    $developer = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;

    expect(fn () => $this->service->submit($project, $developer))->toThrow(RuleViolation::class, 'Project Manager');
    expect(fn () => $this->service->submit($project, User::factory()->create()))->toThrow(RuleViolation::class);
});

test('a submitted proposal is locked', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, $this->full, $this->adviser, $pm);
    $this->service->submit($project, $pm);

    expect(fn () => $this->service->saveDraft($project, ['title' => 'Changed'], $this->adviser, $pm))->toThrow(RuleViolation::class, 'locked');
    expect(fn () => $this->service->submit($project, $pm))->toThrow(RuleViolation::class, 'already submitted');
    expect($project->fresh()->title)->toBe($this->full['title']);
});

test('after a proposal is submitted nobody can leave the team', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, $this->full, $this->adviser, $pm);
    $this->service->submit($project, $pm);

    expect(fn () => app(TeamService::class)->leave($pm, $team))->toThrow(RuleViolation::class, 'already submitted');
});

test('saving, choosing an adviser and submitting are audited', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $this->service->saveDraft($project, $this->full, $this->adviser, $pm);
    $this->service->submit($project, $pm);

    $types = Event::where('subject_type', $project->getMorphClass())->where('subject_id', $project->id)->orderBy('id')->pluck('type')->all();
    $submitted = Event::where('type', 'project.submitted')->first();

    expect($types)->toBe(['project.saved', 'project.adviser_chosen', 'project.submitted'])
        ->and($submitted->actor_id)->toBe($pm->id)
        ->and($submitted->after['status'])->toBe('proposed');
});

test('project policy: members edit a draft, only the PM submits, nobody edits a locked one', function () {
    $team = teamWith($this->term, 3);
    $project = $this->service->forTeam($team);
    $pm = pmOf($team);
    $other = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;
    $outsider = User::factory()->create();

    expect($pm->can('update', $project))->toBeTrue()
        ->and($other->can('update', $project))->toBeTrue()
        ->and($outsider->can('update', $project))->toBeFalse()
        ->and($pm->can('submit', $project))->toBeTrue()
        ->and($other->can('submit', $project))->toBeFalse()
        ->and($outsider->can('view', $project))->toBeFalse();

    $this->service->saveDraft($project, $this->full, $this->adviser, $pm);
    $this->service->submit($project, $pm);
    $project->refresh();

    expect($pm->can('update', $project))->toBeFalse()
        ->and($pm->can('submit', $project))->toBeFalse()
        ->and($pm->can('view', $project))->toBeTrue()
        ->and($this->adviser->can('view', $project))->toBeTrue()
        ->and(User::factory()->faculty()->create()->can('view', $project))->toBeFalse()
        ->and(User::factory()->coordinator()->create()->can('view', $project))->toBeTrue();
});

test('the proposal page shows the form, the checklist and the team', function () {
    $team = teamWith($this->term, 3);
    $this->actingAs(pmOf($team))->get(route('student.project.show'))
        ->assertOk()
        ->assertSee('Project Proposal')->assertSee('Before you submit')->assertSee('Save draft')
        ->assertSee('Submit proposal')->assertSee('Choose an adviser');
});

test('saving a draft through the page stores it and shows it again', function () {
    $team = teamWith($this->term, 3);
    $pm = pmOf($team);

    $this->actingAs($pm)->put(route('student.project.update'), $this->full + ['adviser_id' => $this->adviser->id])
        ->assertRedirect(route('student.project.show'));

    $this->actingAs($pm)->get(route('student.project.show'))
        ->assertSee('Federated Learning for Diagnostics')->assertSee('Dr. Adviser')->assertSee('Draft saved.');
});

test('the page refuses a non-faculty adviser id and a bad category', function () {
    $team = teamWith($this->term, 3);

    $this->actingAs(pmOf($team))->put(route('student.project.update'), ['adviser_id' => User::factory()->create()->id])
        ->assertSessionHasErrors('adviser_id');
    $this->actingAs(pmOf($team))->put(route('student.project.update'), ['category' => 'astrology'])
        ->assertSessionHasErrors('category');
});

test('submitting through the page works for the PM and is forbidden for others', function () {
    $team = teamWith($this->term, 3);
    $pm = pmOf($team);
    $other = $team->activeMembers()->where('role', TeamRole::SystemsAnalyst->value)->first()->user;
    $this->actingAs($pm)->put(route('student.project.update'), $this->full + ['adviser_id' => $this->adviser->id]);

    $this->actingAs($other)->post(route('student.project.submit'))->assertForbidden();
    expect(Project::first()->status)->toBe(ProjectStatus::Draft);

    $this->actingAs($pm)->post(route('student.project.submit'))->assertRedirect(route('student.project.show'));
    expect(Project::first()->status)->toBe(ProjectStatus::Proposed);

    $this->actingAs($pm)->get(route('student.project.show'))->assertSee('read-only')->assertDontSee('Save draft');
});

test('a submit with missing parts shows the reason', function () {
    $team = teamWith($this->term, 3);

    $this->actingAs(pmOf($team))->post(route('student.project.submit'))
        ->assertSessionHasErrors('project');
});

test('a student with no team is sent to create one first', function () {
    $this->actingAs(User::factory()->create())->get(route('student.project.show'))
        ->assertRedirect(route('student.team.show'));
});

test('a locked proposal ignores a forged save request', function () {
    $team = teamWith($this->term, 3);
    $pm = pmOf($team);
    $this->actingAs($pm)->put(route('student.project.update'), $this->full + ['adviser_id' => $this->adviser->id]);
    $this->actingAs($pm)->post(route('student.project.submit'));

    $this->actingAs($pm)->put(route('student.project.update'), ['title' => 'Hacked'])->assertForbidden();
    expect(Project::first()->title)->toBe($this->full['title']);
});
