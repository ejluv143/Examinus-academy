<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        if ($reason = Auth::user()->deletionBlocker()) {
            $this->addError('password', $reason);

            return;
        }

        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section x-data="{ confirming: false }">
    @if ($blocker = auth()->user()->deletionBlocker())
        <p class="font-body-md text-body-md text-secondary">{{ $blocker }}</p>
    @else
        <p class="font-body-sm text-body-sm text-secondary">Your account and everything attached to it is removed permanently. This cannot be undone.</p>

        <button type="button" x-show="! confirming" @click="confirming = true" class="mt-space-md rounded-lg px-4 py-2 font-label-md text-label-md text-rose-700 ring-1 ring-inset ring-rose-300 hover:bg-rose-50">Delete my account</button>

        <form x-show="confirming" x-cloak wire:submit="deleteUser" class="mt-space-md space-y-space-md">
        <div>
            <label for="delete_password" class="font-label-md text-label-md text-on-surface">Enter your password to confirm</label>
            <input wire:model="password" id="delete_password" type="password" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="current-password" >
            @error('password')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

            <div class="flex items-center gap-space-sm">
                <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 font-label-md text-label-md text-white hover:bg-rose-700">Delete permanently</button>
                <button type="button" @click="confirming = false" class="rounded-lg px-4 py-2 font-label-md text-label-md text-secondary hover:bg-surface-container">Cancel</button>
            </div>
        </form>
    @endif
</section>
