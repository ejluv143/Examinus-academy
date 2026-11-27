<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\SchoolEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $student_no = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_no' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{5,30}$/', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, new SchoolEmail],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        // Public registration only ever creates students. Staff accounts are made by a coordinator.
        $user = new User($validated);
        $user->role = UserRole::Student;
        $user->save();

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">New student</div>
    <h1 class="mt-space-xs font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Create your <span class="text-primary">account</span></h1>
    <p class="mt-space-xs font-body-md text-body-md text-secondary">Use your school email. You can make or join a team after you sign in.</p>

    <form wire:submit="register" class="mt-space-lg space-y-space-md">
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="mt-1" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="student_no" :value="__('Student number')" />
            <x-text-input wire:model="student_no" id="student_no" class="mt-1" type="text" name="student_no" required autocomplete="off" />
            <x-input-error :messages="$errors->get('student_no')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="email" :value="__('School email')" />
            <x-text-input wire:model="email" id="email" class="mt-1" type="email" name="email" required autocomplete="username" />
            <p class="mt-1 font-body-sm text-body-sm text-outline">Use your school address, the one that ends with {{ config('academy.school_email_domain') }}.</p>
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input wire:model="password" id="password" class="mt-1" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="mt-1" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>

        <x-primary-button class="w-full">{{ __('Create account') }}</x-primary-button>
    </form>

    <p class="mt-space-lg border-t border-outline-variant/40 pt-space-md font-body-md text-body-md text-secondary">
        Already registered? <a href="{{ route('login') }}" wire:navigate class="font-semibold text-primary hover:underline">Log in</a>
    </p>
</div>
