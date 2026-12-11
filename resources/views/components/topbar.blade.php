<header x-show="! fullscreen" class="fixed left-0 right-0 top-0 z-40 flex h-16 items-center justify-between bg-surface-container-lowest/80 px-space-md backdrop-blur-xl transition-[left] duration-200 lg:px-space-lg" :class="collapsed ? 'lg:left-0' : 'lg:left-64'">
    <div class="flex flex-1 items-center gap-space-sm">
        <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl text-on-surface-variant ring-1 ring-transparent transition hover:bg-surface-container-low hover:ring-outline-variant/50" @click="toggleMenu()" :aria-label="collapsed ? 'Show menu' : 'Hide menu'" :title="collapsed ? 'Show menu' : 'Hide menu'">
            <span class="material-symbols-outlined">menu</span>
        </button>
        <button type="button" class="hidden h-10 w-10 items-center justify-center rounded-xl text-on-surface-variant ring-1 ring-transparent transition hover:bg-surface-container-low hover:ring-outline-variant/50 sm:flex" @click="toggleFullscreen()" :aria-label="fullscreen ? 'Exit full screen' : 'Full screen'" :title="fullscreen ? 'Exit full screen' : 'Full screen'">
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
            <div class="hidden items-center gap-space-xs rounded-full bg-surface-container-low py-1 pl-1 pr-space-sm text-on-surface ring-1 ring-outline-variant/50 xl:flex">
                <span class="flex h-7 w-7 items-center justify-center rounded-full text-white" style="background: linear-gradient(135deg,#6366f1,#ec4899)"><span class="material-symbols-outlined text-[16px]">event</span></span>
                <span class="font-data-tabular text-data-tabular font-semibold">{{ $viewingTerm?->label ?? config('academy.term_label') }}</span>
            </div>
        @else
            <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" class="flex items-center gap-space-xs rounded-full bg-surface-container-low py-1 pl-1 pr-space-sm font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant/50 transition hover:ring-primary/50" @click="open = ! open" :aria-expanded="open" aria-haspopup="listbox" title="Choose which term to look at">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-white" style="background: linear-gradient(135deg,#6366f1,#ec4899)"><span class="material-symbols-outlined text-[16px]">calendar_month</span></span>
                    <span>{{ $viewingTerm?->fullLabel() ?? config('academy.term_label') }}</span>
                    <span class="material-symbols-outlined text-[18px] text-outline">expand_more</span>
                </button>
                <ul x-show="open" x-cloak x-transition.opacity class="absolute right-0 z-50 mt-2 max-h-80 w-64 overflow-auto rounded-2xl bg-surface-container-lowest p-1 shadow-lg ring-1 ring-outline-variant/40" role="listbox">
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
            <button type="button" class="flex items-center gap-space-sm rounded-full bg-surface-container-low py-1 pl-1 pr-space-sm ring-1 ring-outline-variant/50 transition hover:ring-primary/50 lg:pr-space-md" @click="open = ! open" :aria-expanded="open" aria-haspopup="menu">
                <x-avatar :user="auth()->user()" size="h-8 w-8" />
                <span class="hidden flex-col text-left lg:flex">
                    <span class="font-label-md text-label-md font-semibold text-on-surface">{{ auth()->user()->name }}</span>
                    <span class="font-label-sm text-label-sm text-outline">{{ auth()->user()->email }}</span>
                </span>
                <span class="material-symbols-outlined hidden text-[18px] text-outline lg:inline">expand_more</span>
            </button>

            <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-64 overflow-hidden rounded-2xl bg-surface-container-lowest shadow-xl ring-1 ring-outline-variant/40" role="menu">
                <div class="flex items-center gap-space-sm border-b border-outline-variant/30 px-space-md py-space-sm" style="background: linear-gradient(135deg, var(--color-primary-fixed), var(--color-surface-container-lowest))">
                    <x-avatar :user="auth()->user()" size="h-10 w-10" />
                    <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ auth()->user()->name }}</div><div class="truncate font-label-sm text-label-sm text-secondary">{{ auth()->user()->email }}</div></div>
                </div>
                <div class="p-1">
                    <a href="{{ route('profile') }}" role="menuitem" class="flex items-center gap-space-sm rounded-xl px-space-sm py-space-xs font-body-md text-body-md text-on-surface hover:bg-surface-container-low"><span class="material-symbols-outlined text-[20px] text-outline">person</span>Profile</a>
                    <a href="{{ route('settings') }}" role="menuitem" class="flex items-center gap-space-sm rounded-xl px-space-sm py-space-xs font-body-md text-body-md text-on-surface hover:bg-surface-container-low"><span class="material-symbols-outlined text-[20px] text-outline">settings</span>Settings</a>
                    <button type="button" role="menuitem" @click="open = false; $dispatch('confirm-logout')" class="flex w-full items-center gap-space-sm rounded-xl px-space-sm py-space-xs text-left font-body-md text-body-md text-error hover:bg-error-container/40"><span class="material-symbols-outlined text-[20px]">logout</span>Log out</button>
                </div>
            </div>
        </div>
    </div>
    <span class="pointer-events-none absolute inset-x-0 bottom-0 h-px" style="background: linear-gradient(90deg, transparent, var(--color-primary-container), #ec4899, transparent); opacity:.35"></span>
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
