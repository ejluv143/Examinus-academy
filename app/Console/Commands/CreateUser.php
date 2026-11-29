<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateUser extends Command
{
    protected $signature = 'academy:user {email} {name} {role : coordinator, admin, super_admin or faculty} {--password= : Leave out to be asked (recommended; it stays out of shell history)}';

    protected $description = 'Create a staff account (coordinator, admin, super_admin or faculty). Students register themselves; this is how the first coordinator is made on a new server.';

    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->argument('role'));
        if (! $role || $role === UserRole::Student) {
            $this->error('The role must be coordinator, admin, super_admin or faculty. Students register on the site.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password (at least 8 characters)');

        $validator = Validator::make(
            ['email' => $this->argument('email'), 'name' => $this->argument('name'), 'password' => $password],
            ['email' => ['required', 'email', 'unique:users,email'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', Password::defaults()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $this->argument('name'), 'email' => strtolower($this->argument('email')), 'password' => $password]);
        $user->role = $role;                       // not fillable on purpose
        $user->email_verified_at = now();          // staff are created by an administrator, so there is no email to confirm
        $user->save();

        $this->info('Created '.$role->label().' '.$user->email.'.');

        return self::SUCCESS;
    }
}
