<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Welcome back</div>
    <h1 class="mt-space-xs font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Sign in to <span class="text-primary">Examinus</span></h1>
    <p class="mt-space-xs font-body-md text-body-md text-secondary">Use your school account to continue.</p>

    <x-auth-session-status class="mt-space-md" :status="session('status')" />

    <form wire:submit="login" class="mt-space-lg space-y-space-md" x-data="{ show: false }">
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
        New student? <a href="{{ route('register') }}" wire:navigate class="font-semibold text-primary hover:underline">Create your account</a>
    </p>
</div>
