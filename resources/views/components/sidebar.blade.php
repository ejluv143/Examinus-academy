@php
    // Route name => null until that page exists. Role filtering comes with roles (phase 1).
    $items = [
        ['label' => 'Overview',          'icon' => 'dashboard',           'route' => 'dashboard'],
        ['label' => 'Projects',          'icon' => 'folder',              'route' => 'projects.index'],
        ['label' => 'My Capstone',       'icon' => 'school',              'route' => 'capstone.show'],
        ['label' => 'Submissions',       'icon' => 'upload_file',         'route' => 'submissions.index'],
        ['label' => 'Document Reviews',  'icon' => 'find_in_page',        'route' => 'reviews.show', 'badge' => 4],
        ['label' => 'Panel Assignments', 'icon' => 'group',               'route' => 'panels.index'],
        ['label' => 'Defense Schedules', 'icon' => 'calendar_today',      'route' => 'schedule.index'],
        ['label' => 'Evaluations',       'icon' => 'assignment_turned_in','route' => 'evaluations.index'],
        ['label' => 'Approvals',         'icon' => 'check_circle',        'route' => 'approvals.index', 'badge' => 2],
        ['label' => 'Reports',           'icon' => 'bar_chart',           'route' => 'reports.index'],
        ['label' => 'Settings',          'icon' => 'settings',            'route' => 'profile'],
    ];
@endphp

<aside
    class="fixed left-0 top-0 z-50 flex h-full w-64 flex-col justify-between bg-inverse-surface text-inverse-on-surface shadow-[0_1px_8px_rgba(0,0,0,0.06)] transition-transform lg:translate-x-0"
    :class="nav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    aria-label="Main navigation"
>
    <div class="flex flex-col overflow-y-auto">
        <div class="flex h-16 items-center gap-space-sm bg-inverse-surface px-space-md">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-container text-on-primary">
                <span class="material-symbols-outlined text-[20px]">school</span>
            </div>
            <div class="flex flex-col">
                <span class="font-title-md text-title-md tracking-tight text-surface-container-lowest">Examinus</span>
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-surface-variant">Academy</span>
            </div>
        </div>

        <div class="px-space-md pb-space-xs pt-space-lg">
            <p class="font-label-sm text-label-sm uppercase tracking-wider text-outline-variant">Capstone Management</p>
        </div>

        <nav class="flex flex-col space-y-space-xs px-space-sm">
            @foreach ($items as $item)
                @php
                    $href = $item['route'] ? route($item['route']) : '#';
                    $active = $item['route'] && request()->routeIs($item['route']);
                @endphp
                <a
                    href="{{ $href }}"
                    @if ($active) aria-current="page" @endif
                    @class([
                        'flex items-center gap-space-sm rounded-lg px-space-sm py-space-sm transition-colors',
                        'bg-primary-container font-semibold text-on-primary-container' => $active,
                        'text-surface-variant hover:bg-surface-container-high/20 hover:text-surface-container-lowest' => ! $active,
                        'opacity-70' => ! $item['route'],
                    ])
                >
                    <span class="material-symbols-outlined text-[20px]">{{ $item['icon'] }}</span>
                    <span class="flex-1 font-body-md text-body-md">{{ $item['label'] }}</span>
                    @isset($item['badge'])
                        <span class="rounded-full bg-secondary-container px-space-xs py-0.5 font-label-sm text-label-sm text-on-secondary-container">{{ $item['badge'] }}</span>
                    @endisset
                </a>
            @endforeach
        </nav>
    </div>

    <div class="p-space-md">
        <div class="flex items-center justify-between rounded-lg bg-inverse-surface/60 p-space-sm">
            <div class="flex flex-col">
                <span class="font-label-sm text-label-sm text-outline-variant">School of IT</span>
                <span class="font-data-tabular text-data-tabular text-surface-container-lowest">San Isidro College</span>
            </div>
            <span class="material-symbols-outlined text-[18px] text-outline-variant">verified</span>
        </div>
    </div>
</aside>
