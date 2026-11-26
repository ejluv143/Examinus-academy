<?php

use App\Models\Term;
use App\Models\User;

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

test('the seeder does nothing in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->seed();

    expect(User::count())->toBe(0)->and(Term::count())->toBe(0);
});
