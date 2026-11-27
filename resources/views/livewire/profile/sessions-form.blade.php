<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /** Other browsers and devices where this account is signed in. */
    public function others(): int
    {
        return DB::table('sessions')->where('user_id', Auth::id())->where('id', '!=', Session::getId())->count();
    }

    public function logoutOthers(): void
    {
        $this->validate(['password' => ['required', 'string', 'current_password']]);

        DB::table('sessions')->where('user_id', Auth::id())->where('id', '!=', Session::getId())->delete();

        $this->reset('password');
        $this->dispatch('sessions-ended');
    }
}; ?>

<section>
    @php $others = $this->others(); @endphp
    <p class="font-body-sm text-body-sm text-secondary">
        {{ $others === 0 ? 'You are signed in on this device only.' : 'You are also signed in on '.$others.' other '.str('device')->plural($others).'.' }}
    </p>

    @if ($others > 0)
        <form wire:submit="logoutOthers" class="mt-space-md space-y-space-md">
        <div>
            <label for="sessions_password" class="font-label-md text-label-md text-on-surface">Password</label>
            <input wire:model="password" id="sessions_password" type="password" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="current-password" >
            @error('password')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

            <div class="flex items-center gap-space-md">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary hover:opacity-90">Log out other devices</button>
                <span x-data="{ show: false }" x-on:sessions-ended.window="show = true; setTimeout(() => show = false, 2000)" x-show="show" x-cloak class="font-body-sm text-body-sm text-secondary">Saved.</span>
            </div>
        </form>
    @endif
</section>
