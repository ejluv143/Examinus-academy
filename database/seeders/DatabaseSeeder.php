<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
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
    }
}
