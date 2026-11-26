@php
    use App\Support\SampleSchedule as Sample;

    $sessions = collect(Sample::sessions());
    $conflicts = Sample::conflicts();
    $scheduled = $sessions->whereIn('status', ['scheduled', 'done', 'conflict'])->count();
    $waiting = $sessions->whereIn('status', ['tentative', 'unassigned'])->count();
    $rooms = $sessions->pluck('room')->unique()->count();
    $today = $sessions->where('day', Sample::TODAY);
    $doneToday = $today->where('status', 'done')->count();
    $verdicts = [
        'Accepted' => 'bg-emerald-100 text-emerald-800', 'Approved' => 'bg-emerald-100 text-emerald-800',
        'Approved with Revisions' => 'bg-amber-100 text-amber-900', 'Re-defense' => 'bg-amber-100 text-amber-900',
        'Disapproved' => 'bg-error-container text-on-error-container', 'Not Accepted' => 'bg-error-container text-on-error-container',
    ];
    $kinds = ['proposal' => 'Proposal hearing', 'final' => 'Final defense'];
@endphp

<x-app-layout>
    <x-slot name="title">Defense Schedules</x-slot>

    <div class="flex w-full flex-col"
        x-data="{ sel: 'CP-2026-063', kind: 'all', resolved: { room: false, faculty: false },
            get openConflicts() { return Object.values(this.resolved).filter(v => !v).length } }">

        {{-- Header --}}
        <section class="w-full px-space-lg pb-space-md pt-space-lg">
            <div class="flex flex-col gap-space-sm xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col">
                    <nav aria-label="Breadcrumb" class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                        <a href="{{ route('dashboard') }}" class="transition-colors hover:text-primary">Academy</a>
                        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                        <span class="font-semibold text-on-surface">Defense Schedules</span>
                    </nav>
                    <div class="flex flex-wrap items-baseline gap-space-sm">
                        <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Defense Schedules</h1>
                        <span class="rounded-full bg-primary-container/10 px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-primary">{{ config('academy.term_label') }}</span>
                        <span class="rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
                    </div>
                    <p class="mt-0.5 max-w-3xl font-body-md text-body-md text-secondary">Schedule proposal hearings and final defenses, check rooms and panel availability, and clear clashes before the notices go out.</p>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-space-xs sm:gap-space-sm xl:mt-0">
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container-lowest px-3.5 py-2 font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container-low"><span class="material-symbols-outlined text-[18px] text-secondary">download</span><span>Export timetable</span></button>
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-primary-container px-4 py-2 font-label-md text-label-md text-on-primary shadow-sm transition-all hover:bg-primary"><span class="material-symbols-outlined text-[18px]">add_circle</span><span class="font-semibold">Schedule a defense</span></button>
                </div>
            </div>

            {{-- KPIs --}}
            <div class="mt-space-lg grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex items-start justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex flex-col">
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Scheduled</span>
                        <div class="mt-1 flex items-baseline gap-space-xs"><span class="font-display-lg text-display-lg font-bold text-on-surface">{{ $scheduled }}</span><span class="font-label-md text-label-md font-semibold text-primary">/ {{ $sessions->count() }} defenses</span></div>
                        <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary-container" style="width: {{ round($scheduled / $sessions->count() * 100) }}%"></div></div>
                        <span class="mt-1.5 font-body-sm text-body-sm text-secondary">{{ $waiting }} waiting for a complete panel or notice</span>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-fixed/40 text-primary"><span class="material-symbols-outlined text-[22px]">calendar_month</span></div>
                </div>
                <div class="flex items-start justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex flex-col">
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">This week</span>
                        <div class="mt-1 flex items-baseline gap-space-xs"><span class="font-display-lg text-display-lg font-bold text-on-surface">{{ $sessions->count() }}</span><span class="font-label-md text-label-md text-secondary">sessions</span></div>
                        <div class="mt-2.5 flex items-center gap-1.5"><span class="h-2 w-2 animate-pulse rounded-full bg-primary-container"></span><span class="font-data-tabular text-data-tabular font-medium text-on-surface-variant">Mar 12 to Mar 16</span></div>
                        <span class="mt-1.5 font-body-sm text-body-sm text-secondary">{{ $today->count() }} today, {{ $doneToday }} finished</span>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-surface-container-high text-tertiary"><span class="material-symbols-outlined text-[22px]">speed</span></div>
                </div>
                <div class="flex items-start justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex flex-col">
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Rooms in use</span>
                        <div class="mt-1 flex items-baseline gap-space-xs"><span class="font-display-lg text-display-lg font-bold text-on-surface">{{ $rooms }}</span><span class="font-label-md text-label-md text-outline">rooms</span></div>
                        <div class="mt-2.5 flex flex-wrap items-center gap-space-xs">@foreach ($sessions->pluck('room')->unique()->take(2) as $r)<span class="rounded bg-secondary-container px-2 py-0.5 font-label-sm text-label-sm text-on-secondary-fixed-variant">{{ $r }}</span>@endforeach</div>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-secondary-container text-on-secondary-container"><span class="material-symbols-outlined text-[22px]">meeting_room</span></div>
                </div>
                <div class="flex items-start justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex flex-col">
                        <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider" :class="openConflicts ? 'text-error' : 'text-primary'">Unresolved conflicts</span>
                        <div class="mt-1 flex items-baseline gap-space-xs"><span class="font-display-lg text-display-lg font-bold" :class="openConflicts ? 'text-error' : 'text-primary'" x-text="openConflicts"></span><span class="font-label-md text-label-md" :class="openConflicts ? 'text-error' : 'text-primary'" x-text="openConflicts ? 'action required' : 'all clear'"></span></div>
                        <div class="mt-2.5 flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]" :class="openConflicts ? 'text-error' : 'text-primary'" x-text="openConflicts ? 'warning' : 'check_circle'"></span><span class="font-body-sm text-body-sm text-on-surface-variant">1 room overlap, 1 double-booked panelist</span></div>
                        <a href="#conflict-center" class="mt-1.5 font-label-sm text-label-sm font-semibold text-error underline">View the queue →</a>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-error-container/40 text-error"><span class="material-symbols-outlined text-[22px]">notification_important</span></div>
                </div>
            </div>
        </section>

        {{-- Toolbar --}}
        <section class="w-full px-space-lg pb-space-md">
            <div class="flex flex-col items-stretch justify-between gap-space-sm rounded-xl bg-surface-container-lowest p-space-sm shadow-sm xl:flex-row xl:items-center">
                <div class="flex flex-wrap items-center gap-space-xs">
                    <span class="flex items-center gap-1 rounded-md bg-surface-container px-3 py-1.5 font-label-md text-label-md font-semibold text-primary"><span class="material-symbols-outlined text-[16px]">grid_view</span>Weekly timetable</span>
                    <span class="px-1 font-headline-sm text-headline-sm text-on-surface">Week of March 12 – 16</span>
                    <span class="rounded-md bg-primary-container px-2.5 py-1 font-label-sm text-label-sm font-semibold text-on-primary">Today: Fri, Mar 14</span>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs">
                    <div class="relative">
                        <select x-model="kind" class="cursor-pointer appearance-none rounded-lg border-0 bg-surface-container-low py-1.5 pl-3 pr-8 font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="all">All defenses</option><option value="proposal">Proposal hearings</option><option value="final">Final defenses</option>
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute right-2 top-2 text-[16px] text-outline">expand_more</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Timetable and inspector --}}
        <section class="w-full px-space-lg pb-space-xl">
            <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
                <div class="flex flex-col gap-space-md lg:col-span-8">
                    <div class="overflow-x-auto rounded-xl bg-surface-container-lowest shadow-sm">
                        <div class="min-w-[780px]">
                            <div class="grid grid-cols-6 bg-surface-container-low/70 px-3 py-2.5">
                                <div class="text-center font-label-sm text-label-sm uppercase tracking-wider text-outline">Time</div>
                                @foreach (Sample::DAYS as $key => [$dow, $date])
                                    @php $n = $sessions->where('day', $key)->count(); $isToday = $key === Sample::TODAY; @endphp
                                    <div @class(['text-center font-label-sm text-label-sm', 'rounded-lg bg-primary-container/10 py-0.5 text-primary' => $isToday, 'text-secondary' => ! $isToday])>
                                        <span class="font-bold {{ $isToday ? 'text-primary' : 'text-on-surface' }}">{{ $dow }}, {{ $date }}</span>
                                        <span class="block text-[10px] {{ $isToday ? 'font-semibold' : 'text-outline' }}">{{ $isToday ? 'Today • ' : '' }}{{ $n }} {{ $n === 1 ? 'defense' : 'defenses' }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex flex-col">
                                @foreach (Sample::SLOTS as $slot => [$time, $len])
                                    @if ($slot === 'break')
                                        <div class="grid min-h-[56px] grid-cols-6 p-2">
                                            <div class="flex flex-col items-center justify-start pt-2"><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $time }}</span><span class="font-label-sm text-[10px] text-outline">{{ $len }}</span></div>
                                            <div class="col-span-5 flex items-center justify-center rounded-lg bg-surface-container-low/40 py-2"><span class="flex items-center gap-1 font-label-sm text-label-sm text-outline"><span class="material-symbols-outlined text-[16px]">restaurant</span>Faculty recess</span></div>
                                        </div>
                                    @else
                                        <div class="grid min-h-[110px] grid-cols-6 p-2 transition-colors hover:bg-surface-container-low/30">
                                            <div class="flex flex-col items-center justify-start pt-2"><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $time }}</span><span class="font-label-sm text-[10px] text-outline">{{ $len }}</span></div>
                                            @foreach (Sample::DAYS as $dayKey => $d)
                                                @php $cell = $sessions->where('day', $dayKey)->where('slot', $slot); @endphp
                                                <div @class(['flex flex-col gap-1 p-1', 'rounded-lg bg-primary-container/5' => $dayKey === Sample::TODAY])>
                                                    @forelse ($cell as $s)
                                                        <button type="button" @click="sel = '{{ $s['code'] }}'" x-show="kind === 'all' || kind === '{{ $s['kind'] }}'"
                                                            :class="sel === '{{ $s['code'] }}' ? 'ring-2 ring-primary shadow-md' : ''"
                                                            @class(['flex w-full flex-col justify-between rounded-lg p-2 text-left transition-shadow hover:shadow',
                                                                'bg-surface-container-low' => $s['status'] === 'scheduled',
                                                                'bg-surface-container-low/60 opacity-80' => $s['status'] === 'done',
                                                                'border border-dashed border-outline-variant bg-surface-container-lowest' => $s['status'] === 'tentative',
                                                                'bg-error-container/20' => in_array($s['status'], ['conflict', 'unassigned'], true)])>
                                                            <div class="flex w-full items-center justify-between gap-1">
                                                                <span class="font-label-sm text-[10px] font-bold text-primary">{{ $s['code'] }}</span>
                                                                @if ($s['status'] === 'done' && $s['result'])
                                                                    <span class="rounded px-1.5 font-label-sm text-[10px] font-semibold {{ $verdicts[$s['result']] }}">{{ $s['result'] }}</span>
                                                                @elseif (in_array($s['status'], ['conflict', 'unassigned'], true))
                                                                    <span class="material-symbols-outlined text-[16px] text-error">warning</span>
                                                                @else
                                                                    <span @class(['rounded px-1.5 font-label-sm text-[10px] font-semibold', 'bg-primary-container/10 text-primary' => $s['kind'] === 'final', 'bg-secondary-container text-on-secondary-fixed-variant' => $s['kind'] === 'proposal'])>{{ $s['kind'] === 'final' ? 'Final' : 'Proposal' }}</span>
                                                                @endif
                                                            </div>
                                                            <p class="mt-0.5 line-clamp-1 font-label-sm text-label-sm font-semibold text-on-surface">{{ $s['title'] }}</p>
                                                            <span class="text-[11px] {{ in_array($s['status'], ['conflict', 'unassigned', 'tentative'], true) ? 'font-medium text-error' : 'text-outline' }}">
                                                                @if ($s['status'] === 'tentative') Needs a panel member @elseif ($s['status'] === 'unassigned') No panel yet @elseif ($s['status'] === 'conflict') Panelist clash @else {{ $s['room'] }} @endif
                                                            </span>
                                                        </button>
                                                    @empty
                                                        <div class="flex h-full items-center justify-center rounded-lg bg-surface-container-low/50 p-2"><span class="font-label-sm text-[11px] text-outline">Free</span></div>
                                                    @endforelse
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-space-sm rounded-xl bg-surface-container-lowest p-space-sm shadow-sm">
                        <div class="flex flex-wrap items-center gap-space-md">
                            <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Legend</span>
                            <span class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface"><span class="h-3 w-3 rounded bg-surface-container-low ring-1 ring-outline-variant"></span>Scheduled</span>
                            <span class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface"><span class="h-3 w-3 rounded border border-dashed border-outline-variant"></span>Waiting for panel</span>
                            <span class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface"><span class="h-3 w-3 rounded bg-error-container"></span>Conflict</span>
                        </div>
                        <span class="flex items-center gap-space-xs font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined text-[16px] text-primary">info</span>A defense is scheduled only with a signed hearing notice and three confirmed panelists.</span>
                    </div>
                </div>

                {{-- Inspector --}}
                <div class="flex flex-col gap-space-md lg:col-span-4">
                    <div class="sticky top-20 overflow-hidden rounded-xl bg-surface-container-lowest shadow-md">
                        <div class="flex items-center justify-between bg-surface-container p-space-md">
                            <div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[20px] text-primary">assignment</span><h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Defense details</h2></div>
                        </div>
                        @foreach ($sessions as $s)
                            @php
                                $filled = collect($s['members'])->filter(fn ($m) => $m[0])->count() + ($s['chair'] ? 1 : 0);
                                $ready = $s['notice'] && $s['manuscript'] && $filled === 3 && $s['status'] !== 'conflict';
                            @endphp
                            <div x-show="sel === '{{ $s['code'] }}'" x-cloak class="flex flex-col gap-space-md p-space-md">
                                <div class="flex flex-col">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-label-sm text-label-sm font-bold text-primary">{{ $s['code'] }}</span>
                                        <span class="rounded bg-primary-container/10 px-2 py-0.5 font-label-sm text-label-sm font-bold text-primary">{{ $kinds[$s['kind']] }}</span>
                                    </div>
                                    <h3 class="mt-1 font-title-md text-title-md font-bold text-on-surface">{{ $s['title'] }}</h3>
                                    <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ Sample::DAYS[$s['day']][0] }}, {{ Sample::DAYS[$s['day']][1] }} • {{ Sample::SLOTS[$s['slot']][0] }} • {{ $s['room'] }} (seats {{ $s['cap'] }})</p>
                                    @if ($s['result'])<span class="mt-2 inline-flex w-fit items-center gap-1 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-bold {{ $verdicts[$s['result']] }}"><span class="material-symbols-outlined text-[14px]">gavel</span>Verdict: {{ $s['result'] }}</span>@endif
                                </div>

                                <div class="flex flex-col gap-space-xs rounded-lg bg-surface-container-low p-space-sm">
                                    <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Team</span>
                                    <div class="flex items-center justify-between"><h4 class="font-label-md text-label-md font-bold text-on-surface">{{ $s['team'] }}</h4></div>
                                    <div class="flex items-center justify-between border-t border-outline-variant/20 pt-1.5"><span class="font-body-sm text-secondary">Adviser</span><span class="font-label-sm text-label-sm font-semibold text-on-surface">{{ $s['adviser'] }} (not on the panel)</span></div>
                                </div>

                                <div class="flex flex-col gap-space-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Panel ({{ $filled }} of 3 seats)</span>
                                        <span class="material-symbols-outlined text-[18px] {{ $filled === 3 ? 'text-primary' : 'text-amber-600' }}">{{ $filled === 3 ? 'verified' : 'warning' }}</span>
                                    </div>
                                    <div class="flex flex-col gap-1.5">
                                        @php $seats = array_merge([[$s['chair'], true, 'Chair']], array_map(fn ($m) => [$m[0], $m[1], 'Member'], $s['members'])); @endphp
                                        @foreach ($seats as [$pn, $conf, $role])
                                            <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="h-2 w-2 rounded-full {{ $pn ? 'bg-primary-container' : 'bg-error' }}"></span>
                                                    <div><p class="font-label-sm text-label-sm font-semibold text-on-surface">{{ $pn ?? 'Open seat' }}</p><span class="text-[10px] text-outline">{{ $role }}</span></div>
                                                </div>
                                                <span @class(['rounded px-2 py-0.5 font-label-sm text-[10px] font-semibold', 'bg-secondary-container text-on-secondary-fixed-variant' => $pn, 'bg-error-container text-on-error-container' => ! $pn])>{{ $pn ? 'Confirmed' : 'Needed' }}</span>
                                            </div>
                                        @endforeach
                                        @if ($s['expert'])
                                            <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-2"><div class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-secondary"></span><div><p class="font-label-sm text-label-sm font-semibold text-on-surface">{{ $s['expert'] }}</p><span class="text-[10px] text-outline">Content expert (optional)</span></div></div><span class="rounded bg-secondary-container px-2 py-0.5 font-label-sm text-[10px] font-semibold text-on-secondary-fixed-variant">Confirmed</span></div>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-col gap-1.5 rounded-lg bg-surface-container p-space-sm">
                                    <span class="font-label-sm text-label-sm font-semibold text-on-surface">Ready to hold the {{ $s['kind'] === 'final' ? 'defense' : 'hearing' }}?</span>
                                    @foreach ([
                                        [($s['kind'] === 'final' ? 'Oral defense hearing notice (D14) signed' : 'Proposal hearing notice (D5) signed'), $s['notice']],
                                        [($s['kind'] === 'final' ? 'Manuscript for the panel (D15) submitted' : 'Proposal manuscript (D4) submitted'), $s['manuscript']],
                                        ['Chair and two members confirmed', $filled === 3],
                                        ['No room or panelist clash', $s['status'] !== 'conflict'],
                                    ] as [$label, $ok])
                                        <div class="flex items-center justify-between text-body-sm"><span class="flex items-center gap-1.5 text-secondary"><span class="material-symbols-outlined text-[16px] {{ $ok ? 'text-primary' : 'text-error' }}">{{ $ok ? 'check_circle' : 'cancel' }}</span>{{ $label }}</span><span class="font-data-tabular text-data-tabular font-semibold {{ $ok ? 'text-on-surface' : 'text-error' }}">{{ $ok ? 'Yes' : 'No' }}</span></div>
                                    @endforeach
                                </div>

                                <div class="mt-1 flex flex-col gap-space-xs">
                                    <a href="{{ route('panels.index') }}" class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 font-label-md text-label-md font-bold text-on-primary shadow-sm transition-colors hover:bg-primary"><span class="material-symbols-outlined text-[18px]">group</span>{{ $filled === 3 ? 'View panel' : 'Complete the panel' }}</a>
                                    <div class="grid grid-cols-2 gap-space-xs">
                                        <a href="{{ route('reviews.show') }}" class="flex items-center justify-center gap-1 rounded-lg border border-outline-variant/30 bg-surface-container-lowest px-3 py-2 font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[16px] text-secondary">folder_open</span>Open dossier</a>
                                        <button type="button" class="flex items-center justify-center gap-1 rounded-lg border border-outline-variant/30 bg-surface-container-lowest px-3 py-2 font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[16px] text-secondary">edit_calendar</span>Reschedule</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- Conflicts --}}
        <section class="w-full scroll-mt-20 px-space-lg pb-space-xl" id="conflict-center">
            <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex flex-col justify-between gap-2 border-b border-surface-container pb-space-sm sm:flex-row sm:items-center">
                    <div class="flex items-center gap-space-sm">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-error-container/40 text-error"><span class="material-symbols-outlined text-[20px]">gavel</span></div>
                        <div>
                            <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Conflicts to Resolve</h3>
                            <p class="font-body-sm text-body-sm text-secondary">Rooms booked twice and panelists in two places at once.</p>
                        </div>
                    </div>
                    <span class="flex items-center gap-1 self-start rounded-full px-2.5 py-1 font-label-sm text-label-sm font-bold sm:self-auto" :class="openConflicts ? 'bg-error-container text-on-error-container' : 'bg-emerald-100 text-emerald-800'">
                        <span class="material-symbols-outlined text-[14px]" x-text="openConflicts ? 'report_problem' : 'check_circle'"></span><span x-text="openConflicts ? openConflicts + ' open' : 'All resolved'"></span>
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    @foreach ($conflicts as $c)
                        <div class="flex flex-col justify-between gap-space-md rounded-xl p-space-md" :class="resolved.{{ $c['id'] }} ? 'bg-emerald-50' : 'bg-surface-container-low'">
                            <div class="flex flex-col gap-space-xs">
                                <div class="flex items-center justify-between">
                                    <span class="rounded px-2 py-0.5 font-label-sm text-[11px] font-bold" :class="resolved.{{ $c['id'] }} ? 'bg-emerald-100 text-emerald-800' : 'bg-error-container text-on-error-container'">{{ $c['tag'] }}</span>
                                    <span class="font-data-tabular text-data-tabular text-outline">{{ $c['when'] }}</span>
                                </div>
                                <h4 class="mt-1 font-title-md text-title-md font-bold text-on-surface">{{ $c['title'] }}</h4>
                                <p class="font-body-sm text-body-sm text-secondary">{{ $c['body'] }}</p>
                                <div class="mt-1 flex items-center gap-2 rounded-lg bg-surface-container-lowest px-space-sm py-space-xs">
                                    <span class="material-symbols-outlined text-[18px] text-primary" x-text="resolved.{{ $c['id'] }} ? 'task_alt' : 'auto_fix_high'"></span>
                                    <span class="font-body-sm text-body-sm font-medium text-on-surface" x-text="resolved.{{ $c['id'] }} ? @js($c['done']) : @js('Suggested: '.$c['fix'])"></span>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-space-xs pt-2">
                                <button type="button" x-show="!resolved.{{ $c['id'] }}" class="rounded-lg bg-surface-container-lowest px-3 py-1.5 font-label-sm text-label-sm font-semibold text-secondary transition-colors hover:bg-surface-container">{{ $c['secondary'] }}</button>
                                <button type="button" x-show="!resolved.{{ $c['id'] }}" @click="resolved.{{ $c['id'] }} = true" class="rounded-lg bg-primary-container px-3.5 py-1.5 font-label-sm text-label-sm font-bold text-on-primary shadow-sm transition-all hover:bg-primary">{{ $c['action'] }}</button>
                                <button type="button" x-show="resolved.{{ $c['id'] }}" x-cloak @click="resolved.{{ $c['id'] }} = false" class="rounded-lg bg-surface-container px-3 py-1.5 font-label-sm text-label-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-high">Undo</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="font-body-sm text-body-sm text-outline">Sample only: nothing is moved or sent.</p>
            </div>
        </section>
    </div>
</x-app-layout>
