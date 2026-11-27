@php
    $fmt = fn ($n) => $n === null ? '—' : rtrim(rtrim(number_format($n, 2), '0'), '.');
    $pct = fn ($done, $total) => $total ? (int) round($done / $total * 100) : 0;
    $tone = ['Approved' => 'bg-emerald-500', 'Accepted' => 'bg-emerald-500', 'Approved with Revisions' => 'bg-amber-400', 'Re-defense' => 'bg-amber-400', 'Disapproved' => 'bg-error', 'Not Accepted' => 'bg-error'];
    $statusBar = ['draft' => 'bg-outline-variant', 'proposed' => 'bg-blue-300', 'revision_requested' => 'bg-rose-400', 'approved_by_adviser' => 'bg-primary'];
    $sections = [['results', 'Results'], ['progress', 'Progress'], ['compliance', 'Compliance'], ['workload', 'Workload']];
    $circ = 2 * pi() * 26;
@endphp

<x-app-layout>
    <x-slot name="title">Reports</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ at: 'results' }">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Reports</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Term <span class="text-primary">reports</span></h1>
                @if ($term && $report)
                    @php $s = $report['summary']; @endphp
                    <p class="mt-space-sm max-w-2xl font-body-md text-body-md leading-relaxed text-secondary"><span class="font-semibold text-on-surface">{{ $s['teams'] }} {{ str('team')->plural($s['teams']) }}</span> and {{ $s['students'] }} {{ str('student')->plural($s['students']) }}. <span class="font-semibold text-on-surface">{{ $s['verdicts'] }}</span> of {{ $s['defenses'] }} {{ str('defense')->plural($s['defenses']) }} {{ $s['defenses'] === 1 ? 'has' : 'have' }} a verdict, and <span class="font-semibold text-on-surface">{{ $s['approved'] }}</span> {{ $s['approved'] === 1 ? 'is' : 'are' }} fully approved.</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-space-sm">
                @if ($terms->count() > 1)
                    <form method="GET"><label for="term" class="sr-only">Term</label><select id="term" name="term" onchange="this.form.submit()" class="cursor-pointer rounded-full border-0 bg-surface-container-low py-1.5 pl-4 pr-8 font-label-md text-label-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">@foreach ($terms as $t)<option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->label }}</option>@endforeach</select></form>
                @endif
                @if ($term && $report)
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open" class="flex items-center gap-1.5 rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">download</span>Download<span class="material-symbols-outlined text-[18px]">expand_more</span></button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 z-20 mt-2 w-64 rounded-xl bg-surface-container-lowest py-space-xs shadow-lg ring-1 ring-outline-variant/40">
                            @foreach (['grades' => 'Grades per student', 'projects' => 'Teams and projects', 'workload' => 'Adviser and panel workload'] as $type => $label)
                                <a href="{{ route('reports.export', ['type' => $type, 'term' => $term->id]) }}" class="flex items-center justify-between px-space-md py-space-sm font-body-md text-body-md text-on-surface hover:bg-surface-container-low"><span>{{ $label }} (.csv)</span><span class="material-symbols-outlined text-[18px] text-outline">table_view</span></a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @unless ($term && $report)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @else
            @php $c = $report['compliance']; @endphp

            <div class="mt-space-xl grid grid-cols-1 gap-x-space-xl lg:grid-cols-[9rem_minmax(0,1fr)]">
                {{-- Section index --}}
                <nav class="sticky top-20 hidden self-start lg:block" aria-label="Sections">
                    <ol class="space-y-space-sm border-l border-outline-variant/60">
                        @foreach ($sections as $i => [$id, $label])
                            <li><a href="#{{ $id }}" class="-ml-px flex items-center gap-space-sm border-l-2 py-1 pl-space-sm font-label-md text-label-md transition-colors" :class="at === '{{ $id }}' ? 'border-primary text-on-surface' : 'border-transparent text-outline hover:text-on-surface'"><span class="font-data-tabular text-data-tabular text-outline">0{{ $i + 1 }}</span>{{ $label }}</a></li>
                        @endforeach
                    </ol>
                </nav>

                <div class="space-y-space-xl divide-y divide-outline-variant/40 [&>section]:pt-space-xl [&>section:first-child]:pt-0">

                    {{-- 01 Results --}}
                    <section id="results" class="scroll-mt-24" x-intersect.margin.-30%="at = 'results'">
                        <div class="flex items-baseline gap-space-sm"><span class="font-data-tabular text-data-tabular text-outline">01</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Results</h2></div>

                        <div class="mt-space-md grid grid-cols-1 gap-x-space-xl gap-y-space-lg md:grid-cols-2">
                            @foreach ($report['verdicts'] as $kind)
                                <div aria-label="Verdicts: {{ $kind['label'] }}">
                                    <div class="flex items-baseline justify-between"><h3 class="font-label-md text-label-md font-semibold text-on-surface">{{ $kind['label'] }}</h3><span class="font-data-tabular text-data-tabular text-secondary">{{ $kind['total'] }} {{ str('student')->plural($kind['total']) }}@if ($kind['mean'] !== null) · mean {{ $fmt($kind['mean']) }}@endif</span></div>
                                    @if ($kind['total'] === 0)
                                        <div class="mt-space-sm h-3 rounded-full bg-surface-container"></div>
                                        <p class="mt-space-xs font-body-md text-body-md text-secondary">No verdicts issued yet.</p>
                                    @else
                                        <div class="mt-space-sm flex h-3 gap-1">@foreach ($kind['bands'] as $b)@if ($b['count'] > 0)<div class="{{ $tone[$b['verdict']] ?? 'bg-primary' }} rounded-full" style="flex: {{ $b['count'] }} 1 0" title="{{ $b['verdict'] }}: {{ $b['count'] }}"></div>@endif @endforeach</div>
                                        <ul class="mt-space-sm space-y-1">@foreach ($kind['bands'] as $b)<li class="flex items-center justify-between font-body-md text-body-md text-on-surface"><span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $tone[$b['verdict']] ?? 'bg-primary' }}"></span>{{ $b['verdict'] }}</span><span class="font-data-tabular text-data-tabular text-secondary">{{ $b['count'] }} · {{ $pct($b['count'], $kind['total']) }}%</span></li>@endforeach</ul>
                                    @endif
                                    <p class="mt-space-xs font-body-sm text-body-sm text-outline">{{ $kind['rule'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <h3 class="mt-space-xl font-label-md text-label-md font-semibold text-on-surface">Mean score by part</h3>
                        <div class="mt-space-sm grid grid-cols-1 gap-x-space-xl gap-y-space-lg md:grid-cols-2">
                            @foreach ($report['components'] as $kind)
                                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $kind['label'] }}</div>
                                    <ul class="mt-space-xs space-y-space-sm">@foreach ($kind['parts'] as $p)
                                        @php $w = $p['mean'] === null ? 0 : min(100, round($p['mean'] / $p['max'] * 100)); @endphp
                                        <li><div class="flex items-baseline justify-between gap-space-sm font-body-md text-body-md text-on-surface"><span class="truncate">{{ $p['label'] }}</span><span class="shrink-0 font-data-tabular text-data-tabular text-secondary"><span class="font-semibold text-on-surface">{{ $fmt($p['mean']) }}</span> / {{ $p['max'] }}</span></div>
                                            <div class="relative mt-1 h-1.5 rounded-full bg-surface-container"><div class="h-1.5 rounded-full bg-primary" style="width: {{ $w }}%"></div><span class="absolute -top-0.5 h-2.5 w-px bg-outline" style="left: 70%" title="70% of the part"></span></div></li>
                                    @endforeach</ul></div>
                            @endforeach
                        </div>

                        @if ($report['categories'])
                            <h3 class="mt-space-xl font-label-md text-label-md font-semibold text-on-surface">By project category</h3>
                            <ul class="mt-space-xs divide-y divide-outline-variant/40">@foreach ($report['categories'] as $row)
                                <li class="grid grid-cols-12 items-center gap-space-sm py-space-sm font-body-md text-body-md text-on-surface"><span class="col-span-7">{{ $row['label'] }}</span><span class="col-span-2 text-right font-data-tabular text-data-tabular text-secondary">{{ $row['teams'] }} {{ str('team')->plural($row['teams']) }}</span><span class="col-span-2 text-right font-data-tabular text-data-tabular">{{ $fmt($row['mean']) }}</span><span class="col-span-1 text-right font-data-tabular text-data-tabular text-secondary" title="Approvals complete">{{ $row['approved'] }}</span></li>
                            @endforeach</ul>
                            <p class="mt-1 text-right font-label-sm text-label-sm text-outline">teams · mean final score · approvals complete</p>
                        @endif
                    </section>

                    {{-- 02 Progress --}}
                    <section id="progress" class="scroll-mt-24" x-intersect.margin.-30%="at = 'progress'">
                        <div class="flex items-baseline gap-space-sm"><span class="font-data-tabular text-data-tabular text-outline">02</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Progress</h2></div>

                        <h3 class="mt-space-md font-label-md text-label-md font-semibold text-on-surface">Teams by status</h3>
                        @if ($s['teams'] > 0)
                            <div class="mt-space-sm flex h-3 gap-1">@foreach ($report['statuses'] as $st)@if ($st['count'] > 0)<div class="{{ $statusBar[$st['value']] }} rounded-full" style="flex: {{ $st['count'] }} 1 0" title="{{ $st['label'] }}: {{ $st['count'] }}"></div>@endif @endforeach</div>
                            <div class="mt-space-sm flex flex-wrap gap-x-space-lg gap-y-1">@foreach ($report['statuses'] as $st)<div class="flex items-center gap-1.5 font-body-md text-body-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $statusBar[$st['value']] }}"></span>{{ $st['label'] }} <span class="font-data-tabular text-data-tabular font-semibold">{{ $st['count'] }}</span></div>@endforeach</div>
                        @else <p class="mt-space-sm font-body-md text-body-md text-secondary">No teams yet.</p> @endif

                        <div class="mt-space-xl flex items-baseline justify-between"><h3 class="font-label-md text-label-md font-semibold text-on-surface">Deliverables uploaded</h3><span class="font-label-sm text-label-sm text-outline">Share of teams with at least one file</span></div>
                        <div class="mt-space-sm grid grid-cols-4 gap-1.5 sm:grid-cols-6">
                            @foreach ($report['deliverables'] as $d)
                                @php $share = $pct($d['count'], $s['teams']); @endphp
                                <div class="rounded-lg p-space-xs ring-1 ring-outline-variant/40" style="background: color-mix(in srgb, var(--color-primary) {{ max(0, $share) * 0.6 }}%, transparent)" title="{{ $d['title'] }}: {{ $d['count'] }} of {{ $s['teams'] }} teams">
                                    <div class="font-data-tabular text-data-tabular font-semibold {{ $share >= 60 ? 'text-on-primary' : 'text-on-surface' }}">{{ $d['code'] }}</div>
                                    <div class="font-data-tabular text-data-tabular {{ $share >= 60 ? 'text-on-primary' : 'text-secondary' }}">{{ $d['count'] }}/{{ $s['teams'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- 03 Compliance --}}
                    <section id="compliance" class="scroll-mt-24" x-intersect.margin.-30%="at = 'compliance'">
                        <div class="flex items-baseline gap-space-sm"><span class="font-data-tabular text-data-tabular text-outline">03</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Compliance</h2></div>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">What the guidelines ask of teams and advisers, and how many keep to it.</p>

                        <div class="mt-space-md grid grid-cols-1 gap-space-lg sm:grid-cols-3">
                            @foreach ([['Teams with an adviser', $c['advisers']], ['Teams with 2+ consultations this month', $c['consultations']], ['Students with a journal entry this week', $c['journals']]] as [$label, $row])
                                @php $p = $pct($row['done'], $row['total']); @endphp
                                <div class="flex items-center gap-space-md">
                                    <svg viewBox="0 0 64 64" class="h-16 w-16 shrink-0 -rotate-90" role="img" aria-label="{{ $label }}: {{ $p }}%"><circle cx="32" cy="32" r="26" fill="none" stroke="var(--color-surface-container)" stroke-width="6"/><circle cx="32" cy="32" r="26" fill="none" stroke="{{ $p >= 80 ? '#10b981' : ($p >= 40 ? 'var(--color-primary)' : '#f59e0b') }}" stroke-width="6" stroke-linecap="round" stroke-dasharray="{{ $circ * $p / 100 }} {{ $circ }}"/></svg>
                                    <div><div class="font-heading text-[24px] font-light leading-none text-on-surface">{{ $p }}%</div><div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $label }}</div><div class="font-data-tabular text-data-tabular text-outline">{{ $row['done'] }} of {{ $row['total'] }}</div></div>
                                </div>
                            @endforeach
                        </div>

                        <dl class="mt-space-lg grid grid-cols-3 divide-x divide-outline-variant/40 border-y border-outline-variant/40">
                            @foreach ([['Open review comments', $c['openComments'], false], ['Critical findings open', $c['criticalFindings'], true], ['Approvals waiting', $c['approvalsWaiting'], false]] as $i => [$label, $n, $alarm])
                                <div class="py-space-md {{ $i > 0 ? 'pl-space-md' : '' }}"><dd class="font-heading text-[28px] font-light leading-none {{ $alarm && $n ? 'text-error' : 'text-on-surface' }}">{{ $n }}</dd><dt class="mt-1 font-label-md text-label-md text-secondary">{{ $label }}</dt></div>
                            @endforeach
                        </dl>
                    </section>

                    {{-- 04 Workload --}}
                    <section id="workload" class="scroll-mt-24" x-intersect.margin.-30%="at = 'workload'">
                        <div class="flex items-baseline gap-space-sm"><span class="font-data-tabular text-data-tabular text-outline">04</span><h2 class="font-headline-sm text-headline-sm text-on-surface">Adviser and panel workload</h2></div>
                        @if (! count($report['faculty']))
                            <p class="mt-space-sm font-body-md text-body-md text-secondary">No faculty accounts yet.</p>
                        @else
                            <ul class="mt-space-sm divide-y divide-outline-variant/40">
                                @foreach ($report['faculty'] as $f)
                                    <li class="grid grid-cols-12 items-center gap-space-sm py-space-sm">
                                        <span class="col-span-12 font-label-md text-label-md font-semibold text-on-surface sm:col-span-4">{{ $f['name'] }}</span>
                                        <span class="col-span-4 font-body-md text-body-md text-secondary sm:col-span-2"><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $f['advised'] }}</span> advised</span>
                                        <span class="col-span-4 flex items-center gap-1.5 sm:col-span-3" title="Panels this term: {{ $f['panels'] }} of {{ $f['max'] }}"><span class="flex gap-0.5">@for ($i = 1; $i <= $f['max']; $i++)<span class="h-2 w-2 rounded-full {{ $i <= $f['panels'] ? ($f['panels'] >= $f['max'] ? 'bg-amber-500' : 'bg-primary') : 'bg-surface-container-high' }}"></span>@endfor</span><span class="font-data-tabular text-data-tabular text-secondary">{{ $f['panels'] }} panels</span></span>
                                        <span class="col-span-4 text-right font-body-sm text-body-sm text-secondary sm:col-span-3">{{ $f['onTrack'] }} of {{ $f['advised'] }} on track</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($report['upcoming']->isNotEmpty())
                            <div class="mt-space-xl flex items-baseline justify-between"><h3 class="font-label-md text-label-md font-semibold text-on-surface">Defenses in the next two weeks</h3><a href="{{ route('schedule.index') }}" class="font-label-md text-label-md text-primary hover:underline">Calendar</a></div>
                            <ul class="mt-space-xs divide-y divide-outline-variant/40">@foreach ($report['upcoming'] as $d)<li class="flex flex-wrap items-center justify-between gap-space-sm py-space-sm font-body-md text-body-md"><span class="text-on-surface">Team {{ $d->team->alias }} · {{ $d->kindLabel() }}</span><span class="text-secondary">{{ $d->scheduled_at->format('D, M j · g:i A') }} · {{ $d->venue }} · {{ $d->isPanelComplete() ? 'Panel complete' : 'Needs panel' }}</span></li>@endforeach</ul>
                        @endif
                    </section>
                </div>
            </div>
        @endunless
    </div>
</x-app-layout>
