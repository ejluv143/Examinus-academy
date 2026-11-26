@php
    use App\Support\SampleReports as Sample;

    $t = Sample::totals();
    $cats = Sample::categories();
    $clearance = round($t['cleared'] / $t['teams'] * 100, 1);
    $firstTime = round($t['accepted'] / $t['defended'] * 100, 1);
    $consulted = round($t['consulted'] / $t['teams'] * 100, 1);
    $tabs = ['results' => 'Results and grades', 'progress' => 'Progress and deliverables', 'people' => 'Advisers and panels', 'compliance' => 'Compliance'];
    $avgPanels = round(collect(Sample::faculty())->avg(2), 1);
    $bar = fn ($n, $total) => $total ? round($n / $total * 100) : 0;
@endphp

<x-app-layout>
    <x-slot name="title">Reports</x-slot>

    <div class="flex w-full flex-col" x-data="{ tab: 'results', cat: 'all' }">

        {{-- Header --}}
        <div class="px-space-lg pb-space-md pt-space-lg">
            <div class="mb-space-sm flex flex-wrap items-center justify-between gap-y-space-sm">
                <nav aria-label="Breadcrumb" class="flex items-center gap-space-xs font-label-md text-label-md text-on-surface-variant">
                    <a href="{{ route('dashboard') }}" class="transition-colors hover:text-primary">Academy</a>
                    <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
                    <span class="font-semibold text-on-surface">Reports</span>
                </nav>
                <div class="flex flex-wrap items-center gap-space-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-high px-space-sm py-0.5 font-label-sm text-label-sm text-primary"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-primary"></span>{{ config('academy.term_label') }}</span>
                    <span class="rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
                </div>
            </div>
            <div class="flex flex-col justify-between gap-space-md pb-space-xs xl:flex-row xl:items-end">
                <div class="max-w-3xl">
                    <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Reports</h1>
                    <p class="mt-1 font-body-md text-body-md text-on-surface-variant">Term results, progress through the deliverables, adviser and panel workload, and whether the guideline rules are being followed.</p>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs sm:gap-space-sm">
                    <button type="button" class="inline-flex items-center gap-space-xs rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md text-on-surface shadow-sm transition-all hover:bg-surface-container"><span class="material-symbols-outlined text-[18px] text-primary">download</span><span>Export term report</span></button>
                </div>
            </div>
        </div>

        <div class="space-y-space-lg px-space-lg pb-space-xl">

            {{-- KPIs --}}
            <section class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Fully signed approval sheets', $clearance.'%', $t['cleared'].' / '.$t['teams'], 'school', $t['teams'] - $t['cleared'].' teams still to sign'],
                    ['Mean final score', number_format($t['mean'], 1), '/ 100', 'analytics', $t['defended'].' final defenses so far'],
                    ['Accepted at the first defense', $firstTime.'%', $t['accepted'].' / '.$t['defended'], 'verified', ($t['defended'] - $t['accepted']).' re-defense or not accepted'],
                    ['Consultations on track', $consulted.'%', $t['consulted'].' / '.$t['teams'], 'event_available', 'At least two adviser meetings this month'],
                ] as [$label, $value, $sub, $icon, $foot])
                    <div class="group flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-all hover:shadow-md">
                        <div class="flex items-start justify-between">
                            <div class="space-y-1"><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $label }}</span><div class="flex items-baseline gap-2"><span class="font-display-lg text-display-lg tracking-tight text-on-surface">{{ $value }}</span><span class="font-data-tabular text-data-tabular font-medium text-on-surface-variant">{{ $sub }}</span></div></div>
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-surface-container text-primary transition-transform group-hover:scale-105"><span class="material-symbols-outlined text-[24px]">{{ $icon }}</span></div>
                        </div>
                        <div class="mt-space-md pt-space-xs font-body-sm text-body-sm text-on-surface-variant">{{ $foot }}</div>
                    </div>
                @endforeach
            </section>

            {{-- Tabs --}}
            <section class="flex items-center gap-1 overflow-x-auto rounded-xl bg-surface-container-lowest p-space-sm shadow-sm">
                @foreach ($tabs as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'" class="whitespace-nowrap rounded-lg px-space-md py-space-xs font-label-md text-label-md transition-colors">{{ $label }}</button>
                @endforeach
            </section>

            <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
                <div class="space-y-space-lg lg:col-span-8">

                    {{-- RESULTS --}}
                    <div x-show="tab === 'results'" class="space-y-space-lg">
                        <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                            @foreach ([['Proposal hearings', Sample::proposalVerdicts()], ['Final defenses', Sample::finalVerdicts()]] as [$title, $rows])
                                @php $sum = collect($rows)->sum(1); @endphp
                                <div class="flex flex-col justify-between space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                                    <div>
                                        <div class="flex items-center justify-between"><h3 class="font-title-md text-title-md text-on-surface">Verdicts: {{ $title }}</h3><span class="font-label-sm text-label-sm text-outline">N = {{ $sum }}</span></div>
                                        <div class="mt-space-md space-y-space-sm">
                                            @foreach ($rows as [$label, $n, $color])
                                                <div class="space-y-1">
                                                    <div class="flex justify-between font-label-sm text-label-sm"><span class="font-semibold text-on-surface">{{ $label }}</span><span class="font-data-tabular text-data-tabular text-on-surface">{{ $n }} ({{ $bar($n, $sum) }}%)</span></div>
                                                    <div class="h-2.5 w-full rounded-full bg-surface-container"><div class="h-full rounded-full {{ $color }}" style="width: {{ $bar($n, $sum) }}%"></div></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                            @foreach ([['Final defense components', Sample::finalComponents(), 'Output 60, oral 20, skills test 20'], ['Proposal components', Sample::proposalComponents(), 'Manuscript 60, adviser 30, peer 10']] as [$title, $rows, $weights])
                                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                                    <div><div class="flex items-center justify-between"><h3 class="font-title-md text-title-md text-on-surface">{{ $title }}</h3><span class="font-label-sm text-label-sm font-semibold text-primary">Average score</span></div><p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">{{ $weights }}</p></div>
                                    <div class="space-y-space-sm">
                                        @foreach ($rows as [$label, $avg, $max])
                                            <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-space-sm">
                                                <div class="space-y-0.5"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><div class="h-1.5 w-32 rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary" style="width: {{ round($avg / $max * 100) }}%"></div></div></div>
                                                <div class="text-right"><span class="font-headline-sm text-headline-sm font-bold text-on-surface">{{ number_format($avg, 1) }}</span><span class="font-label-sm text-label-sm text-outline"> / {{ $max }}</span></div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                            <div class="flex flex-col justify-between gap-space-sm p-space-lg sm:flex-row sm:items-center">
                                <div><h2 class="font-headline-sm text-headline-sm text-on-surface">By Project Category</h2><p class="mt-0.5 font-body-sm text-body-sm text-on-surface-variant">The categories listed in the capstone guidelines.</p></div>
                                <div class="flex items-center gap-space-xs">
                                    <div class="relative">
                                        <select x-model="cat" class="cursor-pointer appearance-none rounded-lg border-0 bg-surface-container-low py-1.5 pl-3 pr-8 font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                            <option value="all">All categories</option>
                                            @foreach ($cats as $i => $c)<option value="{{ $i }}">{{ $c[0] }}</option>@endforeach
                                        </select>
                                        <span class="material-symbols-outlined pointer-events-none absolute right-2 top-2 text-[16px] text-outline">expand_more</span>
                                    </div>
                                    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container px-space-sm py-1.5 font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[16px]">file_download</span><span>Export CSV</span></button>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full border-collapse text-left">
                                    <thead><tr class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-outline"><th class="px-space-md py-3">Category</th><th class="px-space-md py-3">Teams</th><th class="px-space-md py-3">Mean final score</th><th class="px-space-md py-3">Signed approval sheets</th></tr></thead>
                                    <tbody class="divide-y divide-surface-container-low font-body-md text-body-md text-on-surface">
                                        @foreach ($cats as $i => [$name, $teams, $mean, $signed])
                                            <tr class="transition-colors hover:bg-surface-container-low/60" x-show="cat === 'all' || cat === '{{ $i }}'">
                                                <td class="px-space-md py-3.5 font-semibold">{{ $name }}</td>
                                                <td class="px-space-md py-3.5 font-data-tabular text-data-tabular">{{ $teams }}</td>
                                                <td class="px-space-md py-3.5"><span class="font-data-tabular text-data-tabular font-semibold text-primary">{{ number_format($mean, 1) }}</span><span class="font-label-sm text-label-sm text-outline"> / 100</span></td>
                                                <td class="px-space-md py-3.5"><div class="flex items-center gap-2"><span class="font-data-tabular text-data-tabular font-medium">{{ $signed }} of {{ $teams }}</span><div class="h-1.5 w-16 rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary" style="width: {{ $bar($signed, $teams) }}%"></div></div></div></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- PROGRESS --}}
                    <div x-show="tab === 'progress'" x-cloak class="space-y-space-lg">
                        <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                            <div><h2 class="font-headline-sm text-headline-sm text-on-surface">Deliverables Accepted</h2><p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Share of the {{ $t['teams'] }} teams that have each group of deliverables accepted.</p></div>
                            <div class="space-y-space-md pt-space-xs">
                                @foreach (Sample::progress() as [$label, $codes, $pct])
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between font-label-md text-label-md"><div class="flex items-center gap-2"><span class="font-semibold text-primary">{{ $codes }}</span><span class="text-on-surface">{{ $label }}</span></div><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $pct }}%</span></div>
                                        <div class="h-3 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full {{ $pct < 40 ? 'bg-outline' : 'bg-primary' }}" style="width: {{ $pct }}%"></div></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-space-md">
                            @foreach (Sample::stages() as [$label, $n])
                                <div class="rounded-xl bg-surface-container-lowest p-space-md text-center shadow-sm"><div class="font-display-lg text-display-lg text-on-surface">{{ $n }}</div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $label }} teams</div></div>
                            @endforeach
                        </div>
                    </div>

                    {{-- PEOPLE --}}
                    <div x-show="tab === 'people'" x-cloak class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                        <div class="p-space-lg"><h2 class="font-headline-sm text-headline-sm text-on-surface">Adviser and Panel Workload</h2><p class="mt-0.5 font-body-sm text-body-sm text-on-surface-variant">Average {{ $avgPanels }} panels per faculty member this term. The limit is {{ App\Support\SamplePanels::MAX_LOAD }}.</p></div>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left">
                                <thead><tr class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-outline"><th class="px-space-md py-3">Faculty</th><th class="px-space-md py-3">Teams advised</th><th class="px-space-md py-3">Panels this term</th><th class="px-space-md py-3">Meetings on track</th></tr></thead>
                                <tbody class="divide-y divide-surface-container-low font-body-md text-body-md text-on-surface">
                                    @foreach (Sample::faculty() as [$name, $advised, $panels, $ok])
                                        <tr class="transition-colors hover:bg-surface-container-low/60">
                                            <td class="px-space-md py-3.5 font-semibold">{{ $name }}</td>
                                            <td class="px-space-md py-3.5 font-data-tabular text-data-tabular">{{ $advised }}</td>
                                            <td class="px-space-md py-3.5"><div class="flex items-center gap-2"><span class="font-data-tabular text-data-tabular font-medium">{{ $panels }} / {{ App\Support\SamplePanels::MAX_LOAD }}</span><div class="h-1.5 w-16 rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary" style="width: {{ $bar($panels, App\Support\SamplePanels::MAX_LOAD) }}%"></div></div></div></td>
                                            <td class="px-space-md py-3.5"><span @class(['rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold', 'bg-secondary-container text-on-secondary-container' => $ok, 'bg-amber-100 text-amber-900' => ! $ok])>{{ $ok ? 'On track' : 'Behind' }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- COMPLIANCE --}}
                    <div x-show="tab === 'compliance'" x-cloak class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                        @foreach (Sample::compliance() as [$label, $value, $pct, $tone, $note])
                            <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                                <div class="flex items-start justify-between gap-2"><h3 class="font-title-md text-title-md text-on-surface">{{ $label }}</h3><span @class(['rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold', 'bg-secondary-container text-on-secondary-container' => $tone === 'ok', 'bg-amber-100 text-amber-900' => $tone === 'warn'])>{{ $tone === 'ok' ? 'On track' : 'Needs attention' }}</span></div>
                                <div class="font-headline-sm text-headline-sm font-bold text-on-surface">{{ $value }}</div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full {{ $tone === 'ok' ? 'bg-primary' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div></div>
                                <p class="font-body-sm text-body-sm text-outline">{{ $note }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Right rail --}}
                <div class="space-y-space-lg lg:col-span-4">
                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-primary">inventory_2</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Exports</h2></div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Files for the Dean's Office, the Program Head and the registrar.</p>
                        <div class="space-y-space-sm pt-space-xs">
                            @foreach (Sample::exports() as [$icon, $title, $note, $btn])
                                <div class="space-y-2 rounded-lg bg-surface-container-low p-space-sm transition-colors hover:bg-surface-container">
                                    <div class="flex items-start gap-2.5"><span class="material-symbols-outlined mt-0.5 shrink-0 text-[22px] text-primary">{{ $icon }}</span><div><h3 class="font-label-md text-label-md font-semibold text-on-surface">{{ $title }}</h3><p class="mt-0.5 font-body-sm text-body-sm text-outline">{{ $note }}</p></div></div>
                                    <button type="button" class="flex w-full items-center justify-center gap-1 rounded bg-surface-container-lowest px-space-sm py-1.5 font-label-sm text-label-sm font-semibold text-primary shadow-sm transition-all hover:bg-primary hover:text-on-primary"><span class="material-symbols-outlined text-[16px]">download</span><span>{{ $btn }}</span></button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-primary">gavel</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Rule Checks</h2></div>
                        <div class="space-y-space-sm pt-space-xs">
                            @foreach (Sample::rules() as [$rule, $result, $ok])
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-surface-container-low p-space-sm">
                                    <div class="space-y-0.5"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $rule }}</span><p class="font-body-sm text-body-sm text-outline">{{ $result }}</p></div>
                                    <span @class(['shrink-0 rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold', 'bg-secondary-container text-on-secondary-container' => $ok, 'bg-amber-100 text-amber-900' => ! $ok])>{{ $ok ? 'OK' : 'PENDING' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-primary">event_upcoming</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Coming Up</h2></div>
                        <div class="space-y-space-sm pt-space-xs">
                            @foreach (Sample::deadlines() as [$m, $d, $title, $note])
                                <div class="flex items-start gap-space-sm rounded-lg bg-surface-container-low p-space-sm">
                                    <div class="min-w-[50px] rounded bg-surface-container-lowest p-2 text-center shadow-sm"><span class="block font-label-sm text-label-sm font-bold uppercase text-primary">{{ $m }}</span><span class="block font-headline-sm text-headline-sm font-bold text-on-surface">{{ $d }}</span></div>
                                    <div class="min-w-0 space-y-0.5"><h3 class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $title }}</h3><p class="font-body-sm text-body-sm text-outline">{{ $note }}</p></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
