@php
    use App\Enums\Deliverable;
    use App\Enums\ProjectStatus;

    $total = $teams->count();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $first = explode(' ', trim(auth()->user()->name))[0];
    $termLabel = $term?->label ?? config('academy.term_label');

    // Pipeline colours: the donut, its legend and the bars share them.
    $stages = [
        'draft' => ['#94a3b8', 'bg-slate-400'],
        'proposed' => ['#60a5fa', 'bg-blue-400'],
        'revision_requested' => ['#fb7185', 'bg-rose-400'],
        'approved_by_adviser' => ['#34d399', 'bg-emerald-400'],
    ];
    $stops = [];
    $from = 0;
    foreach (ProjectStatus::cases() as $s) {
        $c = $statusCounts[$s->value] ?? 0;
        if ($c > 0 && $total > 0) {
            $to = $from + $c / $total * 100;
            $stops[] = ($stages[$s->value][0] ?? '#94a3b8').' '.round($from, 2).'% '.round($to, 2).'%';
            $from = $to;
        }
    }
    $donut = $stops ? 'conic-gradient('.implode(', ', $stops).')' : 'conic-gradient(#94a3b833 0 100%)';

    $numbers = [
        [$total, 'Teams', $termLabel, 'groups', 'bg-blue-100 text-blue-800'],
        [$submitted, 'Proposals submitted', $total ? round($submitted / $total * 100).'% of teams' : 'No teams yet', 'task', 'bg-violet-100 text-violet-800'],
        [$canAssign ? $withoutAdviser : $total - $withoutAdviser, $canAssign ? 'Without an adviser' : 'With you as adviser', $canAssign ? ($withoutAdviser ? 'Assign them below' : 'All assigned') : 'Teams you advise', $canAssign && $withoutAdviser ? 'person_off' : 'supervisor_account', $canAssign && $withoutAdviser ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'],
        [$filesThisWeek, 'Files this week', ($filesThisWeek === $filesLastWeek ? 'Same as last week' : abs($filesThisWeek - $filesLastWeek).($filesThisWeek > $filesLastWeek ? ' more' : ' fewer').' than last week'), 'upload_file', 'bg-amber-100 text-amber-800'],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Overview</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">

        {{-- Banner: greeting, what is waiting, and the two shortcuts --}}
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                        <span>Capstone Coordinator Dashboard</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $termLabel }}</span>
                    </div>
                    <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">{{ $greeting }}, {{ $first }}.</h1>
                    <p class="mt-space-xs font-body-md text-body-md text-on-primary/90">
                        @if (! $term)
                            No term is open yet.
                        @elseif ($total === 0)
                            No teams yet. They appear here as students create them.
                        @else
                            <span class="font-semibold">{{ $total }} {{ str('team')->plural($total) }}</span> in the registry.
                            @if ($canAssign && $withoutAdviser)
                                <span class="font-semibold">{{ $withoutAdviser }}</span> still without an adviser.
                            @endif
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs">
                    <a href="{{ route('projects.index') }}" class="flex items-center gap-1.5 rounded-full bg-white/15 px-space-md py-2 font-label-md text-label-md font-semibold ring-1 ring-white/30 backdrop-blur transition-colors hover:bg-white/25"><span class="material-symbols-outlined text-[18px]">folder</span>Projects</a>
                    @if ($canAssign)
                        <a href="{{ route('advisers.index') }}" class="flex items-center gap-1.5 rounded-full bg-white px-space-md py-2 font-label-md text-label-md font-semibold text-primary transition-opacity hover:opacity-90"><span class="material-symbols-outlined text-[18px]">supervisor_account</span>Assign advisers</a>
                    @endif
                </div>
            </div>
        </header>

        {{-- Key numbers --}}
        <section class="mt-space-lg grid grid-cols-2 gap-space-md lg:grid-cols-4" aria-label="Key numbers">
            @foreach ($numbers as [$n, $label, $hint, $icon, $tone])
                <div class="flex items-start justify-between gap-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    <div class="min-w-0">
                        <div class="font-heading text-[34px] font-semibold leading-none tracking-tight text-on-surface">{{ $n }}</div>
                        <div class="mt-space-sm font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</div>
                        <div class="font-body-sm text-body-sm text-outline">{{ $hint }}</div>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}"><span class="material-symbols-outlined text-[24px]">{{ $icon }}</span></span>
                </div>
            @endforeach
        </section>

        {{-- What the coordinator has to do, each linking to where it is done --}}
        @php
            $me = auth()->user();
            $can = fn (string $p) => $me->hasPermission(\App\Enums\Permission::from($p));
            $tasks = collect([
                ['advisers.assign', route('advisers.index'), $withoutAdviser, 'Teams need an adviser', 'All teams have one', 'person_alert', 'rose'],
                ['panels.manage', route('schedule.index'), $needPanel, 'Defenses need a panel', 'Every panel is complete', 'gavel', 'violet'],
                ['panels.manage', route('schedule.index'), $unscheduledFinal->count(), 'Ready for a final defense', 'No one waiting for a slot', 'event_available', 'amber'],
                ['evaluations.view', route('evaluations.index'), $awaitingScores, 'Defenses awaiting scores', $scored.' with a verdict so far', 'grading', 'emerald'],
                ['approvals.manage', route('approvals.index'), $sheetsToFinish, 'Approval sheets to finish', $sheetsReady ? $sheetsReady.' ready to complete' : 'Nothing pending', 'verified', 'sky'],
            ])->filter(fn ($t) => $can($t[0]));
            $toneOf = ['rose' => 'bg-rose-100 text-rose-800', 'violet' => 'bg-violet-100 text-violet-800', 'amber' => 'bg-amber-100 text-amber-800', 'emerald' => 'bg-emerald-100 text-emerald-800', 'sky' => 'bg-sky-100 text-sky-800'];
        @endphp
        <section class="mt-space-xl" aria-label="To do">
            <h2 class="font-headline-sm text-headline-sm text-on-surface">To do</h2>
            <ul class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2 lg:grid-cols-5">
                @foreach ($tasks as [, $href, $n, $label, $none, $icon, $tone])
                    <li>
                        <a href="{{ $href }}" class="group flex h-full flex-col gap-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 transition hover:-translate-y-0.5 hover:shadow-md {{ $n > 0 ? 'ring-2 ring-amber-400/60' : 'ring-outline-variant/40' }}">
                            <span class="flex items-center justify-between"><span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $toneOf[$tone] }}"><span class="material-symbols-outlined text-[22px]">{{ $icon }}</span></span><span class="font-heading text-[28px] font-semibold leading-none text-on-surface">{{ $n }}</span></span>
                            <span class="font-title-md text-[14px] font-semibold leading-tight text-on-surface group-hover:text-primary">{{ $label }}</span>
                            <span class="font-body-sm text-body-sm text-secondary">{{ $n > 0 ? 'Open to handle' : $none }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>


        {{-- Trends and progress --}}
        <section class="mt-space-xl grid grid-cols-1 gap-space-lg lg:grid-cols-3" aria-label="Progress">
            <div class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <h2 class="font-title-md text-[15px] font-semibold text-on-surface">Files uploaded, last 14 days</h2>
                @php $peak = max(1, $trend->max('n')); @endphp
                <div class="mt-space-md flex h-28 items-end gap-1" role="img" aria-label="Uploads per day">
                    @foreach ($trend as $t)
                        <div class="group relative flex-1" title="{{ $t['day']->format('M j') }}: {{ $t['n'] }}">
                            <div class="rounded-t bg-primary/80 transition-colors group-hover:bg-primary" style="height: {{ max(4, $t['n'] / $peak * 100) }}%; opacity: {{ $t['n'] ? 1 : .25 }}"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1 flex justify-between font-label-sm text-label-sm text-outline"><span>{{ $trend->first()['day']->format('M j') }}</span><span>Today</span></div>
            </div>

            <div class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <h2 class="font-title-md text-[15px] font-semibold text-on-surface">Where the teams are</h2>
                <ul class="mt-space-md space-y-space-sm">
                    @foreach ($milestones as [$label, $n])
                        <li>
                            <div class="flex items-baseline justify-between gap-space-sm"><span class="truncate font-label-md text-label-md text-secondary">{{ $label }}</span><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $n }} / {{ $total }}</span></div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary" style="width: {{ $total ? $n / $total * 100 : 0 }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <h2 class="font-title-md text-[15px] font-semibold text-on-surface">Defenses, planned vs done</h2>
                @php $planned = max(1, $funnel[0][1]); @endphp
                <ul class="mt-space-md space-y-space-sm">
                    @foreach ($funnel as [$label, $n])
                        <li>
                            <div class="flex items-baseline justify-between gap-space-sm"><span class="truncate font-label-md text-label-md text-secondary">{{ $label }}</span><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $n }}</span></div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $n / $planned * 100 }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-space-sm font-body-sm text-body-sm text-outline">{{ $funnel[0][1] ? '' : 'No defense has a team yet.' }}</p>
            </div>
        </section>

        <div class="mt-space-xl grid grid-cols-1 gap-space-lg lg:grid-cols-12">

            {{-- Upcoming defenses --}}
            <section class="lg:col-span-7" aria-label="Upcoming defenses">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Upcoming defenses</h2>@if ($can('panels.manage'))<a href="{{ route('schedule.index') }}" class="font-label-md text-label-md text-primary hover:underline">Panels</a>@endif</div>
                @if ($upcoming->isEmpty())
                    <p class="mt-space-sm rounded-2xl bg-surface-container-lowest p-space-md font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40">No defense is scheduled ahead.</p>
                @else
                    <ul class="mt-space-sm space-y-space-sm">
                        @foreach ($upcoming as $d)
                            @php $chair = $d->panel->firstWhere('role', 'chair'); $complete = $d->isPanelComplete(); @endphp
                            <li class="flex items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-primary-fixed/60 text-primary"><span class="font-label-sm text-label-sm uppercase leading-none">{{ $d->scheduled_at->format('M') }}</span><span class="font-heading text-[18px] font-semibold leading-none">{{ $d->scheduled_at->format('j') }}</span></span>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-title-md text-[15px] font-semibold text-on-surface">{{ $d->team ? 'Team '.$d->team->alias : 'No team yet' }} · {{ $d->kindLabel() }}</div>
                                    <div class="truncate font-body-sm text-body-sm text-secondary">{{ $d->scheduled_at->format('D · g:i A') }} · {{ $d->venue }}{{ $chair ? ' · Chair: '.$chair->user->name : '' }}</div>
                                </div>
                                <span class="shrink-0 rounded-full px-space-sm py-0.5 font-label-sm text-label-sm font-semibold {{ $complete ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ $complete ? 'Panel complete' : 'Needs panel' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Pipeline --}}
            <section class="lg:col-span-5" aria-label="Teams by status">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Pipeline</h2>
                <div class="mt-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    @if ($total === 0)
                        <p class="font-body-md text-body-md text-secondary">No teams yet.</p>
                    @else
                        <div class="flex items-center gap-space-lg">
                            <div class="relative h-32 w-32 shrink-0 rounded-full" style="background: {{ $donut }}" role="img" aria-label="{{ $total }} teams by status">
                                <div class="absolute inset-3.5 flex flex-col items-center justify-center rounded-full bg-surface-container-lowest">
                                    <span class="font-heading text-[28px] font-semibold leading-none text-on-surface">{{ $total }}</span>
                                    <span class="font-label-sm text-label-sm text-outline">{{ str('team')->plural($total) }}</span>
                                </div>
                            </div>
                            <ul class="min-w-0 flex-1 space-y-space-sm">
                                @foreach (ProjectStatus::cases() as $s)
                                    @php $c = $statusCounts[$s->value] ?? 0; @endphp
                                    <li class="flex items-center gap-space-sm">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $stages[$s->value][1] ?? 'bg-slate-400' }}"></span>
                                        <span class="min-w-0 flex-1 truncate font-label-md text-label-md text-secondary">{{ $s->label() }}</span>
                                        <span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $c }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                @if ($can('announcements.manage'))
                    <h2 class="mt-space-lg font-headline-sm text-headline-sm text-on-surface">Announcements</h2>
                    <a href="{{ route('announcements.index') }}" class="mt-space-sm flex items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-800"><span class="material-symbols-outlined text-[22px]">campaign</span></span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-title-md text-[15px] font-semibold text-on-surface">{{ $latestAnnouncement?->title ?? 'Nothing posted yet' }}</span><span class="block font-body-sm text-body-sm text-secondary">{{ $liveAnnouncements }} {{ str('notice')->plural($liveAnnouncements) }} showing now · Post a new one</span></span>
                        <span class="material-symbols-outlined text-[20px] text-outline">chevron_right</span>
                    </a>
                @endif
            </section>

            {{-- Latest uploads --}}
            <section class="lg:col-span-7" aria-label="Recent uploads">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Latest uploads</h2>
                @if ($uploads->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">No files uploaded yet.</p>
                @else
                    <ul class="mt-space-sm grid grid-cols-1 gap-space-sm">
                        @foreach ($uploads as $u)
                            <li class="flex items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-fixed/60 text-primary"><span class="material-symbols-outlined text-[22px]">description</span></span>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-label-md text-label-md font-semibold text-on-surface" title="{{ $u->original_name }}">{{ $u->document->deliverable->title() }}</div>
                                    <div class="truncate font-body-sm text-body-sm text-secondary">Team {{ $u->document->project->team->alias }} · {{ $u->uploader->name }}</div>
                                    <div class="font-label-sm text-label-sm text-outline">v{{ $u->number }} · {{ $u->humanSize() }} · {{ $u->created_at->diffForHumans() }}</div>
                                </div>
                                <a href="{{ route('projects.download', $u) }}" class="shrink-0 rounded-full p-2 text-primary transition-colors hover:bg-primary-fixed/50" aria-label="Download {{ $u->original_name }}" title="Download"><span class="material-symbols-outlined text-[22px]">download</span></a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
