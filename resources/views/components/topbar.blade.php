<header x-show="! fullscreen" class="fixed left-0 right-0 top-0 z-40 flex h-16 items-center justify-between bg-surface-container-lowest/90 px-space-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] backdrop-blur-xl transition-[left] duration-200 lg:px-space-lg" :class="collapsed ? 'lg:left-0' : 'lg:left-64'">
    <div class="flex flex-1 items-center gap-space-sm">
        <button type="button" class="rounded-lg p-space-xs text-on-surface-variant hover:bg-surface-container" @click="toggleMenu()" :aria-label="collapsed ? 'Show menu' : 'Hide menu'" :title="collapsed ? 'Show menu' : 'Hide menu'">
            <span class="material-symbols-outlined">menu</span>
        </button>
        <button type="button" class="hidden rounded-lg p-space-xs text-on-surface-variant hover:bg-surface-container sm:block" @click="toggleFullscreen()" :aria-label="fullscreen ? 'Exit full screen' : 'Full screen'" :title="fullscreen ? 'Exit full screen' : 'Full screen'">
            <span class="material-symbols-outlined" x-text="fullscreen ? 'fullscreen_exit' : 'fullscreen'">fullscreen</span>
        </button>
    </div>

    <div class="flex items-center gap-space-md">
        <div class="hidden items-center gap-space-xs rounded-lg bg-surface-container px-space-sm py-space-xs text-on-surface-variant xl:flex">
            <span class="material-symbols-outlined text-[18px] text-primary">event</span>
            <span class="font-data-tabular text-data-tabular">{{ \App\Models\Term::current()?->label ?? config('academy.term_label') }}</span>
        </div>

        {{-- A teacher is often an adviser and a panelist: switch between the two views. --}}
        @if (count(\App\Support\FacultyMode::available(auth()->user())) > 1)
            @php $mode = \App\Support\FacultyMode::current(auth()->user()); $modeCounts = \App\Support\FacultyMode::counts(auth()->user()); $modes = \App\Support\FacultyMode::available(auth()->user()); @endphp
            <form method="POST" action="{{ route('mode.update') }}" data-no-spinner class="flex rounded-full bg-surface-container-low p-0.5 ring-1 ring-outline-variant/40" role="group" aria-label="Working as">
                @csrf
                @foreach (collect(['adviser' => ['Adviser', 'supervisor_account'], 'panel' => ['Panel', 'gavel'], 'coordinator' => ['Coordinator', 'dashboard']])->only($modes) as $value => [$label, $icon])
                    <button type="submit" name="mode" value="{{ $value }}" @if ($mode === $value) aria-pressed="true" @else aria-pressed="false" @endif title="{{ $value === 'adviser' ? $modeCounts['adviser'].' teams you advise' : ($value === 'panel' ? $modeCounts['panel'].' defenses on your panel' : 'All teams and coordinator tools') }}"
                        @class(['flex items-center gap-1 rounded-full px-space-sm py-1 font-label-md text-label-md font-semibold transition-colors', 'bg-primary text-on-primary' => $mode === $value, 'text-secondary hover:text-on-surface' => $mode !== $value])>
                        <span class="material-symbols-outlined text-[16px]">{{ $icon }}</span><span class="hidden sm:inline">{{ $label }}</span>@if ($value !== 'coordinator')<span class="rounded-full bg-black/10 px-1.5 text-[11px] leading-4">{{ $modeCounts[$value] }}</span>@endif
                    </button>
                @endforeach
            </form>
        @endif

        {{-- Light, dark or system (awcodes/dimmer) --}}
        <div class="rounded-lg bg-surface-container-low p-0.5 text-on-surface-variant"><x-dimmer::controls /></div>

        @if (app(\App\Services\ChatService::class)->canChat(auth()->user()))
            <x-message-tray />
        @endif

        <x-notification-bell />

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="flex items-center gap-space-sm rounded-lg pl-space-xs hover:bg-surface-container" @click="open = ! open">
                <x-avatar :user="auth()->user()" size="h-8 w-8" />
                <span class="hidden flex-col text-left lg:flex">
                    <span class="font-label-md text-label-md font-semibold text-on-surface">{{ auth()->user()->name }}</span>
                    <span class="font-label-sm text-label-sm text-outline">{{ auth()->user()->email }}</span>
                </span>
                <span class="material-symbols-outlined hidden text-[18px] text-outline lg:inline">expand_more</span>
            </button>

            <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-48 rounded-lg bg-surface-container-lowest py-space-xs shadow-lg ring-1 ring-outline-variant/40">
                <a href="{{ route('profile') }}" class="block px-space-md py-space-sm font-body-md text-body-md text-on-surface hover:bg-surface-container-low">Profile</a>
                <a href="{{ route('settings') }}" class="block px-space-md py-space-sm font-body-md text-body-md text-on-surface hover:bg-surface-container-low">Settings</a>
                <button type="button" @click="open = false; $dispatch('confirm-logout')" class="block w-full px-space-md py-space-sm text-left font-body-md text-body-md text-on-surface hover:bg-surface-container-low">Log out</button>
            </div>
        </div>
    </div>
</header>

{{-- Asks before signing out. The button in the account menu opens it; Esc, Cancel or a click outside closes it. --}}
<div x-data="{ show: false }" x-on:confirm-logout.window="show = true; $nextTick(() => $refs.cancel.focus())" x-on:keydown.escape.window="show = false"
     x-show="show" x-cloak class="fixed inset-0 z-[90] flex items-center justify-center px-space-md" role="dialog" aria-modal="true" aria-labelledby="logout-title" aria-describedby="logout-text">
    <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-[2px]" @click="show = false"
         x-show="show" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    <div class="relative w-full max-w-sm rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl ring-1 ring-outline-variant/40"
         x-show="show" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-3 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary-fixed text-primary"><span class="material-symbols-outlined text-[24px]">logout</span></span>
        <h2 id="logout-title" class="mt-space-md font-heading text-[20px] font-semibold text-on-surface">Log out of Examinus Academy?</h2>
        <p id="logout-text" class="mt-1 font-body-md text-body-md text-secondary">You will need to sign in again to continue. Anything you are typing and have not saved will be lost.</p>

        <form method="POST" action="{{ route('logout') }}" class="mt-space-lg flex flex-col-reverse gap-space-sm sm:flex-row sm:justify-end">
            @csrf
            <button type="button" x-ref="cancel" @click="show = false" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant hover:bg-surface-container">Cancel</button>
            <button type="submit" class="rounded-full bg-primary px-space-md py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">Log out</button>
        </form>
    </div>
</div>
