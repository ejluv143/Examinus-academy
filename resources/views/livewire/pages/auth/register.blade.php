<?php

use App\Support\RateLimits;
use App\Enums\UserRole;
use App\Models\User;
use App\Rules\SchoolEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    // The choice lives in the address: /register?role=student or /register?role=adviser.
    #[Url(as: 'role', keep: true)]
    public string $type = 'student';

    public string $student_no = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $agreed = false;

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        RateLimits::hit('register-ip:'.request()->ip(), 30, 3600, 'email', 'sign-up attempts');

        $adviser = $this->type === 'adviser';

        $validated = $this->validate([
            'type' => ['required', 'in:student,adviser'],
            'name' => ['required', 'string', 'max:255'],
            'student_no' => [$adviser ? 'nullable' : 'required', 'string', 'regex:/^[A-Za-z0-9-]{5,30}$/', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, new SchoolEmail],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'agreed' => ['accepted'],
        ], ['agreed.accepted' => 'You need to agree to the Terms of Service and Privacy Policy to create an account.']);

        RateLimits::hit('register-email:'.$validated['email'], 3, 3600, 'email', 'sign-up attempts for this email');

        $validated['password'] = Hash::make($validated['password']);
        unset($validated['type'], $validated['agreed']);
        if ($adviser) {
            $validated['student_no'] = null;
        }

        // Public registration creates students and teachers/advisers only. Coordinator and admin accounts are made by a super admin.
        $user = new User($validated);
        $user->role = $adviser ? UserRole::Faculty : UserRole::Student;
        // Without email confirmation the account is confirmed at once, so no email is sent (Registered only mails unconfirmed accounts).
        if (! config('academy.require_email_verification')) {
            $user->email_verified_at = now();
        }
        $user->save();

        // A broken mail sender must never fail a sign-up: the account exists, the error is logged, and the person can ask for the link again.
        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            report($e);
        }

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h1 class="font-heading text-[32px] font-extrabold leading-[1.1] tracking-tight text-on-surface" style="font-family: 'Plus Jakarta Sans Variable', var(--font-heading)">Create your account</h1>
    <p class="mt-space-xs font-body-md text-body-md text-secondary">Use your school email. {{ $type === 'adviser' ? 'Verify your email, then you can review your advised teams once a coordinator assigns them.' : 'You can make or join a team after you sign in.' }}</p>

    <form wire:submit="register" class="mt-space-lg space-y-space-md">
        <fieldset>
            <legend class="font-label-md text-label-md text-secondary">I am a</legend>
            <div class="mt-1 grid grid-cols-2 gap-space-sm">
                @foreach ([
                    'student' => ['Student', 'badge', 'Form a team and write your capstone'],
                    'adviser' => ['Teacher / Adviser', 'co_present', 'Guide teams and review their work'],
                ] as $value => [$label, $icon, $hint])
                    <label @class([
                        'group relative flex cursor-pointer flex-col gap-1 rounded-xl p-space-sm ring-1 transition-all focus-within:ring-2 focus-within:ring-primary',
                        'bg-primary-fixed/50 ring-2 ring-primary' => $type === $value,
                        'bg-surface-container-low ring-outline-variant/60 hover:bg-surface-container' => $type !== $value,
                    ])>
                        <input type="radio" wire:model.live="type" name="type" value="{{ $value }}" class="sr-only">
                        <span class="flex items-center justify-between">
                            <span class="material-symbols-outlined text-[22px] {{ $type === $value ? 'text-primary' : 'text-secondary' }}">{{ $icon }}</span>
                            @if ($type === $value)<span class="material-symbols-outlined text-[18px] text-primary" style="font-variation-settings: 'FILL' 1">check_circle</span>@endif
                        </span>
                        <span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $label }}</span>
                        <span class="font-body-sm text-body-sm text-secondary">{{ $hint }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="mt-1" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        @if ($type === 'student')
            <div>
                <x-input-label for="student_no" :value="__('Student number')" />
                <x-text-input wire:model="student_no" id="student_no" class="mt-1" type="text" name="student_no" required autocomplete="off" />
                <x-input-error :messages="$errors->get('student_no')" class="mt-1" />
            </div>
        @endif

        <div>
            <x-input-label for="email" :value="__('School email')" />
            <x-text-input wire:model="email" id="email" class="mt-1" type="email" name="email" required autocomplete="username" />
            <p class="mt-1 font-body-sm text-body-sm text-outline">Use your school address, the one that ends with {{ config('academy.school_email_domain') }}.</p>
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input wire:model="password" id="password" class="mt-1" type="password" name="password" required autocomplete="new-password" />
            <x-password-strength for="password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="mt-1" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-password-match for="password" confirm="password_confirmation" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>

        <div>
            <label for="agreed" class="flex cursor-pointer items-start gap-space-sm rounded-xl border border-outline-variant bg-surface-container-lowest px-space-md py-space-sm font-label-sm text-label-sm text-on-surface-variant">
                <input wire:model="agreed" id="agreed" name="agreed" type="checkbox" required class="mt-0.5 h-4 w-4 rounded border-outline text-primary focus:ring-primary">
                <span>
                    By continuing you agree to our
                    <a href="{{ route('legal.terms') }}" target="_blank" class="font-medium text-primary hover:underline">Terms of Service</a>
                    and
                    <a href="{{ route('legal.privacy') }}" target="_blank" class="font-medium text-primary hover:underline">Privacy Policy</a>.
                </span>
            </label>
            <x-input-error :messages="$errors->get('agreed')" class="mt-1" />
        </div>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="register">
            <span wire:loading.remove wire:target="register">{{ __('Create account') }}</span>
            <span wire:loading wire:target="register">{{ __('Creating your account…') }}</span>
        </x-primary-button>
    </form>

    <p class="mt-space-lg border-t border-outline-variant/40 pt-space-md font-body-md text-body-md text-secondary">
        Already registered? <a href="{{ route('login') }}" wire:navigate class="font-semibold text-primary hover:underline">Log in</a>
    </p>
</div>
