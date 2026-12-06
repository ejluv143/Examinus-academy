@php
    $items = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'student.dashboard', 'match' => 'student.dashboard'],
        ['label' => 'My Team', 'icon' => 'groups', 'route' => 'student.team.show', 'match' => 'student.team.*'],
        ['label' => 'Proposal', 'icon' => 'description', 'route' => 'student.project.show', 'match' => 'student.project.*'],
        ['label' => 'Submissions', 'icon' => 'upload_file', 'route' => 'student.submissions.index', 'match' => 'student.submissions.*'],
        ['label' => 'Test & Research Forms', 'icon' => 'fact_check', 'route' => 'student.instruments.index', 'match' => 'student.instruments.*'],
        ['label' => 'My Documents', 'icon' => 'article', 'route' => 'student.documents.index', 'match' => 'student.documents.*'],
        ['label' => 'Consultations', 'icon' => 'event_available', 'route' => 'student.consultations.index', 'match' => 'student.consultations.*'],
        ['label' => 'Progress Journal', 'icon' => 'edit_note', 'route' => 'student.journal.index', 'match' => 'student.journal.*'],
        ['label' => 'Peer Evaluation', 'icon' => 'reviews', 'route' => 'student.peer-evaluation.index', 'match' => 'student.peer-evaluation.*'],
        ['label' => 'Diagrams', 'icon' => 'account_tree', 'route' => 'student.diagrams.index', 'match' => 'student.diagrams.*'],
        ['label' => 'Announcements', 'icon' => 'campaign', 'route' => 'notices.index', 'match' => 'notices.*'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings', 'match' => 'settings'],
    ];
@endphp

<aside
    class="fixed left-0 top-0 z-50 flex h-full w-64 flex-col justify-between bg-inverse-surface text-inverse-on-surface shadow-[0_1px_8px_rgba(0,0,0,0.06)] transition-transform"
    :class="nav && ! fullscreen ? 'translate-x-0' : ((collapsed || fullscreen) ? '-translate-x-full' : '-translate-x-full lg:translate-x-0')"
    aria-label="Student navigation"
>
    <div class="flex flex-col overflow-y-auto">
        <div class="flex h-16 items-center gap-space-sm bg-inverse-surface px-space-md">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[20px]">school</span></div>
            <div class="flex flex-col">
                <span class="font-title-md text-title-md tracking-tight text-surface-container-lowest">Examinus</span>
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-surface-variant">Academy</span>
            </div>
        </div>

        <div class="px-space-md pb-space-xs pt-space-lg"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline-variant">Student</p></div>

        <nav class="flex flex-col space-y-space-xs px-space-sm">
            @foreach ($items as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                    @class([
                        'flex items-center gap-space-sm rounded-lg px-space-sm py-space-sm transition-colors',
                        'bg-primary-container font-semibold text-on-primary-container' => $active,
                        'text-surface-variant hover:bg-surface-container-high/20 hover:text-surface-container-lowest' => ! $active,
                    ])>
                    <span class="material-symbols-outlined text-[20px]">{{ $item['icon'] }}</span>
                    <span class="flex-1 font-body-md text-body-md font-medium">{{ $item['label'] }}</span>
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
