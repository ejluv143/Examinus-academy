@php
    use App\Enums\ProjectStatus;
    use App\Models\Team;

    $first = explode(' ', trim(auth()->user()->name))[0];
    $doneCount = collect($steps)->where('done', true)->count();
    $roadDone = collect($road)->where('done', true)->count();
    $pct = (int) round($roadDone / max(count($road), 1) * 100);
    $currentKey = collect($road)->firstWhere('done', false)['key'] ?? null;
    $returned = $project?->status === ProjectStatus::RevisionRequested;

    // One honest sentence about where the team stands.
    $lede = match (true) {
        ! $team => 'Start by creating a team, or join one with a code from a teammate.',
        $returned => ($adviser?->name ?? 'Your adviser').' sent the proposal back. Read the note below, fix it and submit again.',
        $memberCount < Team::MIN_TO_PROPOSE => 'Your team needs '.(Team::MIN_TO_PROPOSE - $memberCount).' more '.str('member')->plural(Team::MIN_TO_PROPOSE - $memberCount).' before it can propose.',
        ! $project?->isComplete() => 'The team is formed. Write the proposal next.',
        ! $adviser => 'The proposal is written. Choose an adviser, then submit.',
        $project->status === ProjectStatus::Draft => 'Everything is ready to submit. The Project Manager sends it.',
        $project->status === ProjectStatus::Proposed => 'Submitted. Your adviser is reviewing it.',
        $project->status === ProjectStatus::ApprovedByAdviser => 'Approved by your adviser. Keep the manuscript and journal moving.',
        default => 'Keep going.',
    };
@endphp

<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">

        @if (session('status'))
            <div class="mb-space-md rounded-2xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif

        @unless ($term)
            <div class="mb-space-md rounded-2xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">Your coordinator opens a term before teams can be created. Check back soon.</div>
        @endunless

        {{-- Hero: greeting, next move and overall progress ring --}}
        <section class="relative overflow-hidden rounded-2xl p-space-md hero text-on-surface shadow-sm ring-1 ring-outline-variant/40" aria-label="Welcome">
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full opacity-25 blur-3xl bg-primary-container"></div>
            <div class="pointer-events-none absolute -bottom-32 left-1/3 h-72 w-72 rounded-full opacity-15 blur-3xl bg-tertiary-container"></div>
            <div class="relative flex flex-col items-start justify-between gap-space-md md:flex-row md:items-center">
                <div class="max-w-xl">
                    <div class="flex flex-wrap items-center gap-x-space-sm gap-y-1 font-label-sm text-label-sm uppercase tracking-[0.16em] text-outline"><span>{{ $term?->label ?? 'No term is open yet' }}</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ auth()->user()->student_no ? 'No. '.auth()->user()->student_no : 'Student' }}</span></div>
                    <h1 class="mt-1 font-heading text-[26px] font-semibold leading-[1.15] tracking-tight">Hello, <span style="background: linear-gradient(90deg, var(--color-primary), var(--color-tertiary-container)); -webkit-background-clip:text; background-clip:text; color:transparent">{{ $first }}</span></h1>
                    <p class="mt-1 font-body-md text-body-md text-secondary">{{ $lede }}</p>
                    @if ($next)
                        <a href="{{ $next['href'] }}" class="group mt-space-sm inline-flex items-center gap-space-sm rounded-full bg-on-surface px-space-md py-1.5 font-label-md text-label-md font-semibold text-surface shadow-md transition-all hover:gap-space-md hover:shadow-xl">
                            <span>Next: {{ $next['label'] }}</span><span class="material-symbols-outlined text-[18px] transition-transform group-hover:translate-x-0.5">arrow_forward</span>
                        </a>
                    @endif
                </div>
                <div class="flex items-center gap-space-md">
                    <div class="relative h-[84px] w-[84px] shrink-0" role="img" aria-label="{{ $pct }} percent of the road done">
                        <div class="absolute inset-0 rounded-full" style="background: conic-gradient(var(--color-primary-container) {{ $pct }}%, var(--color-surface-container-high) 0)"></div>
                        <div class="absolute inset-[7px] flex flex-col items-center justify-center rounded-full" style="background: var(--color-surface-container-lowest)">
                            <span class="font-heading text-[22px] font-semibold leading-none">{{ $pct }}<span class="text-[12px] text-outline">%</span></span>
                            <span class="font-label-sm text-[9px] uppercase tracking-[0.1em] text-outline">of road</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="relative mt-space-xs font-data-tabular text-[12px] text-outline">{{ $doneCount }} / {{ count($steps) }} first steps done</div>

            {{-- The road, as a glowing track --}}
            <ol class="relative mt-space-sm grid grid-cols-4 gap-y-space-sm border-t border-outline-variant/50 pt-space-sm md:grid-cols-8" aria-label="Your capstone road">
                @foreach ($road as $i => $m)
                    @php $current = $m['key'] === $currentKey; $warn = $current && $returned && $m['key'] === 'submit'; @endphp
                    <li class="relative text-center">
                        @if (! $loop->last)<span class="absolute left-1/2 top-[11px] h-[2px] w-full rounded-full {{ $m['done'] ? 'bg-primary-container' : 'bg-outline-variant/60' }}"></span>@endif
                        <a href="{{ $m['href'] }}" class="group relative z-10 inline-flex flex-col items-center gap-1.5" @if ($current) aria-current="step" @endif>
                            <span @class([
                                'relative flex h-[24px] w-[24px] items-center justify-center rounded-full font-label-sm text-label-sm font-semibold transition-transform group-hover:scale-110',
                                'bg-primary-container text-on-primary' => $m['done'],
                                'bg-on-surface text-surface' => $current && ! $warn,
                                'bg-amber-400 text-slate-900' => $warn,
                                'border border-outline-variant bg-surface text-outline' => ! $m['done'] && ! $current,
                            ])>
                                @if ($current)<span class="absolute -inset-1.5 rounded-full {{ $warn ? 'bg-amber-400/30' : 'bg-primary/20' }} motion-safe:animate-pulse"></span>@endif
                                @if ($m['done'])<span class="material-symbols-outlined relative text-[14px]">check</span>@else<span class="relative">{{ $i + 1 }}</span>@endif
                            </span>
                            <span class="font-label-md text-[12px] {{ $current ? 'font-semibold text-on-surface' : ($m['done'] ? 'text-on-surface' : 'text-outline') }}">{{ $m['label'] }}</span>
                            <span class="max-w-[6rem] truncate font-body-sm text-[10px] text-outline">{{ $m['sub'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Sent back --}}
        @if ($returned)
            <section class="mt-space-lg rounded-3xl bg-amber-50 p-space-md ring-1 ring-amber-200 dark:bg-amber-950/30 dark:ring-amber-800">
                <div class="flex items-start gap-space-sm">
                    <span class="material-symbols-outlined mt-0.5 text-[22px] text-amber-700">rate_review</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-label-md text-label-md font-semibold text-amber-900">{{ $adviser?->name ?? 'Your adviser' }} asked for changes</h2>
                        <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-amber-900/90">{{ $revisionNote ?: 'No note was left. Ask your adviser what to change.' }}</p>
                        <a href="{{ route('student.project.show') }}" class="mt-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-amber-900 hover:underline">Open the proposal <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
                    </div>
                </div>
            </section>
        @endif

        @foreach ($approvals as $a)
            <div class="mt-space-md flex items-start gap-space-sm rounded-3xl bg-emerald-50 p-space-md ring-1 ring-emerald-200">
                <span class="material-symbols-outlined mt-0.5 text-[22px] text-emerald-700">verified</span>
                <div><div class="font-label-md text-label-md font-semibold text-emerald-900">Research Approval Sheet complete · {{ $a->defense->kindLabel() }}</div><div class="font-body-sm text-body-sm text-emerald-800">Approved on {{ $a->completed_at->format('M j, Y') }}.</div></div>
            </div>
        @endforeach

        {{-- Bento grid --}}
        <div class="mt-space-lg grid grid-cols-1 gap-space-md md:grid-cols-6">

            {{-- Hearing --}}
            @if ($hearing)
                @php $days = (int) now()->startOfDay()->diffInDays($hearing->scheduled_at->copy()->startOfDay()); @endphp
                <section class="relative overflow-hidden rounded-3xl bg-on-surface p-space-lg text-surface md:col-span-4" aria-label="Your next hearing">
                    <span class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full opacity-25 blur-2xl" style="background:#f472b6"></span>
                    <div class="relative flex flex-col gap-space-md sm:flex-row sm:items-center">
                        <div class="sm:w-40">
                            <div class="font-heading text-[56px] font-light leading-none">{{ $days === 0 ? 'Today' : $days }}</div>
                            <div class="mt-1 font-label-sm text-label-sm uppercase tracking-[0.14em] opacity-70">{{ $days === 0 ? 'is the day' : str('day')->plural($days).' to go' }}</div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] opacity-70">Your {{ strtolower($hearing->kindLabel()) }}</div>
                            <div class="mt-1 font-heading text-[19px] font-semibold">{{ $hearing->scheduled_at->format('l, M j · g:i A') }}</div>
                            <div class="font-body-md text-body-md opacity-80">{{ $hearing->venue }}</div>
                            <div class="mt-space-xs font-body-sm text-body-sm opacity-75">@if ($hearing->panel->isEmpty())Panel to be announced @else Panel: {{ $hearing->panel->map(fn ($m) => $m->user->name)->implode(', ') }} @endif</div>
                            @if (in_array($hearing->kind, ['proposal', 'final'], true))<a href="{{ route('student.defense.form', $hearing) }}" target="_blank" class="mt-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold underline underline-offset-2"><span class="material-symbols-outlined text-[18px]">download</span>Evaluation form (PDF)</a>@endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- Journal --}}
            <a href="{{ route('student.journal.index') }}" class="group rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-lg {{ $hearing ? 'md:col-span-2' : 'md:col-span-2' }}">
                <div class="flex items-center justify-between font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>This week</span><span class="material-symbols-outlined text-[16px] opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                <span class="mt-space-md flex h-11 w-11 items-center justify-center rounded-2xl {{ $week ? 'bg-emerald-100 text-emerald-700' : 'bg-surface-container text-outline' }}"><span class="material-symbols-outlined text-[22px]">{{ $week ? 'check' : 'edit_note' }}</span></span>
                <div class="mt-space-sm font-label-md text-label-md font-semibold text-on-surface">{{ $week ? 'Journal entry done' : 'No journal entry yet' }}</div>
                <div class="font-body-sm text-body-sm text-secondary">{{ $week ? rtrim(rtrim(number_format($week->hours, 1), '0'), '.').' hours logged' : ($team ? 'Write what you did this week' : 'Join a team to keep a journal') }}</div>
            </a>

            {{-- Documents --}}
            <a href="{{ route('student.submissions.index') }}" class="group rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-lg md:col-span-3">
                @php $have = collect($deliverables)->where('done', true)->count(); @endphp
                <div class="flex items-center justify-between font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Documents</span><span class="material-symbols-outlined text-[16px] opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                <div class="mt-space-md flex items-baseline gap-1.5"><span class="font-heading text-[44px] font-light leading-none text-on-surface">{{ $have }}</span><span class="font-body-md text-body-md text-secondary">of {{ count($deliverables) }} uploaded</span></div>
                <div class="mt-space-md flex gap-[3px]" aria-hidden="true">
                    @foreach ($deliverables as $d)<span title="{{ $d['code'] }} · {{ $d['title'] }}" class="h-2 flex-1 rounded-full {{ $d['done'] ? 'bg-primary' : 'bg-surface-container-high' }}"></span>@endforeach
                </div>
            </a>

            {{-- Diagrams --}}
            <a href="{{ route('student.diagrams.index') }}" class="group rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-lg md:col-span-3">
                <div class="flex items-center justify-between font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Diagrams</span><span class="material-symbols-outlined text-[16px] opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                <div class="mt-space-md flex items-center gap-space-md">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-fixed text-on-primary-fixed-variant"><span class="material-symbols-outlined text-[28px]">account_tree</span></span>
                    <div>
                        <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $diagramCount ? $diagramCount.' '.str('diagram')->plural($diagramCount) : 'No diagrams yet' }}</div>
                        <div class="font-body-sm text-body-sm text-secondary">{{ $diagramCount ? 'Shared with your adviser and panel' : 'Draw your workflow' }}</div>
                    </div>
                </div>
            </a>

            {{-- Results --}}
            @foreach ($grades as $g)
                @php
                    $labels = collect(config('grading.kinds.'.$g->kind.'.parts'))->keyBy('key');
                    $tone = in_array($g->verdict, ['Approved', 'Accepted'], true) ? 'bg-emerald-100 text-emerald-800' : (in_array($g->verdict, ['Approved with Revisions', 'Re-defense'], true) ? 'bg-amber-100 text-amber-900' : 'bg-error-container text-on-error-container');
                @endphp
                <section class="rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 md:col-span-6">
                    <div class="flex flex-wrap items-center justify-between gap-space-sm">
                        <div><div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Your result · {{ $g->defense->kindLabel() }}</div><div class="font-heading text-[40px] font-semibold leading-tight text-on-surface">{{ rtrim(rtrim(number_format($g->total, 2), '0'), '.') }}<span class="font-body-md text-body-md font-normal text-secondary"> / 100</span></div></div>
                        <span class="rounded-full px-4 py-1.5 font-label-md text-label-md font-semibold {{ $tone }}">{{ $g->verdict }}</span>
                    </div>
                    <dl class="mt-space-sm grid grid-cols-1 gap-x-space-lg gap-y-1 sm:grid-cols-3">
                        @foreach ($g->components as $key => $value)<div class="flex justify-between gap-space-sm rounded-xl bg-surface-container-low px-space-sm py-1.5 font-body-sm text-body-sm"><dt class="text-secondary">{{ $labels[$key]['label'] ?? $key }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ rtrim(rtrim(number_format((float) $value, 2), '0'), '.') }}</dd></div>@endforeach
                    </dl>
                </section>
            @endforeach

            {{-- Team --}}
            <section class="rounded-3xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40 md:col-span-6" aria-label="Your team">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-heading text-[20px] font-semibold text-on-surface">{{ $team ? $team->alias : 'Your team' }}</h2>
                    @if ($team)<a href="{{ route('student.team.show') }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Manage</a>@endif
                </div>
                @if ($team)
                    <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $memberCount }} of {{ Team::MAX_MEMBERS }} members{{ $project ? ' · '.$project->status->label() : '' }}{{ $project?->title ? ' · '.$project->title : '' }}</p>
                    @if ($project?->code)
                        <p class="mt-space-xs font-body-sm text-body-sm text-secondary">Project code <span class="rounded-md bg-primary-fixed px-1.5 py-0.5 font-data-tabular text-data-tabular font-bold text-on-primary-fixed-variant">{{ $project->code }}</span> · {{ $project->submitted_at ? 'submitted '.$project->submitted_at->diffForHumans() : 'not submitted yet' }}.</p>
                    @endif
                    <ul class="mt-space-md grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($team->activeMembers as $m)
                            <li class="flex items-center gap-space-sm rounded-2xl bg-surface-container-low p-space-sm">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full font-label-md text-label-md font-semibold text-white" style="background: linear-gradient(135deg,#6366f1,#ec4899)">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span>
                                <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}{{ $m->user_id === auth()->id() ? ' (you)' : '' }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</div></div>
                            </li>
                        @endforeach
                        @for ($i = $memberCount; $i < Team::MAX_MEMBERS; $i++)
                            <li class="flex items-center gap-space-sm rounded-2xl border border-dashed border-outline-variant p-space-sm"><span class="flex h-10 w-10 items-center justify-center rounded-full border border-dashed border-outline-variant text-outline"><span class="material-symbols-outlined text-[16px]">add</span></span><span class="font-body-sm text-body-sm text-outline">Open seat</span></li>
                        @endfor
                    </ul>
                    @if ($memberCount < Team::MAX_MEMBERS)<p class="mt-space-sm font-body-sm text-body-sm text-outline">Share the join code from the team page to fill the seats.</p>@endif
                @else
                    <p class="mt-space-xs font-body-md text-body-md text-secondary">No team yet. A team has up to {{ Team::MAX_MEMBERS }} students, one role each.</p>
                    <a href="{{ route('student.team.show') }}" class="mt-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">Create or join a team <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
