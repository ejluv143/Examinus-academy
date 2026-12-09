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
        @php
            $viewingTerm = \App\Models\Term::viewing();
            $isStudent = auth()->user()->role->value === 'student';
            $termChoices = \App\Models\Term::query()->when($isStudent, fn ($q) => $q->where('is_current', true))->orderByDesc('school_year')->orderByDesc('semester')->orderBy('track')->get();
        @endphp
        @if ($termChoices->count() < 2 && $isStudent || $termChoices->isEmpty())
            <div class="hidden items-center gap-space-xs rounded-lg bg-surface-container px-space-sm py-space-xs text-on-surface-variant xl:flex">
                <span class="material-symbols-outlined text-[18px] text-primary">event</span>
                <span class="font-data-tabular text-data-tabular">{{ $viewingTerm?->label ?? config('academy.term_label') }}</span>
            </div>
        @else
            <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" class="flex items-center gap-space-xs rounded-full bg-primary-container/30 px-space-sm py-space-xs font-label-md text-label-md font-semibold text-primary hover:bg-primary-container/50" @click="open = ! open" :aria-expanded="open" aria-haspopup="listbox" title="Choose which term to look at">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                    <span>{{ $viewingTerm?->fullLabel() ?? config('academy.term_label') }}</span>
                    <span class="material-symbols-outlined text-[18px]">expand_more</span>
                </button>
                <ul x-show="open" x-cloak x-transition.opacity class="absolute right-0 z-50 mt-1 max-h-80 w-64 overflow-auto rounded-xl bg-surface-container-lowest p-1 shadow-lg ring-1 ring-outline-variant/40" role="listbox">
                    @foreach ($termChoices as $t)
                        <li>
                            <form method="POST" action="{{ route('term.select') }}">@csrf
                                <input type="hidden" name="term" value="{{ $t->id }}">
                                <button class="flex w-full items-center justify-between gap-space-sm rounded-lg px-space-sm py-space-xs text-left font-body-md text-body-md hover:bg-surface-container {{ $t->id === $viewingTerm?->id ? 'font-semibold text-primary' : 'text-on-surface' }}" role="option" aria-selected="{{ $t->id === $viewingTerm?->id ? 'true' : 'false' }}">
                                    <span>{{ $t->fullLabel() }}</span>
                                    @if ($t->is_current)<span class="rounded-full bg-emerald-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-emerald-800">Current</span>@endif
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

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
