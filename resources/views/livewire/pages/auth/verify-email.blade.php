<?php

use App\Livewire\Actions\Logout;
use App\Support\RateLimits;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        // One email a minute and six an hour per person: protects the mail quota and the inbox.
        RateLimits::hit('verify-resend-min:'.Auth::id(), 1, 60, 'resend', 'requests');
        RateLimits::hit('verify-resend-hour:'.Auth::id(), 6, 3600, 'resend', 'requests');

        try {
            Auth::user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
            Session::flash('status', 'verification-link-failed');

            return;
        }

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </div>

    @error('resend')<div class="mb-4 font-medium text-sm text-red-600">{{ $message }}</div>@enderror

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif
    @if (session('status') == 'verification-link-failed')
        <div class="mb-4 font-medium text-sm text-red-600">
            {{ __('We could not send the email right now. Please try again later, or ask your coordinator or a super admin for help.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <x-primary-button wire:click="sendVerification">
            {{ __('Resend Verification Email') }}
        </x-primary-button>

        <button type="button" @click="$dispatch('confirm-action', { title: 'Log out of Examinus Academy?', text: 'You will need to sign in again to continue.', confirm: 'Log out', tone: 'primary', icon: 'logout', run: () => $wire.logout() })" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            {{ __('Log Out') }}
        </button>
    </div>
</div>
