@php
    use App\Support\SampleProjects as Sample;

    $rows = Sample::all();
    $counts = Sample::stageCounts($rows);
    $approved = count(array_filter($rows, fn ($r) => $r['status'] === 'approved'));
    $revision = count(array_filter($rows, fn ($r) => $r['status'] === 'revision'));
    $review = count(array_filter($rows, fn ($r) => in_array($r['status'], ['adviser_review', 'panel_review'], true)));
@endphp

<x-app-layout>
    <x-slot name="title">Projects</x-slot>

    <div
        x-data="{ stage: 'all', status: 'all', q: '', visible: {{ count($rows) }},
            count() { this.$nextTick(() => { this.visible = [...this.$root.querySelectorAll('tbody tr[data-row]')].filter(r => r.style.display !== 'none').length }) },
            reset() { this.stage = 'all'; this.status = 'all'; this.q = ''; this.count() } }"
        x-effect="stage; status; q; count()"
        class="flex w-full flex-col"
    >
        {{-- Header and actions --}}
        <div class="px-space-lg pb-space-md pt-space-lg">
            <div class="flex flex-col gap-space-md lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="mb-1 flex items-center gap-space-sm">
                        <span class="font-label-sm text-label-sm font-bold uppercase tracking-wider text-primary">Academic Governance Registry</span>
                        <span class="inline-block h-1 w-1 rounded-full bg-outline-variant"></span>
                        <span class="font-label-sm text-label-sm text-secondary">{{ config('academy.term_label') }}</span>
                    </div>
                    <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Capstone Projects</h1>
                    <p class="mt-0.5 max-w-2xl font-body-md text-body-md text-on-surface-variant">Registry of student research and capstone projects, adviser assignments, and defense status.</p>
                    <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-error-container px-2 py-0.5 font-label-sm text-[10px] font-bold uppercase text-on-error-container">
                        <span class="material-symbols-outlined text-[12px]">science</span> Sample data
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs self-start sm:gap-space-sm lg:self-center">
                    <button type="button" class="group flex items-center gap-space-xs rounded-lg bg-surface-container-low px-space-md py-2 font-label-md text-label-md text-on-surface transition-all hover:bg-surface-container hover:shadow-sm">
                        <span class="material-symbols-outlined text-[18px] text-secondary transition-colors group-hover:text-primary">file_download</span>
                        <span>Export CSV/PDF</span>
                    </button>
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container-low px-space-md py-2 font-label-md text-label-md text-on-surface transition-all hover:bg-surface-container">
                        <span class="material-symbols-outlined text-[18px] text-secondary">tune</span>
                        <span>Bulk Actions</span>
                        <span class="material-symbols-outlined text-[16px] text-outline">expand_more</span>
                    </button>
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-primary-container px-space-lg py-2 font-label-md text-label-md text-on-primary shadow-sm transition-all hover:bg-primary hover:shadow">
                        <span class="material-symbols-outlined text-[18px]">add_circle</span>
                        <span class="font-semibold">Register New Project</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Metrics --}}
        <div class="px-space-lg pb-space-md">
            <div class="grid grid-cols-2 gap-space-sm md:grid-cols-4">
                @foreach ([
                    ['folder_special', 'bg-primary-fixed/50 text-primary', $counts['all'], 'Registered projects'],
                    ['rate_review', 'bg-surface-container text-tertiary', $review, 'In review'],
                    ['pending_actions', 'bg-secondary-container/50 text-secondary', $revision, 'Pending revisions'],
                    ['verified', 'bg-surface-container-high/60 text-primary', $approved, 'Approved'],
                ] as [$icon, $tone, $value, $label])
                    <div class="flex items-center gap-space-md rounded-lg bg-surface-container-lowest p-space-sm shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg {{ $tone }}"><span class="material-symbols-outlined text-[22px]">{{ $icon }}</span></div>
                        <div>
                            <div class="font-headline-sm text-headline-sm text-on-surface">{{ $value }}</div>
                            <div class="font-label-sm text-label-sm text-outline">{{ $label }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Stage tabs --}}
        <div class="px-space-lg">
            <div class="flex items-center gap-1 overflow-x-auto pb-1">
                @foreach (['all' => 'All'] + Sample::STAGES as $key => $label)
                    <button type="button" @click="stage = '{{ $key }}'"
                        :class="stage === '{{ $key }}' ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface font-medium'"
                        class="flex items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 font-label-md text-label-md transition-colors">
                        <span>{{ $label }}</span>
                        <span class="rounded-full bg-black/10 px-1.5 font-data-tabular text-[11px]">{{ $counts[$key] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Search and filters --}}
        <div class="px-space-lg pb-space-md pt-space-sm">
            <div class="flex flex-col items-stretch gap-space-sm rounded-xl bg-surface-container-lowest p-space-sm shadow-sm md:flex-row md:items-center">
                <div class="relative flex-1">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-outline">search</span>
                    <input type="text" x-model.debounce.150ms="q" placeholder="Search by code, title, student name, or adviser..."
                        class="w-full rounded-lg border-0 bg-surface-container-low py-2 pl-9 pr-4 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div class="flex flex-wrap items-center gap-space-xs sm:gap-space-sm">
                    <div class="relative min-w-[160px]">
                        <select x-model="status" class="w-full cursor-pointer appearance-none rounded-lg border-0 bg-surface-container-low py-2 pl-3 pr-8 font-body-sm text-body-sm text-on-surface hover:bg-surface-container focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="all">All Statuses</option>
                            @foreach (Sample::STATUSES as $key => [$label])
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[16px] text-outline">filter_list</span>
                    </div>
                    <button type="button" @click="reset()" title="Clear filters" class="rounded-lg bg-surface-container-low p-2 text-outline transition-colors hover:bg-surface-container hover:text-on-surface">
                        <span class="material-symbols-outlined text-[18px]">refresh</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="px-space-lg pb-space-lg">
            <div class="w-full overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="h-10 bg-surface-container-low">
                                <th class="w-10 px-4 py-2">
                                    <input type="checkbox" aria-label="Select all"
                                        @change="$root.querySelectorAll('tbody tr[data-row]:not([style*=none]) input[type=checkbox]').forEach(c => c.checked = $event.target.checked)"
                                        class="h-4 w-4 cursor-pointer rounded text-primary focus:ring-0">
                                </th>
                                @foreach ([['Code', ''], ['Project Title & Abstract', 'min-w-[280px]'], ['Student Group', 'min-w-[190px]'], ['Adviser', 'min-w-[180px]'], ['Panel Chair', 'min-w-[160px]'], ['Stage', ''], ['Status', ''], ['Updated', '']] as [$h, $w])
                                    <th class="px-3 py-2 font-label-sm text-label-sm uppercase tracking-wider text-outline {{ $w }}">{{ $h }}</th>
                                @endforeach
                                <th class="px-4 py-2 text-right font-label-sm text-label-sm uppercase tracking-wider text-outline">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-low font-body-sm text-body-sm text-on-surface">
                            @foreach ($rows as $r)
                                @php
                                    [$statusLabel, $statusClass, $dot] = Sample::STATUSES[$r['status']];
                                    $haystack = mb_strtolower(implode(' ', [$r['code'], $r['title'], $r['group'], $r['adviser'], $r['chair'], implode(' ', $r['members']), implode(' ', $r['tags'])]));
                                    $shown = array_slice($r['members'], 0, 3);
                                    $extra = count($r['members']) - count($shown);
                                @endphp
                                <tr data-row class="group transition-colors hover:bg-surface-container-low/70"
                                    data-text="{{ $haystack }}"
                                    x-show="(stage === 'all' || stage === '{{ $r['stage'] }}') && (status === 'all' || status === '{{ $r['status'] }}') && ($el.dataset.text.includes(q.trim().toLowerCase()))">
                                    <td class="w-10 px-4 py-3 align-top"><input type="checkbox" class="mt-1 h-4 w-4 cursor-pointer rounded text-primary focus:ring-0" aria-label="Select {{ $r['code'] }}"></td>
                                    <td class="whitespace-nowrap px-3 py-3 align-top"><span class="rounded bg-primary-fixed/40 px-2 py-0.5 font-data-tabular text-data-tabular font-semibold text-primary">{{ $r['code'] }}</span></td>
                                    <td class="px-4 py-3 align-top">
                                        <a href="#" class="block font-title-md text-body-md font-semibold leading-snug text-on-surface transition-colors hover:text-primary">{{ $r['title'] }}</a>
                                        <p class="mt-0.5 line-clamp-1 font-body-sm text-body-sm text-outline">{{ $r['abstract'] }}</p>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                            @foreach ($r['tags'] as $tag)
                                                <span class="rounded bg-surface-container px-1.5 py-0.5 font-label-sm text-[10px] font-medium text-on-surface-variant">{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="flex items-center gap-2">
                                            <div class="flex -space-x-2 overflow-hidden">
                                                @foreach ($shown as $m)
                                                    <span title="{{ $m }}" class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-primary-fixed text-[10px] font-semibold text-on-primary-fixed-variant ring-2 ring-surface-container-lowest">{{ Sample::initials($m) }}</span>
                                                @endforeach
                                                @if ($extra > 0)
                                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-secondary-container text-[11px] font-semibold text-on-secondary-fixed ring-2 ring-surface-container-lowest">+{{ $extra }}</span>
                                                @endif
                                            </div>
                                            <div>
                                                <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $r['group'] }}</div>
                                                <div class="font-body-sm text-[11px] text-outline">Lead: {{ $r['lead'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-label-md text-label-md font-medium text-on-surface">{{ $r['adviser'] }}</div>
                                        <span class="inline-block font-label-sm text-[11px] font-medium text-tertiary">{{ $r['adviser_dept'] }}</span>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-label-md text-label-md text-on-surface">{{ $r['chair'] }}</div>
                                        <div class="font-body-sm text-[11px] text-outline">Chair + {{ $r['panel'] - 1 }} members</div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 align-top"><span class="rounded-full bg-surface-container-high px-2.5 py-1 font-label-sm text-label-sm font-medium text-on-surface-variant">{{ Sample::STAGES[$r['stage']] }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-3 align-top">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold ring-1 {{ $statusClass }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 align-top font-data-tabular text-data-tabular text-outline">{{ $r['updated'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right align-top">
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button" title="Review document" class="rounded p-1.5 text-secondary transition-colors hover:bg-surface-container hover:text-primary"><span class="material-symbols-outlined text-[18px]">find_in_page</span></button>
                                            <button type="button" title="Schedule defense" class="rounded p-1.5 text-secondary transition-colors hover:bg-surface-container hover:text-primary"><span class="material-symbols-outlined text-[18px]">calendar_add_on</span></button>
                                            <button type="button" title="More options" class="rounded p-1.5 text-outline transition-colors hover:bg-surface-container hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">more_vert</span></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            <tr x-show="visible === 0" x-cloak>
                                <td colspan="10" class="px-4 py-12 text-center">
                                    <span class="material-symbols-outlined text-[32px] text-outline-variant">search_off</span>
                                    <p class="mt-1 font-body-md text-body-md text-on-surface-variant">No projects match these filters.</p>
                                    <button type="button" @click="reset()" class="mt-2 font-label-md text-label-md font-semibold text-primary hover:underline">Clear filters</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex items-center justify-between bg-surface-container-low/50 px-space-md py-3">
                    <span class="font-body-sm text-body-sm text-on-surface-variant">
                        Showing <span class="font-semibold text-on-surface" x-text="visible"></span> of <span class="font-semibold text-on-surface">{{ count($rows) }}</span> projects
                    </span>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
