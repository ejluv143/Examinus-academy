<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Local development account only. Never seed this in production.
        if (app()->environment('local', 'testing')) {
            User::firstOrCreate(
                ['email' => 'dev@example.test'],
                ['name' => 'Dev Coordinator', 'password' => 'password', 'email_verified_at' => now()],
            );
        }
    }
}
