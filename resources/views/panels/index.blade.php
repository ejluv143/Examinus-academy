@php
    use App\Support\SamplePanels as Sample;

    $p = Sample::project();
    $rows = Sample::overview();
    $loads = Sample::loads();
    $complete = count(array_filter($rows, fn ($r) => $r[6] === 3));
    $pending = count($rows) - $complete;
    $avg = round(array_sum($loads) / count($loads), 1);
    $over = count(array_filter($loads, fn ($l) => $l > Sample::MAX_LOAD));
    $max = Sample::MAX_LOAD;
@endphp

<x-app-layout>
    <x-slot name="title">Panel Assignments</x-slot>

    <div x-data="{
            member: null, expert: null, sent: false,
            seat(c) { this.member = c; this.sent = false },
            get complete() { return this.member !== null },
        }" class="flex w-full flex-col">

        {{-- Header --}}
        <div class="bg-surface-container-lowest px-space-xl py-space-lg shadow-sm">
            <div class="mx-auto flex max-w-[1720px] flex-col gap-space-md">
                <div class="flex flex-wrap items-center justify-between gap-space-sm">
                    <nav aria-label="Breadcrumb" class="flex items-center gap-space-xs font-label-md text-label-md text-on-surface-variant">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-1 transition-colors hover:text-primary"><span class="material-symbols-outlined text-[16px]">school</span>Academy</a>
                        <span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
                        <span class="font-semibold text-primary">Panel Assignments</span>
                    </nav>
                    <span class="rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
                </div>
                <div class="flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-space-sm">
                            <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Defense Panel Assignment</h1>
                            <span class="rounded-full bg-primary/10 px-space-xs py-0.5 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-primary">{{ config('academy.term_label') }}</span>
                        </div>
                        <p class="max-w-4xl font-body-md text-body-md text-on-surface-variant">Form each defense panel: a chair and two members, with an optional content expert. A team's adviser cannot sit on its panel.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-sm">
                        <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px] text-secondary">download</span><span>Export roster</span></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="mx-auto w-full max-w-[1720px] space-y-space-lg px-space-xl py-space-lg">

            {{-- KPIs --}}
            <section aria-label="Panel metrics" class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Defenses to staff', count($rows), 'folder_special', 'text-primary', 'bg-surface-container-low', 'in the list below'],
                    ['Fully empanelled', $complete, 'verified_user', 'text-primary', 'bg-surface-container-high/60', 'of '.count($rows).' have chair + 2 members'],
                    ['Pending formation', $pending, 'warning', 'text-error', 'bg-error-container/40', 'need a chair or members'],
                    ['Average faculty load', $avg, 'work_history', 'text-secondary', 'bg-surface-container-low', $over.' over the limit of '.$max],
                ] as [$label, $value, $icon, $tone, $bg, $foot])
                    <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                        <div class="flex items-start justify-between">
                            <div>
                                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $label }}</span>
                                <div class="mt-1 font-display-lg text-display-lg {{ $label === 'Pending formation' ? 'text-error' : 'text-on-surface' }}">{{ $value }}</div>
                            </div>
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg {{ $bg }} {{ $tone }}"><span class="material-symbols-outlined text-[24px]">{{ $icon }}</span></div>
                        </div>
                        <div class="mt-space-md font-label-sm text-label-sm text-on-surface-variant">{{ $foot }}</div>
                    </div>
                @endforeach
            </section>

            <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">

                {{-- Left: project and panel --}}
                <div class="flex flex-col gap-space-lg lg:col-span-7">

                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                        <div>
                            <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Selected defense</span>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface">{{ $p['kind'] }}</h2>
                        </div>
                        <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-low p-space-md">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-space-xs">
                                    <span class="rounded bg-surface-container-highest px-2 py-0.5 font-data-tabular text-data-tabular font-bold text-on-surface">{{ $p['code'] }}</span>
                                    <span class="rounded-full bg-primary-fixed px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary-fixed">Team: {{ $p['group'] }}</span>
                                    <span class="flex items-center gap-1 rounded-full bg-error-container px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-error-container"><span class="material-symbols-outlined text-[14px]">timer</span>{{ $p['when'] }}</span>
                                </div>
                                <h3 class="font-title-md text-title-md font-bold text-on-surface">{{ $p['title'] }}</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-space-sm rounded-lg bg-surface-container-lowest p-space-sm sm:grid-cols-3">
                                <div><span class="block font-label-sm text-label-sm text-outline">Adviser</span><span class="block font-body-sm text-body-sm font-semibold text-on-surface">{{ $p['adviser'] }}</span></div>
                                <div><span class="block font-label-sm text-label-sm text-outline">Venue</span><span class="block font-body-sm text-body-sm font-semibold text-on-surface">{{ $p['venue'] }}</span></div>
                                <div><span class="block font-label-sm text-label-sm text-outline">Rule</span><span class="flex items-center gap-1 font-label-sm text-label-sm font-semibold text-error"><span class="material-symbols-outlined text-[14px]">shield</span>Adviser cannot be on the panel</span></div>
                            </div>
                            <div class="space-y-1">
                                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Topics to cover</span>
                                <div class="flex flex-wrap gap-1.5">@foreach ($p['topics'] as $t)<span class="rounded bg-surface-container px-2 py-0.5 font-label-sm text-label-sm text-on-surface">{{ $t }}</span>@endforeach</div>
                            </div>
                        </div>
                    </div>

                    {{-- Panel composition --}}
                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-space-xs">
                                <span class="material-symbols-outlined text-[22px] text-primary">diversity_3</span>
                                <div>
                                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Panel for {{ $p['code'] }}</h2>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant"><span x-text="complete ? 3 : 2"></span> of 3 required seats filled</p>
                                </div>
                            </div>
                            <span class="flex items-center gap-1 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold" :class="complete ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'">
                                <span class="material-symbols-outlined text-[16px]" x-text="complete ? 'check_circle' : 'hourglass_top'"></span><span x-text="complete ? 'Panel complete' : 'Panel incomplete'"></span>
                            </span>
                        </div>

                        <div class="space-y-space-sm">
                            @foreach (Sample::seated() as [$seat, $name, $ini, $line, $load, $tone])
                                <div class="flex flex-col justify-between gap-space-sm rounded-xl bg-surface-container-low p-space-sm md:flex-row md:items-center">
                                    <div class="flex min-w-0 items-center gap-space-sm">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $tone === 'primary' ? 'bg-primary/10 text-primary' : 'bg-secondary-container text-on-secondary-container' }} text-[13px] font-bold">{{ $ini }}</span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-title-md text-title-md font-bold text-on-surface">{{ $name }}</span>
                                                <span class="rounded bg-surface-container-highest px-2 py-0.5 font-label-sm text-label-sm font-semibold uppercase text-primary">{{ $seat }}</span>
                                                <span class="flex items-center gap-0.5 rounded-full bg-emerald-100 px-2 font-label-sm text-label-sm font-medium text-emerald-800"><span class="material-symbols-outlined text-[12px]">check_circle</span>Confirmed</span>
                                            </div>
                                            <p class="truncate font-body-sm text-body-sm text-on-surface-variant">{{ $line }}</p>
                                        </div>
                                    </div>
                                    <div class="shrink-0 self-end text-right md:self-center">
                                        <span class="block font-label-sm text-label-sm text-outline">Load</span>
                                        <span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $load }} / {{ $max }} panels</span>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Seat 3: open or filled --}}
                            <div x-show="!member" class="flex flex-col justify-between gap-space-md rounded-xl bg-error-container/20 p-space-md shadow-xs sm:flex-row sm:items-center">
                                <div class="flex min-w-0 items-center gap-space-sm">
                                    <span class="flex h-10 w-10 shrink-0 animate-pulse items-center justify-center rounded-full bg-error text-[14px] font-bold text-on-error">!</span>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2"><span class="font-title-md text-title-md font-bold text-error">Seat 3 · Panel Member</span><span class="rounded-full bg-error px-2 font-label-sm text-label-sm font-semibold uppercase text-on-error">Open</span></div>
                                        <p class="mt-0.5 font-body-sm text-body-sm text-on-surface-variant">Pick a candidate on the right. Suggested field: <span class="font-semibold text-on-surface">computer vision or assistive technology</span>.</p>
                                    </div>
                                </div>
                            </div>
                            <div x-show="member" x-cloak class="flex flex-col justify-between gap-space-sm rounded-xl border border-emerald-200 bg-emerald-50/70 p-space-sm md:flex-row md:items-center">
                                <div class="flex min-w-0 items-center gap-space-sm">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[13px] font-bold text-white" x-text="member?.initials"></span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2"><span class="font-title-md text-title-md font-bold text-on-surface" x-text="member?.name"></span><span class="rounded bg-emerald-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold uppercase text-emerald-800">Seat 3 · Panel Member</span><span class="rounded-full bg-amber-100 px-2 font-label-sm text-label-sm font-medium text-amber-900">Waiting for confirmation</span></div>
                                        <p class="truncate font-body-sm text-body-sm text-on-surface-variant" x-text="member?.field"></p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-space-md self-end md:self-center">
                                    <div class="text-right"><span class="block font-label-sm text-label-sm text-outline">Load</span><span class="font-data-tabular text-data-tabular font-semibold text-on-surface"><span x-text="member?.load"></span> / {{ $max }} panels</span></div>
                                    <button type="button" @click="member = null; sent = false" title="Remove from this seat" class="rounded-lg p-1 text-outline transition-colors hover:bg-error-container/40 hover:text-error"><span class="material-symbols-outlined text-[20px]">undo</span></button>
                                </div>
                            </div>

                            {{-- Optional content expert --}}
                            <div class="flex flex-col justify-between gap-space-sm rounded-xl border border-dashed border-outline-variant p-space-sm sm:flex-row sm:items-center">
                                <div class="flex items-center gap-space-sm">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[13px] font-bold" :class="expert ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-container text-outline'" x-text="expert ? expert.initials : '+'"></span>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2"><span class="font-title-md text-title-md font-semibold text-on-surface" x-text="expert ? expert.name : 'Content expert (optional)'"></span><span class="rounded bg-surface-container px-2 py-0.5 font-label-sm text-label-sm uppercase text-secondary">Optional seat</span></div>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant" x-text="expert ? expert.field : 'Add an outside specialist when the topic needs one.'"></p>
                                    </div>
                                </div>
                                <button type="button" x-show="expert" x-cloak @click="expert = null" class="rounded-lg bg-surface-container px-space-sm py-1 font-label-sm text-label-sm text-on-surface transition-colors hover:bg-surface-container-high">Remove</button>
                            </div>
                        </div>
                    </div>

                    {{-- Rules --}}
                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                        <div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[22px] text-primary">policy</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Panel Rules</h2></div>
                        <div class="grid grid-cols-1 gap-space-sm md:grid-cols-2">
                            <div class="flex items-start gap-space-xs rounded-lg bg-surface-container-low p-space-sm">
                                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px]" :class="complete ? 'text-emerald-600' : 'text-amber-600'" x-text="complete ? 'check_circle' : 'warning'"></span>
                                <div class="text-body-sm"><span class="block font-semibold text-on-surface">Chair and two members</span><span class="text-[12px] text-on-surface-variant">The guidelines require three panelists.</span></div>
                            </div>
                            <div class="flex items-start gap-space-xs rounded-lg bg-surface-container-low p-space-sm">
                                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-emerald-600">check_circle</span>
                                <div class="text-body-sm"><span class="block font-semibold text-on-surface">Adviser kept off the panel</span><span class="text-[12px] text-on-surface-variant">{{ $p['adviser'] }} advises this team and cannot be chosen.</span></div>
                            </div>
                            <div class="flex items-start gap-space-xs rounded-lg bg-surface-container-low p-space-sm">
                                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-emerald-600">check_circle</span>
                                <div class="text-body-sm"><span class="block font-semibold text-on-surface">Adviser endorsement</span><span class="text-[12px] text-on-surface-variant">{{ $p['notice'] }}.</span></div>
                            </div>
                            <div class="flex items-start gap-space-xs rounded-lg bg-surface-container-low p-space-sm">
                                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-emerald-600">check_circle</span>
                                <div class="text-body-sm"><span class="block font-semibold text-on-surface">Workload limit</span><span class="text-[12px] text-on-surface-variant">Nobody above {{ $max }} panels this term (set by the coordinator).</span></div>
                            </div>
                        </div>
                        <div class="flex flex-col justify-between gap-space-sm rounded-lg bg-surface-container-low p-space-sm sm:flex-row sm:items-center">
                            <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-outline">notifications_active</span><span class="font-body-sm text-body-sm text-on-surface-variant" x-text="sent ? 'Sample only: no appointment was sent.' : 'Each panelist gets an appointment request and must confirm before the hearing can be scheduled.'"></span></div>
                            <button type="button" :disabled="!complete" @click="sent = true"
                                class="shrink-0 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary disabled:cursor-not-allowed disabled:opacity-50">Send appointment requests</button>
                        </div>
                    </div>
                </div>

                {{-- Right: candidates --}}
                <div class="flex flex-col gap-space-lg lg:col-span-5">
                    <div class="sticky top-20 space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                        <div class="flex items-center gap-space-xs">
                            <span class="material-symbols-outlined text-[22px] text-primary">psychology</span>
                            <div><h2 class="font-headline-sm text-headline-sm text-on-surface">Candidates</h2><p class="font-body-sm text-body-sm text-on-surface-variant">Ranked by topic match, availability and current load</p></div>
                        </div>

                        <div class="space-y-space-sm">
                            @foreach (Sample::candidates() as [$id, $name, $ini, $field, $affil, $load, $match, $state, $note])
                                @php $near = $load >= $max - 1; @endphp
                                <div @class(['flex flex-col gap-space-xs rounded-xl p-space-sm shadow-xs', 'bg-surface-container-low hover:bg-surface-container transition-all' => in_array($state, ['ok', 'industry']), 'bg-surface-container-low/70 opacity-90' => $state === 'clash', 'bg-error-container/30' => $state === 'ineligible'])>
                                    <div class="flex items-start justify-between gap-space-xs">
                                        <div class="flex items-center gap-space-xs">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-fixed text-[13px] font-bold text-on-primary-fixed-variant">{{ $ini }}</span>
                                            <div>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="font-title-md text-title-md font-bold text-on-surface">{{ $name }}</span>
                                                    <span class="rounded-full bg-primary/10 px-1.5 py-0.5 text-[10px] font-bold uppercase text-primary">{{ $match }}% match</span>
                                                </div>
                                                <span class="font-body-sm text-body-sm text-on-surface-variant">{{ $field }}</span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="block font-label-sm text-label-sm {{ $near ? 'font-semibold text-amber-700' : 'text-outline' }}">{{ $near ? 'Near limit' : 'Load' }}</span>
                                            <span class="font-data-tabular text-data-tabular font-bold {{ $near ? 'text-amber-700' : 'text-on-surface' }}">{{ $load }} / {{ $max }}</span>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-space-xs pt-1 font-label-sm text-[11px]">
                                        @if (in_array($state, ['ok', 'industry']))
                                            <span class="flex items-center gap-0.5 rounded bg-emerald-50 px-2 py-0.5 text-emerald-700"><span class="material-symbols-outlined text-[13px]">verified</span>No conflict found</span>
                                            <span class="flex items-center gap-0.5 rounded bg-primary/10 px-2 py-0.5 text-primary"><span class="material-symbols-outlined text-[13px]">event_available</span>{{ $note }}</span>
                                        @elseif ($state === 'clash')
                                            <span class="flex items-center gap-0.5 rounded bg-amber-100 px-2 py-0.5 text-amber-900"><span class="material-symbols-outlined text-[13px]">schedule</span>{{ $note }}</span>
                                        @else
                                            <span class="flex items-start gap-1.5 rounded bg-error-container/80 p-2 text-on-error-container"><span class="material-symbols-outlined shrink-0 text-[16px] text-error">gpp_bad</span><span><span class="font-bold">Not allowed:</span> {{ $note }}. An adviser cannot be on their own team's panel.</span></span>
                                        @endif
                                    </div>
                                    <div class="flex items-center justify-between pt-space-xs">
                                        <span class="font-body-sm text-body-sm text-outline">{{ $affil }}</span>
                                        @if ($state === 'ok')
                                            <button type="button" @click="seat({ name: @js($name), initials: @js($ini), field: @js($field), load: {{ $load }} })" :disabled="member !== null"
                                                class="flex items-center gap-1 rounded-lg bg-primary-container px-space-md py-1 font-label-sm text-label-sm font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary disabled:cursor-not-allowed disabled:opacity-50"><span class="material-symbols-outlined text-[16px]">add_task</span>Assign to seat 3</button>
                                        @elseif ($state === 'industry')
                                            <button type="button" @click="expert = { name: @js($name), initials: @js($ini), field: @js($field) }" :disabled="expert !== null"
                                                class="flex items-center gap-1 rounded-lg bg-surface-container px-space-md py-1 font-label-sm text-label-sm font-semibold text-on-surface shadow-sm transition-colors hover:bg-surface-container-high disabled:cursor-not-allowed disabled:opacity-50"><span class="material-symbols-outlined text-[16px]">business_center</span>Add as content expert</button>
                                        @elseif ($state === 'clash')
                                            <button type="button" disabled class="cursor-not-allowed rounded-lg bg-surface-container px-space-sm py-1 font-label-sm text-label-sm font-medium text-outline">Schedule clash</button>
                                        @else
                                            <button type="button" disabled class="cursor-not-allowed rounded-lg bg-surface-container px-space-sm py-1 font-label-sm text-label-sm font-medium text-error">Ineligible</button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="font-label-sm text-label-sm text-on-surface-variant">Showing {{ count(Sample::candidates()) }} sample candidates. The real list comes from your faculty directory.</div>
                    </div>
                </div>
            </div>

            {{-- Overview table --}}
            <section aria-label="All defense panels" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div>
                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Scheduling overview</span>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">All Defense Panels This Term</h2>
                </div>
                <div class="overflow-x-auto rounded-lg">
                    <table class="w-full text-left font-body-sm text-body-sm">
                        <thead class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-outline">
                            <tr><th class="px-space-sm py-space-xs">Project</th><th class="px-space-sm py-space-xs">Adviser</th><th class="px-space-sm py-space-xs">Date and venue</th><th class="px-space-sm py-space-xs">Panel chair</th><th class="px-space-sm py-space-xs">Seats</th><th class="px-space-sm py-space-xs text-right">Action</th></tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-low text-on-surface">
                            @foreach ($rows as [$code, $title, $adviser, $date, $venue, $chair, $filled, $kind])
                                @php $current = $code === $p['code']; @endphp
                                <tr @class(['transition-colors', 'bg-primary/5 hover:bg-primary/10' => $current, 'hover:bg-surface-container-low' => ! $current])>
                                    <td class="px-space-sm py-space-sm"><div class="font-semibold {{ $current ? 'text-primary' : 'text-on-surface' }}">{{ $code }} <span class="ml-1 rounded bg-surface-container px-1.5 py-0.5 font-label-sm text-[10px] font-medium text-on-surface-variant">{{ $kind }}</span></div><div class="max-w-xs truncate text-[12px] text-on-surface-variant">{{ $title }}</div></td>
                                    <td class="px-space-sm py-space-sm">{{ $adviser }}</td>
                                    <td class="px-space-sm py-space-sm font-data-tabular"><div>{{ $date }}</div><div class="text-[11px] text-outline">{{ $venue }}</div></td>
                                    <td class="px-space-sm py-space-sm">@if ($chair){{ $chair }}@else<span class="font-medium text-error">Unassigned</span>@endif</td>
                                    <td class="px-space-sm py-space-sm">
                                        @if ($current)
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold" :class="complete ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'"><span class="h-1.5 w-1.5 rounded-full" :class="complete ? 'bg-emerald-600' : 'bg-amber-600'"></span><span x-text="complete ? 'Complete (3/3)' : 'Needs member (2/3)'"></span></span>
                                        @else
                                            <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold', 'bg-emerald-100 text-emerald-800' => $filled === 3, 'bg-error-container text-on-error-container' => $filled < 3])><span @class(['h-1.5 w-1.5 rounded-full', 'bg-emerald-600' => $filled === 3, 'bg-error' => $filled < 3])></span>{{ $filled === 3 ? 'Complete (3/3)' : 'Needs chair and members ('.$filled.'/3)' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-space-sm py-space-sm text-right"><button type="button" class="font-label-sm text-label-sm font-semibold {{ $current || $filled < 3 ? 'text-primary hover:underline' : 'text-on-surface-variant hover:text-on-surface' }}">{{ $filled < 3 ? ($filled === 0 ? 'Assign panel' : 'Manage panel') : 'View' }}</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
