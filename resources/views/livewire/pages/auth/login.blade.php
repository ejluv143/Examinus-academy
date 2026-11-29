<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        try {
            $this->validate();

            $this->form->authenticate();
        } catch (ValidationException $e) {
            // Tells the page to take the "signing you in" screen down so the error can be read.
            $this->dispatch('login-failed');

            throw $e;
        }

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div x-data="{ signingIn: false, timer: null, who: '', start() { const v = (document.getElementById('email')?.value ?? '').split('@')[0].split(/[._\-+\s0-9]+/)[0] ?? ''; this.who = v ? v[0].toUpperCase() + v.slice(1).toLowerCase() : ''; this.signingIn = true; clearTimeout(this.timer); this.timer = setTimeout(() => this.signingIn = false, 20000); } }"
     x-on:login-failed.window="signingIn = false; clearTimeout(timer)">
    {{-- Full-screen wait while the server checks the password and the dashboard loads. It stays up through the redirect. --}}
    <div x-show="signingIn" x-cloak x-transition.opacity.duration.200ms class="fixed inset-0 z-[95] flex flex-col items-center justify-center bg-[#16233A] px-space-lg text-center text-white" role="status" aria-live="polite">
        <div class="relative flex h-24 w-24 items-center justify-center">
            <span class="absolute inset-0 animate-ping rounded-3xl bg-primary-container/40 motion-reduce:animate-none"></span>
            <span class="relative flex h-20 w-20 items-center justify-center rounded-3xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[44px]">school</span></span>
        </div>
        <p class="mt-space-lg text-[24px] font-extrabold tracking-tight" style="font-family: 'Plus Jakarta Sans Variable', sans-serif" x-text="who ? 'Welcome back, ' + who : 'Signing you in'"></p>
        <p class="mt-1 font-body-md text-body-md text-white/60">Getting your teams, files and schedule ready…</p>
        <div class="mt-space-lg h-1 w-48 overflow-hidden rounded-full bg-white/15"><div class="h-full w-1/3 rounded-full bg-sky-300" style="animation: login-slide 1.2s ease-in-out infinite"></div></div>
    </div>

    <h1 class="font-heading text-[32px] font-extrabold leading-[1.1] tracking-tight text-on-surface" style="font-family: 'Plus Jakarta Sans Variable', var(--font-heading)">Welcome back</h1>
    <p class="mt-space-xs font-body-md text-body-md text-secondary">Sign in with your school email.</p>

    <x-auth-session-status class="mt-space-md" :status="session('status')" />

    <form wire:submit="login" class="mt-space-lg space-y-space-md" x-data="{ show: false }" x-on:submit="start()">
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="form.email" id="email" class="mt-1" type="email" name="email" placeholder="you@sic.edu.ph" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-1" />
        </div>

        <div>
            <div class="flex items-baseline justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" wire:navigate class="font-label-md text-[13px] font-medium text-primary hover:underline">{{ __('Forgot password?') }}</a>
                @endif
            </div>
            <div class="relative mt-1">
                <x-text-input wire:model="form.password" id="password" class="pr-11" ::type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="show = ! show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-outline hover:text-on-surface" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show">
                    <span class="material-symbols-outlined text-[20px]" x-text="show ? 'visibility_off' : 'visibility'">visibility</span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('form.password')" class="mt-1" />
        </div>

        <label for="remember" class="flex items-center gap-space-sm">
            <input wire:model="form.remember" id="remember" type="checkbox" name="remember" class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary">
            <span class="font-body-md text-body-md text-secondary">{{ __('Keep me signed in on this device') }}</span>
        </label>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">{{ __('Log in') }}</span>
            <span wire:loading wire:target="login">{{ __('Signing in…') }}</span>
        </x-primary-button>
    </form>

    <p class="mt-space-lg border-t border-outline-variant/40 pt-space-md font-body-md text-body-md text-secondary">
        New here? Create an account as a
        <a href="{{ route('register', ['role' => 'student']) }}" wire:navigate class="font-semibold text-primary hover:underline">student</a> or a
        <a href="{{ route('register', ['role' => 'adviser']) }}" wire:navigate class="font-semibold text-primary hover:underline">teacher / adviser</a>.
    </p>
</div>
