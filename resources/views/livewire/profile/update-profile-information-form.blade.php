<?php

use App\Models\User;
use App\Support\RateLimits;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email') && config('academy.require_email_verification')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        // Same limits as the verify-email page (shared counters): one a minute, six an hour per person.
        RateLimits::hit('verify-resend-min:'.$user->id, 1, 60, 'resend', 'requests');
        RateLimits::hit('verify-resend-hour:'.$user->id, 6, 3600, 'resend', 'requests');

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <form wire:submit="updateProfileInformation" class="space-y-space-md">
        <div>
            <label for="name" class="font-label-md text-label-md text-on-surface">Name</label>
            <input wire:model="name" id="name" type="text" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="name" required>
            @error('name')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="font-label-md text-label-md text-on-surface">Email</label>
            <input wire:model="email" id="email" type="email" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="username" required>
            @error('email')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
            <p class="font-body-sm text-body-sm text-amber-700">Your email address is unverified.
                <button wire:click.prevent="sendVerification" class="font-semibold underline">Send the verification email again</button>
            </p>
            @error('resend')<p class="font-body-sm text-body-sm text-red-600">{{ $message }}</p>@enderror
            @if (session('status') === 'verification-link-sent')
                <p class="font-body-sm text-body-sm text-emerald-700">A new verification link has been sent to your email address.</p>
            @endif
        @endif

        <div class="flex items-center gap-space-md">
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary hover:opacity-90">Save changes</button>
            <span x-data="{ show: false }" x-on:profile-updated.window="show = true; setTimeout(() => show = false, 2000)" x-show="show" x-cloak class="font-body-sm text-body-sm text-secondary">Saved.</span>
        </div>
    </form>
</section>
