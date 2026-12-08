@php
    use App\Support\FacultyMode;

    $user = auth()->user();
    $modes = FacultyMode::available($user);
    $mode = FacultyMode::current($user);
    $counts = FacultyMode::counts($user);
    $all = ['adviser' => ['Adviser', 'supervisor_account', $counts['adviser'].' teams you advise'], 'panel' => ['Panel', 'gavel', $counts['panel'].' defenses on your panel'], 'coordinator' => ['Coordinator', 'dashboard', 'All teams and coordinator tools']];
    $options = collect($all)->only($modes);
@endphp

{{-- A teacher is often an adviser and a panelist (and sometimes the coordinator): the working view is chosen here, at the top of the sidebar. --}}
@if ($options->count() > 1)
    <div class="relative mx-3 mb-2" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" role="group" aria-label="Working as">
        <div class="sb-user !m-0">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-container text-on-primary-container"><span class="material-symbols-outlined text-[20px]">{{ $all[$mode][1] }}</span></span>
            <span class="flex min-w-0 flex-1 flex-col leading-tight">
                <span class="sb-user-role uppercase tracking-wider">Working as</span>
                <span class="sb-user-name truncate">{{ $all[$mode][0] }}</span>
            </span>
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" aria-label="Switch view" title="Switch view" class="sb-theme-btn flex h-9 w-9 items-center justify-center rounded-xl transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <span class="material-symbols-outlined text-[22px]">more_horiz</span>
            </button>
        </div>

        <form method="POST" action="{{ route('mode.update') }}" data-no-spinner x-show="open" x-cloak x-transition class="theme-menu absolute left-full top-0 z-[60] ml-5 w-72 overflow-hidden rounded-2xl bg-surface-container-lowest p-space-xs shadow-xl ring-1 ring-outline-variant/40" role="menu">
            @csrf
            @foreach ($options as $value => [$label, $icon, $hint])
                <button type="submit" name="mode" value="{{ $value }}" role="menuitemradio" aria-checked="{{ $mode === $value ? 'true' : 'false' }}" @class(['flex w-full items-center gap-space-sm rounded-xl px-space-sm py-space-sm text-left transition-colors hover:bg-surface-container-low', 'bg-primary-fixed/40' => $mode === $value])>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-surface-container-high text-on-surface"><span class="material-symbols-outlined text-[20px]">{{ $icon }}</span></span>
                    <span class="min-w-0 flex-1"><span class="block font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="block truncate font-body-sm text-[12px] text-secondary">{{ $hint }}</span></span>
                    @if ($mode === $value)<span class="material-symbols-outlined text-[20px] text-primary">check_circle</span>@endif
                </button>
            @endforeach
        </form>
    </div>
@endif
