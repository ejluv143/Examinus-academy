<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Student module helpers
|--------------------------------------------------------------------------
*/

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\TeamService;

function openTerm(): Term
{
    $term = Term::factory()->current()->create();

    return $term;
}

/** A team in the term with one student per role, up to $size members. The first student is the Project Manager. */
function teamWith(Term $term, int $size = 3): Team
{
    $roles = TeamRole::cases();
    $students = User::factory()->count($size)->create();
    // A fixed-width number ends every alias, so no alias can be a substring of another ("qui" inside "quia").
    static $n = 0;
    $team = app(TeamService::class)->create($students[0], $term, 'Team '.fake()->unique()->word().' '.str_pad((string) ++$n, 3, '0', STR_PAD_LEFT), $roles[0]);

    foreach ($students->slice(1)->values() as $i => $student) {
        app(TeamService::class)->join($student, $term, $team->join_code, $roles[$i + 1]);
    }

    return $team->fresh();
}

/**
 * Proposal hearings are scored on the final defense's parts. A few tests cover the old proposal parts (manuscript, adviser and
 * peer) and the peer evaluation that hangs on them, so they put that profile back for the test.
 */
function legacyProposalParts(): void
{
    config(['grading.kinds.proposal.parts' => [
        ['key' => 'manuscript', 'label' => 'Manuscript criteria and ratings', 'max' => 60, 'shared' => true, 'by' => 'panel'],
        ['key' => 'adviser', 'label' => "Adviser's evaluation", 'max' => 30, 'shared' => false, 'by' => 'adviser'],
        ['key' => 'peer', 'label' => 'Peer evaluation', 'max' => 10, 'shared' => false, 'by' => 'adviser'],
    ]]);
}
