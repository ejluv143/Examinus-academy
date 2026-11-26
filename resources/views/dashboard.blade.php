@php
    use App\Support\SampleDashboard as Sample;

    $k = Sample::kpis();
    $total = collect(Sample::milestones())->sum('count');
@endphp

<x-app-layout>
    <x-slot name="title">Overview</x-slot>

    <div class="mx-auto w-full max-w-7xl space-y-space-lg p-space-lg">

        {{-- Header and quick actions --}}
        <div class="flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
            <div>
                <div class="mb-1 flex items-center gap-space-xs">
                    <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-primary">Institutional Governance</span>
                    <span class="h-1 w-1 rounded-full bg-outline"></span>
                    <span class="font-label-sm text-label-sm text-secondary">School of Information Technology</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Capstone Coordinator Dashboard</h1>
                <p class="mt-0.5 font-body-md text-body-md text-secondary">{{ config('academy.term_label') }} · Overview and action items</p>
                <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-error-container px-2 py-0.5 font-label-sm text-[10px] font-bold uppercase text-on-error-container">
                    <span class="material-symbols-outlined text-[12px]">science</span> Sample data
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-space-xs sm:gap-space-sm">
                @foreach ([['how_to_reg', 'Assign Panel'], ['event_available', 'Schedule Defense'], ['file_present', 'View Submissions']] as [$icon, $label])
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container-lowest px-space-md py-2 font-label-md text-label-md text-on-surface shadow-sm transition-all hover:bg-surface-container-low">
                        <span class="material-symbols-outlined text-[18px] text-tertiary">{{ $icon }}</span>
                        <span>{{ $label }}</span>
                    </button>
                @endforeach
                <button type="button" class="flex items-center gap-space-xs rounded-lg bg-primary-container px-space-md py-2 font-label-md text-label-md text-on-primary shadow-md transition-all hover:bg-primary">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>Create Project</span>
                </button>
            </div>
        </div>

        {{-- KPI cards --}}
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Total Projects</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-fixed/40 text-primary"><span class="material-symbols-outlined text-[16px]">folder_copy</span></div>
                </div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $k['total'] }}</div>
                    <div class="mt-2 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px] text-primary">trending_up</span>
                        <span class="font-data-tabular text-data-tabular font-semibold text-primary">{{ $k['total_change'] }}</span>
                        <span class="font-body-sm text-body-sm text-outline">vs last term</span>
                    </div>
                </div>
                <div class="mt-3 flex h-6 items-end gap-1 pt-2">
                    @foreach (['h-2', 'h-3', 'h-3.5', 'h-4', 'h-5'] as $h)
                        <div class="w-1/6 {{ $h }} rounded-full bg-primary-fixed-dim"></div>
                    @endforeach
                    <div class="h-6 w-1/6 rounded-full bg-primary"></div>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Active Teams</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-container-high text-tertiary"><span class="material-symbols-outlined text-[16px]">hourglass_top</span></div>
                </div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $k['active'] }}</div>
                    <div class="mt-2 flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-tertiary"></span><span class="font-body-sm text-body-sm font-medium text-secondary">In progress</span></div>
                </div>
                <div class="mt-3 pt-2">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-1.5 rounded-full bg-tertiary" style="width: {{ $k['active_pct'] }}%"></div></div>
                    <span class="mt-1 block font-data-tabular text-[11px] text-outline">{{ $k['active_pct'] }}% active</span>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Pending Reviews</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-error-container text-error"><span class="material-symbols-outlined text-[16px]">rate_review</span></div>
                </div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $k['pending_reviews'] }}</div>
                    <div class="mt-2"><span class="rounded-full bg-error-container px-1.5 py-0.5 font-label-sm text-[10px] font-bold text-error">{{ $k['urgent'] }} urgent &gt; 5d</span></div>
                </div>
                <div class="mt-3 flex items-center justify-between pt-2 text-secondary">
                    <span class="font-body-sm text-body-sm">Needs triage</span>
                    <span class="material-symbols-outlined text-[16px] text-error">arrow_forward</span>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">With Students</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-secondary-container text-on-secondary-container"><span class="material-symbols-outlined text-[16px]">edit_note</span></div>
                </div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $k['with_students'] }}</div>
                    <div class="mt-2"><span class="font-body-sm text-body-sm text-secondary">For revision</span></div>
                </div>
                <div class="mt-3 pt-2">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-1.5 rounded-full bg-secondary" style="width: {{ $k['with_students_pct'] }}%"></div></div>
                    <span class="mt-1 block font-data-tabular text-[11px] text-outline">Avg turnaround {{ $k['turnaround'] }} days</span>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Scheduled Defenses</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-container-high text-primary"><span class="material-symbols-outlined text-[16px]">record_voice_over</span></div>
                </div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $k['defenses'] }}</div>
                    <div class="mt-2"><span class="font-body-sm text-body-sm font-medium text-primary">Next 14 days</span></div>
                </div>
                <div class="mt-3 flex items-center gap-2 pt-2">
                    <span class="rounded bg-surface-container px-1.5 py-0.5 font-label-sm text-[11px] text-on-surface">{{ $k['proposal'] }} Proposal</span>
                    <span class="rounded bg-primary-fixed px-1.5 py-0.5 font-label-sm text-[11px] font-semibold text-primary">{{ $k['final'] }} Final</span>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Cleared &amp; Approved</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-container-high text-tertiary-container"><span class="material-symbols-outlined text-[16px]">verified</span></div>
                </div>
                <div class="mt-2">
                    <div class="font-display-lg text-display-lg font-bold leading-none text-on-surface">{{ $k['cleared'] }}</div>
                    <div class="mt-2"><span class="font-body-sm text-body-sm font-medium text-secondary">Ready for binding</span></div>
                </div>
                <div class="mt-3 pt-2">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-1.5 rounded-full bg-primary" style="width: {{ $k['cleared_pct'] }}%"></div></div>
                    <span class="mt-1 block font-data-tabular text-[11px] text-outline">{{ $k['cleared_pct'] }}% of all projects</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
            {{-- Left column --}}
            <div class="space-y-space-lg lg:col-span-8">

                {{-- Attention table --}}
                <div class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                    <div class="flex flex-col justify-between gap-space-sm bg-surface-container-low/50 p-space-md sm:flex-row sm:items-center">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 animate-pulse rounded-full bg-error"></span>
                                <h2 class="font-headline-sm text-headline-sm text-on-surface">Projects Requiring Attention</h2>
                            </div>
                            <p class="font-body-sm text-body-sm text-secondary">Milestone bottlenecks, overdue reviews, and panel alerts</p>
                        </div>
                        <div class="flex items-center gap-space-xs">
                            <button type="button" class="rounded-lg bg-surface-container px-2.5 py-1.5 font-label-sm text-label-sm text-on-surface-variant transition-colors hover:bg-surface-container-high">Filter stage</button>
                            <button type="button" class="rounded-lg bg-surface-container px-2.5 py-1.5 font-label-sm text-label-sm text-on-surface-variant transition-colors hover:bg-surface-container-high">Export</button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                                    <th class="px-space-md py-3">Project</th>
                                    <th class="px-space-sm py-3">Program</th>
                                    <th class="px-space-sm py-3">Stage</th>
                                    <th class="px-space-sm py-3">Flag</th>
                                    <th class="px-space-md py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="font-body-sm text-body-sm text-on-surface">
                                @foreach (Sample::attention() as $row)
                                    <tr class="transition-colors hover:bg-surface-container-low/60">
                                        <td class="px-space-md py-3.5">
                                            <div class="flex flex-col">
                                                <span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $row['code'] }}</span>
                                                <span class="line-clamp-1 font-title-md text-[13px] font-semibold text-on-surface">{{ $row['title'] }}</span>
                                                <span class="text-[12px] text-outline">Lead: {{ $row['lead'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-space-sm py-3.5"><span class="rounded bg-surface-container px-2 py-0.5 font-label-sm text-label-sm text-on-surface-variant">{{ $row['dept'] }}</span></td>
                                        <td class="px-space-sm py-3.5">
                                            <span @class([
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                                'bg-surface-container-highest text-tertiary' => $row['tone'] === 'primary',
                                                'bg-secondary-container text-on-secondary-container' => $row['tone'] !== 'primary',
                                            ])>{{ $row['stage'] }}</span>
                                        </td>
                                        <td class="px-space-sm py-3.5">
                                            <div @class([
                                                'flex items-center gap-1.5 text-[12px] font-medium',
                                                'text-error' => $row['flag_tone'] === 'error',
                                                'text-secondary' => $row['flag_tone'] === 'secondary',
                                                'text-tertiary' => $row['flag_tone'] === 'tertiary',
                                            ])>
                                                <span class="material-symbols-outlined text-[16px]">{{ $row['flag_icon'] }}</span>
                                                <span>{{ $row['flag'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-space-md py-3.5 text-right">
                                            <button type="button" @class([
                                                'rounded px-2.5 py-1 font-label-sm text-label-sm transition-colors',
                                                'bg-primary-container text-on-primary hover:bg-primary' => $row['action_style'] === 'primary',
                                                'bg-tertiary text-on-primary hover:bg-on-tertiary-fixed-variant' => $row['action_style'] === 'tertiary',
                                                'bg-surface-container text-on-surface hover:bg-surface-container-high' => $row['action_style'] === 'neutral',
                                            ])>{{ $row['action'] }}</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Milestone distribution --}}
                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Cohort Milestone Distribution</h2>
                        <p class="font-body-sm text-body-sm text-secondary">Breakdown of all {{ $total }} enrolled projects by stage</p>
                    </div>
                    <div class="flex h-4 w-full overflow-hidden rounded-full bg-surface-container">
                        @foreach (Sample::milestones() as $m)
                            <div class="h-full {{ $m['bar'] }}" style="width: {{ $m['pct'] }}%" title="{{ $m['label'] }}: {{ $m['count'] }} projects"></div>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-2 gap-space-sm pt-2 sm:grid-cols-5">
                        @foreach (Sample::milestones() as $m)
                            <div class="flex flex-col justify-between rounded-lg bg-surface-container-low p-2.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-sm {{ $m['bar'] }}"></span>
                                    <span class="font-label-sm text-[11px] text-secondary">{{ $m['label'] }}</span>
                                </div>
                                <div class="mt-2 flex items-baseline justify-between">
                                    <span class="font-headline-sm text-[16px] font-bold text-on-surface">{{ $m['count'] }}</span>
                                    <span class="font-data-tabular text-[11px] text-outline">{{ number_format($m['count'] / $total * 100, 1) }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Recent submissions --}}
                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface">Recent Deliverable Submissions</h2>
                            <p class="font-body-sm text-body-sm text-secondary">Latest manuscript chapters and revised documents</p>
                        </div>
                        <a href="#" class="flex items-center gap-1 font-label-sm text-label-sm font-semibold text-primary hover:underline">
                            <span>View all</span><span class="material-symbols-outlined text-[16px]">chevron_right</span>
                        </a>
                    </div>
                    <div class="space-y-space-xs">
                        @foreach (Sample::submissions() as $s)
                            <div class="flex flex-col justify-between gap-space-sm rounded-lg bg-surface-container-low/50 p-space-sm transition-colors hover:bg-surface-container-low sm:flex-row sm:items-center">
                                <div class="flex items-start gap-space-sm">
                                    <div @class([
                                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                                        'bg-primary-container text-on-primary' => $s['primary'],
                                        'bg-surface-container-highest text-tertiary' => ! $s['primary'],
                                    ])><span class="material-symbols-outlined text-[20px]">{{ $s['icon'] }}</span></div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-title-md text-[14px] font-semibold text-on-surface">{{ $s['file'] }}</span>
                                            <span class="rounded bg-surface-container px-1.5 py-0.5 font-label-sm text-[10px] text-on-surface-variant">{{ $s['meta'] }}</span>
                                        </div>
                                        <div class="mt-0.5 flex items-center gap-2 font-body-sm text-[12px] text-secondary">
                                            <span class="font-semibold text-on-surface">{{ $s['code'] }}</span>
                                            <span>• {{ $s['by'] }}</span>
                                            <span class="h-1 w-1 rounded-full bg-outline"></span>
                                            <span class="font-data-tabular">{{ $s['when'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" @class([
                                    'flex shrink-0 items-center gap-1 rounded-lg px-3 py-1.5 font-label-sm text-label-sm transition-colors sm:self-center',
                                    'bg-primary-container text-on-primary shadow-sm hover:bg-primary' => $s['primary'],
                                    'bg-surface-container text-on-surface hover:bg-surface-container-high' => ! $s['primary'],
                                ])>
                                    <span class="material-symbols-outlined text-[16px]">{{ $s['action_icon'] }}</span><span>{{ $s['action'] }}</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right column --}}
            <div class="space-y-space-lg lg:col-span-4">

                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-primary-container to-tertiary p-space-md text-on-primary shadow-md">
                    <div class="relative z-10 flex flex-col gap-space-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-on-primary-container">Institutional Deadline</span>
                            <span class="rounded-full bg-surface-container-lowest/20 px-2 py-0.5 font-label-sm text-[10px] font-bold text-on-primary">Term hard stop</span>
                        </div>
                        <h3 class="mt-1 font-headline-sm text-headline-sm font-bold text-on-primary">Final Manuscript Bound Copy Submission</h3>
                        <p class="font-body-sm text-body-sm text-on-primary-container">Date set by the Dean's Office</p>
                        <div class="mt-3 flex items-center justify-between rounded-lg bg-surface-container-lowest/15 p-space-sm">
                            <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px]">timer</span><span class="font-title-md text-[13px] font-semibold">Time remaining</span></div>
                            <span class="font-data-tabular text-data-tabular font-bold text-on-primary">18 days, 6 hours</span>
                        </div>
                    </div>
                    <div class="pointer-events-none absolute -bottom-6 -right-6 h-32 w-32 rounded-full bg-surface-container-lowest/10 blur-xl"></div>
                </div>

                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-primary">calendar_month</span>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface">Upcoming Defenses</h2>
                        </div>
                        <a href="#" class="font-label-sm text-label-sm font-semibold text-primary hover:underline">Calendar</a>
                    </div>
                    <div class="space-y-space-sm">
                        @foreach (Sample::defenses() as $d)
                            <div class="flex flex-col gap-2 rounded-lg bg-surface-container-low p-space-sm">
                                <div class="flex items-start justify-between">
                                    <span @class([
                                        'rounded px-2 py-0.5 font-label-sm text-[10px] font-bold uppercase tracking-wider',
                                        'bg-primary-fixed text-primary' => $d['final'],
                                        'bg-secondary-container text-on-secondary-container' => ! $d['final'],
                                    ])>{{ $d['kind'] }}</span>
                                    <span class="font-data-tabular text-data-tabular font-semibold text-primary">{{ $d['when'] }}</span>
                                </div>
                                <div>
                                    <h4 class="line-clamp-1 font-title-md text-[13px] font-semibold text-on-surface">{{ $d['title'] }}</h4>
                                    <p class="font-body-sm text-[12px] text-secondary">{{ $d['group'] }} • Panel chair: {{ $d['chair'] }}</p>
                                </div>
                                <div class="flex items-center justify-between border-t border-outline-variant/10 pt-1 text-[12px] text-outline">
                                    <div class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">{{ $d['venue_icon'] }}</span><span>{{ $d['venue'] }}</span></div>
                                    <button type="button" class="font-label-sm font-semibold text-primary hover:underline">Open dossier</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Faculty Activity</h2>
                    <div class="relative space-y-space-md pl-6 before:absolute before:bottom-2 before:left-2 before:top-2 before:w-0.5 before:bg-surface-container">
                        @foreach (Sample::activity() as $a)
                            <div class="relative flex flex-col gap-1">
                                <span class="absolute -left-6 top-1 h-2.5 w-2.5 rounded-full {{ $a['dot'] }} ring-4 ring-surface-container-lowest"></span>
                                <div class="flex items-center justify-between">
                                    <span class="font-title-md text-[13px] font-semibold text-on-surface">{{ $a['who'] }}</span>
                                    <span class="font-data-tabular text-[11px] text-outline">{{ $a['when'] }}</span>
                                </div>
                                <p class="font-body-sm text-body-sm text-secondary">
                                    {{ $a['what'] }}
                                    @if ($a['code'])<span class="font-medium text-on-surface">{{ $a['code'] }}</span>{{ $a['rest'] }}@endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
