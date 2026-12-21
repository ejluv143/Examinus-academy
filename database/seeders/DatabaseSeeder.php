<?php

namespace Database\Seeders;

use App\Enums\TeamRole;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Term;
use App\Models\User;
use App\Services\CriteriaService;
use App\Services\TeamService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** The seeded students who are put on one team, and the name of the team the first one makes when they have none. */
    private const TEAM_STUDENTS = ['student@example.test', 'student2@example.test', 'student3@example.test'];

    private const TEAM = 'Demo Team';

    /**
     * Local development data only. Never run this in production: the accounts share one
     * known password. In production create the term with `php artisan academy:term`.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $password = env('DEV_ACCOUNT_PASSWORD', 'password');

        $term = Term::firstOrCreate(
            ['school_year' => '2026-2027', 'semester' => 1],
            ['label' => 'AY 2026–2027 • Term 1'],
        );
        $term->makeCurrent();

        $accounts = [
            ['dev@example.test', 'Dev Coordinator', UserRole::Coordinator, null],
            ['super@example.test', 'Dev Super Admin', UserRole::SuperAdmin, null],
            ['student@example.test', 'Demo Student', UserRole::Student, '2026-00001'],
            ['student2@example.test', 'Maria Santos', UserRole::Student, '2026-00002'],
            ['student3@example.test', 'Paolo Reyes', UserRole::Student, '2026-00003'],
            ['faculty1@example.test', 'Dr. Sofia Al-Hassan', UserRole::Faculty, null],
            ['faculty2@example.test', 'Dr. Marcus Vance', UserRole::Faculty, null],
            ['faculty3@example.test', 'Prof. Tariq Mansoor', UserRole::Faculty, null],
        ];

        foreach ($accounts as [$email, $name, $role, $studentNo]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $name,
                'password' => $password,
                'role' => $role,
                'student_no' => $studentNo,
                'email_verified_at' => now(),
            ])->save();
        }

        $this->seedTeam($term);
        $this->seedPeerCriteria();
    }

    /**
     * Loads the starting criteria of the peer evaluation, once: not again after someone set or removed criteria there.
     */
    private function seedPeerCriteria(): void
    {
        // A proposal is scored on the final defense's parts and has no peer part, so there is nothing to load.
        if (! collect(config('grading.kinds.proposal.parts'))->contains('key', 'peer')) {
            return;
        }

        $criteria = app(CriteriaService::class);

        if ($criteria->for('proposal', 'peer')->isNotEmpty()
            || Event::query()->where('type', 'criteria.added')->where('after->kind', 'proposal')->where('after->part', 'peer')->exists()) {
            return;
        }

        $criteria->loadDefaults('proposal', 'peer', User::where('email', 'dev@example.test')->firstOrFail());
    }

    /**
     * Puts the seeded students on one team: the first student's own team when they have one, otherwise a new one.
     * A student is placed once per term, so one who was on a team this term (also one they left) is not moved or put back.
     */
    private function seedTeam(Term $term): void
    {
        [$lead, $others] = [User::where('email', self::TEAM_STUDENTS[0])->firstOrFail(), User::whereIn('email', array_slice(self::TEAM_STUDENTS, 1))->orderBy('email')->get()];
        $placed = fn (User $student): bool => TeamMember::query()->where('user_id', $student->id)
            ->whereHas('team', fn ($team) => $team->withTrashed()->where('term_id', $term->id))->exists();
        $teams = app(TeamService::class);

        $team = $lead->currentTeam($term);
        if (! $team) {
            if ($placed($lead) || Team::withTrashed()->where('term_id', $term->id)->where('alias', self::TEAM)->exists()) {
                return;
            }
            $team = $teams->create($lead, $term, self::TEAM, TeamRole::ProjectManager);
        }

        foreach ($others as $student) {
            $taken = $team->activeMembers()->pluck('role');
            $role = collect(TeamRole::cases())->first(fn (TeamRole $role) => ! $taken->contains($role));

            if ($role && ! $placed($student)) {
                $teams->join($student, $term, $team->join_code, $role);
            }
        }
    }
}
