<?php

use App\Support\RateLimits;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        RateLimits::hit('forgot-ip:'.request()->ip(), 15, 3600, 'email', 'reset requests');
        RateLimits::hit('forgot-email:'.strtolower($this->email), 3, 3600, 'email', 'reset requests for this email');

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        // A broken mail sender must not show an error page: log it and tell the person what to do instead.
        try {
            $status = Password::sendResetLink(
                $this->only('email')
            );
        } catch (\Throwable $e) {
            report($e);
            $this->addError('email', 'We could not send email right now. Ask your coordinator or a super admin to reset your password for you.');

            return;
        }

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-4">
            <a href="{{ route('login') }}" wire:navigate class="inline-flex items-center gap-1 font-label-md text-[13px] font-medium text-primary hover:underline">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>{{ __('Back to log in') }}
            </a>
            <x-primary-button>
                {{ __('Email Password Reset Link') }}
            </x-primary-button>
        </div>
    </form>
</div>
