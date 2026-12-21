<?php

use App\Enums\TeamRole;
use App\Models\RubricCriterion;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\CriteriaService;
use App\Services\TeamService;

test('the command creates a term and makes it the only current one', function () {
    Term::factory()->current()->create();

    $this->artisan('academy:term', ['school_year' => '2026-2027', 'semester' => 1])
        ->expectsOutputToContain('AY 2026–2027 • Term 1')->assertSuccessful();

    expect(Term::where('is_current', true)->count())->toBe(1)
        ->and(Term::current()->school_year)->toBe('2026-2027')
        ->and(Term::current()->semester)->toBe(1);
});

test('running it again does not duplicate the term', function () {
    $this->artisan('academy:term', ['school_year' => '2026-2027', 'semester' => 2])->assertSuccessful();
    $this->artisan('academy:term', ['school_year' => '2026-2027', 'semester' => 2])->assertSuccessful();

    expect(Term::where('school_year', '2026-2027')->count())->toBe(1);
});

test('the command rejects a bad school year or semester', function () {
    $this->artisan('academy:term', ['school_year' => '2026', 'semester' => 1])->assertFailed();
    $this->artisan('academy:term', ['school_year' => '2026-2028', 'semester' => 1])->assertFailed();
    $this->artisan('academy:term', ['school_year' => '2026-2027', 'semester' => 3])->assertFailed();

    expect(Term::count())->toBe(0);
});

test('the seeder creates a current term and one account of each kind in local environments', function () {
    $this->seed();

    expect(Term::current()->label)->toBe('AY 2026–2027 • Term 1')
        ->and(User::where('email', 'student@example.test')->first()->isStudent())->toBeTrue()
        ->and(User::where('email', 'dev@example.test')->first()->role->value)->toBe('coordinator')
        ->and(User::where('role', 'faculty')->count())->toBe(3);
});

test('the seeder puts its students on one team and can run again', function () {
    $this->seed();
    $this->seed();

    $team = User::where('email', 'student@example.test')->first()->currentTeam(Term::current());

    expect(Team::count())->toBe(1)
        ->and($team->activeMembers()->with('user')->get()->mapWithKeys(fn ($m) => [$m->user->email => $m->role->value])->all())
        ->toBe(['student@example.test' => 'pm', 'student2@example.test' => 'analyst', 'student3@example.test' => 'developer']);
});

test('the seeder joins its other students to the team the first student already made', function () {
    $term = Term::factory()->current()->create(['school_year' => '2026-2027', 'semester' => 1]);
    $lead = User::factory()->create(['email' => 'student@example.test']);
    app(TeamService::class)->create($lead, $term, 'Own Team', TeamRole::SystemsAnalyst);

    $this->seed();

    expect(Team::sole()->alias)->toBe('Own Team')
        ->and(Team::sole()->activeMembers()->with('user')->get()->mapWithKeys(fn ($m) => [$m->user->email => $m->role->value])->all())
        ->toBe(['student@example.test' => 'analyst', 'student2@example.test' => 'pm', 'student3@example.test' => 'developer']);
});

test('the seeder does not put a student back on the team they left', function () {
    $this->seed();
    $team = Team::sole();
    app(TeamService::class)->leave(User::where('email', 'student3@example.test')->first(), $team);

    $this->seed();

    expect($team->activeMembers()->count())->toBe(2);
});

test('the seeder loads the peer evaluation criteria once and does not bring them back after they were removed', function () {
    legacyProposalParts();
    $this->seed();
    $criteria = app(CriteriaService::class);
    expect($criteria->isUsable('proposal', 'peer'))->toBeTrue();

    $coordinator = User::where('email', 'dev@example.test')->first();
    $criteria->for('proposal', 'peer')->each(fn (RubricCriterion $criterion) => $criteria->remove($criterion, $coordinator));
    $this->seed();

    expect(RubricCriterion::count())->toBe(0);
});

test('the seeder does nothing in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->seed();

    expect(User::count())->toBe(0)->and(Term::count())->toBe(0);
});
