<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section>
    <form wire:submit="updatePassword" class="space-y-space-md">
        <div>
            <label for="update_password_current_password" class="font-label-md text-label-md text-on-surface">Current password</label>
            <input wire:model="current_password" id="update_password_current_password" type="password" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="current-password" >
            @error('current_password')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="update_password_password" class="font-label-md text-label-md text-on-surface">New password</label>
            <input wire:model="password" id="update_password_password" type="password" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="new-password" >
            <x-password-strength for="update_password_password" />
            @error('password')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="update_password_password_confirmation" class="font-label-md text-label-md text-on-surface">Confirm new password</label>
            <input wire:model="password_confirmation" id="update_password_password_confirmation" type="password" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="new-password" >
            <x-password-match for="update_password_password" confirm="update_password_password_confirmation" />
            @error('password_confirmation')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center gap-space-md">
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary hover:opacity-90">Update password</button>
            <span x-data="{ show: false }" x-on:password-updated.window="show = true; setTimeout(() => show = false, 2000)" x-show="show" x-cloak class="font-body-sm text-body-sm text-secondary">Saved.</span>
        </div>
    </form>
</section>
