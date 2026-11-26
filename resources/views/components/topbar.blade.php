<header class="fixed left-0 right-0 top-0 z-40 flex h-16 items-center justify-between bg-surface-container-lowest/90 px-space-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] backdrop-blur-xl lg:left-64 lg:px-space-lg">
    <div class="flex max-w-xl flex-1 items-center gap-space-sm">
        <button type="button" class="rounded-lg p-space-xs text-on-surface-variant hover:bg-surface-container lg:hidden" @click="nav = true" aria-label="Open menu">
            <span class="material-symbols-outlined">menu</span>
        </button>
        <div class="relative flex w-full items-center">
            <span class="material-symbols-outlined absolute left-space-sm text-[20px] text-outline">search</span>
            <input type="text" placeholder="Search projects, student IDs, manuscripts..."
                class="w-full rounded-lg border-0 bg-surface-container-low py-space-xs pl-10 pr-space-md font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary">
        </div>
    </div>

    <div class="flex items-center gap-space-md">
        <div class="hidden items-center gap-space-xs rounded-lg bg-surface-container px-space-sm py-space-xs text-on-surface-variant xl:flex">
            <span class="material-symbols-outlined text-[18px] text-primary">event</span>
            <span class="font-data-tabular text-data-tabular">{{ \App\Models\Term::current()?->label ?? config('academy.term_label') }}</span>
        </div>

        <button type="button" aria-label="Notifications" class="relative rounded-full p-space-xs text-on-surface-variant transition-colors hover:bg-surface-container">
            <span class="material-symbols-outlined text-[22px]">notifications</span>
        </button>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="flex items-center gap-space-sm rounded-lg pl-space-xs hover:bg-surface-container" @click="open = ! open">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md text-on-primary">
                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </span>
                <span class="hidden flex-col text-left lg:flex">
                    <span class="font-label-md text-label-md font-semibold text-on-surface">{{ auth()->user()->name }}</span>
                    <span class="font-label-sm text-label-sm text-outline">{{ auth()->user()->email }}</span>
                </span>
                <span class="material-symbols-outlined hidden text-[18px] text-outline lg:inline">expand_more</span>
            </button>

            <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-48 rounded-lg bg-surface-container-lowest py-space-xs shadow-lg ring-1 ring-outline-variant/40">
                <a href="{{ route('profile') }}" class="block px-space-md py-space-sm font-body-md text-body-md text-on-surface hover:bg-surface-container-low">Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full px-space-md py-space-sm text-left font-body-md text-body-md text-on-surface hover:bg-surface-container-low">Log out</button>
                </form>
            </div>
        </div>
    </div>
</header>
