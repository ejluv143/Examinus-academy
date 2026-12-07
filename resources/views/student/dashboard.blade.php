@php
    use App\Enums\ProjectStatus;
    use App\Models\Team;

    $first = explode(' ', trim(auth()->user()->name))[0];
    $doneCount = collect($steps)->where('done', true)->count();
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
            <div class="mb-space-md rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif

        {{-- Hello --}}
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>{{ $term?->label ?? 'No term is open yet' }}</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ auth()->user()->student_no ? 'Student no. '.auth()->user()->student_no : 'Student' }}</span></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md lg:flex-row lg:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Hello, <span class="text-primary">{{ $first }}</span></h1>
                <p class="mt-space-xs max-w-xl font-body-md text-body-md text-secondary">{{ $lede }}</p>
            </div>
            @if ($next)
                <a href="{{ $next['href'] }}" class="group inline-flex items-center gap-space-sm self-start rounded-full bg-on-surface px-space-lg py-space-sm font-label-md text-label-md text-surface transition-all hover:gap-space-md lg:self-auto">
                    <span>Next: {{ $next['label'] }}</span><span class="material-symbols-outlined text-[18px] transition-transform group-hover:translate-x-0.5">arrow_forward</span>
                </a>
            @endif
        </div>

        @unless ($term)
            <div class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">Your coordinator opens a term before teams can be created. Check back soon.</div>
        @endunless

        {{-- The road: from forming a team to the signed approval sheet --}}
        <section class="mt-space-xl" aria-label="Your capstone road">
            <div class="flex items-baseline justify-between">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Your road</h2>
                <span class="font-data-tabular text-data-tabular text-secondary">{{ $doneCount }} / {{ count($steps) }} first steps done</span>
            </div>
            <ol class="mt-space-md grid grid-cols-4 gap-y-space-lg md:grid-cols-8">
                @foreach ($road as $i => $m)
                    @php $current = $m['key'] === $currentKey; $warn = $current && $returned && $m['key'] === 'submit'; @endphp
                    <li class="relative text-center">
                        @if (! $loop->last)<span class="absolute left-1/2 top-[15px] -z-0 h-px w-full {{ $m['done'] ? 'bg-primary' : 'bg-outline-variant/60' }}"></span>@endif
                        <a href="{{ $m['href'] }}" class="group relative z-10 inline-flex flex-col items-center gap-1.5" @if ($current) aria-current="step" @endif>
                            <span @class([
                                'relative flex h-[30px] w-[30px] items-center justify-center rounded-full font-label-sm text-label-sm font-semibold transition-transform group-hover:scale-110',
                                'bg-primary text-on-primary' => $m['done'],
                                'border-2 bg-surface text-primary' => $current && ! $warn,
                                'border-2 border-primary' => $current && ! $warn,
                                'border-2 border-amber-500 bg-surface text-amber-700' => $warn,
                                'border border-outline-variant bg-surface text-outline' => ! $m['done'] && ! $current,
                            ])>
                                @if ($current)<span class="absolute -inset-1 rounded-full {{ $warn ? 'bg-amber-400/25' : 'bg-primary/15' }} motion-safe:animate-pulse"></span>@endif
                                @if ($m['done'])<span class="material-symbols-outlined text-[16px]">check</span>@else<span class="relative">{{ $i + 1 }}</span>@endif
                            </span>
                            <span class="font-label-md text-[13px] {{ $current ? 'font-semibold text-on-surface' : ($m['done'] ? 'font-medium text-on-surface' : 'text-outline') }}">{{ $m['label'] }}</span>
                            <span class="max-w-[7rem] truncate font-body-sm text-[12px] text-outline">{{ $m['sub'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Sent back: the note is the most useful thing on the page --}}
        @if ($returned)
            <section class="mt-space-xl rounded-xl bg-amber-50 p-space-md ring-1 ring-amber-200 dark:bg-amber-950/30 dark:ring-amber-800">
                <div class="flex items-start gap-space-sm">
                    <span class="material-symbols-outlined mt-0.5 text-[20px] text-amber-700">rate_review</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-label-md text-label-md font-semibold text-amber-900">{{ $adviser?->name ?? 'Your adviser' }} asked for changes</h2>
                        <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-amber-900/90">{{ $revisionNote ?: 'No note was left. Ask your adviser what to change.' }}</p>
                        <a href="{{ route('student.project.show') }}" class="mt-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-amber-900 hover:underline">Open the proposal <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
                    </div>
                </div>
            </section>
        @endif

        {{-- Hearing, results, signatures --}}
        @if ($hearing)
            @php $days = (int) now()->startOfDay()->diffInDays($hearing->scheduled_at->copy()->startOfDay()); @endphp
            <section class="mt-space-xl grid grid-cols-1 items-center gap-space-md rounded-xl bg-on-surface p-space-lg text-surface md:grid-cols-12" aria-label="Your next hearing">
                <div class="md:col-span-3">
                    <div class="font-heading text-[48px] font-light leading-none">{{ $days === 0 ? 'Today' : $days }}</div>
                    <div class="mt-1 font-label-sm text-label-sm uppercase tracking-[0.14em] opacity-70">{{ $days === 0 ? 'is the day' : str('day')->plural($days).' to go' }}</div>
                </div>
                <div class="md:col-span-5">
                    <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] opacity-70">Your {{ strtolower($hearing->kindLabel()) }}</div>
                    <div class="mt-1 font-heading text-[18px] font-semibold">{{ $hearing->scheduled_at->format('l, M j · g:i A') }}</div>
                    <div class="font-body-md text-body-md opacity-80">{{ $hearing->venue }}</div>
                </div>
                <div class="font-body-sm text-body-sm opacity-80 md:col-span-4">
                    @if ($hearing->panel->isEmpty())Panel to be announced @else <span class="opacity-70">Panel</span><br>{{ $hearing->panel->map(fn ($m) => $m->user->name)->implode(', ') }} @endif
                    @if ($hearing->kind === 'final')<div class="mt-space-sm"><a href="{{ route('student.defense.form', $hearing) }}" target="_blank" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold underline underline-offset-2"><span class="material-symbols-outlined text-[18px]">download</span>Evaluation form (PDF)</a></div>@endif
                </div>
            </section>
        @endif

        @foreach ($approvals as $a)
            <div class="mt-space-lg flex items-start gap-space-sm rounded-xl bg-emerald-50 p-space-md ring-1 ring-emerald-200">
                <span class="material-symbols-outlined mt-0.5 text-[22px] text-emerald-700">verified</span>
                <div><div class="font-label-md text-label-md font-semibold text-emerald-900">Research Approval Sheet complete · {{ $a->defense->kindLabel() }}</div><div class="font-body-sm text-body-sm text-emerald-800">All signatures were recorded on {{ $a->completed_at->format('M j, Y') }}.</div></div>
            </div>
        @endforeach

        @foreach ($grades as $g)
            @php
                $labels = collect(config('grading.kinds.'.$g->kind.'.parts'))->keyBy('key');
                $tone = in_array($g->verdict, ['Approved', 'Accepted'], true) ? 'bg-emerald-100 text-emerald-800' : (in_array($g->verdict, ['Approved with Revisions', 'Re-defense'], true) ? 'bg-amber-100 text-amber-900' : 'bg-error-container text-on-error-container');
            @endphp
            <section class="mt-space-lg rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <div class="flex flex-wrap items-center justify-between gap-space-sm">
                    <div><div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Your result · {{ $g->defense->kindLabel() }}</div><div class="font-heading text-[28px] font-semibold leading-tight text-on-surface">{{ rtrim(rtrim(number_format($g->total, 2), '0'), '.') }}<span class="font-body-md text-body-md font-normal text-secondary"> / 100</span></div></div>
                    <span class="rounded-full px-3 py-1 font-label-md text-label-md font-semibold {{ $tone }}">{{ $g->verdict }}</span>
                </div>
                <dl class="mt-space-sm grid grid-cols-1 gap-x-space-lg gap-y-1 sm:grid-cols-3">
                    @foreach ($g->components as $key => $value)<div class="flex justify-between gap-space-sm font-body-sm text-body-sm"><dt class="text-secondary">{{ $labels[$key]['label'] ?? $key }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ rtrim(rtrim(number_format((float) $value, 2), '0'), '.') }}</dd></div>@endforeach
                </dl>
            </section>
        @endforeach

        {{-- This week, documents, diagrams --}}
        <div class="mt-space-xl grid grid-cols-1 gap-x-space-xl gap-y-space-lg border-t border-outline-variant/40 pt-space-lg md:grid-cols-3">
            <a href="{{ route('student.journal.index') }}" class="group block">
                <div class="flex items-center justify-between font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>This week</span><span class="material-symbols-outlined text-[16px] opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                <div class="mt-space-sm flex items-center gap-space-sm">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full {{ $week ? 'bg-emerald-100 text-emerald-700' : 'bg-surface-container text-outline' }}"><span class="material-symbols-outlined text-[18px]">{{ $week ? 'check' : 'edit_note' }}</span></span>
                    <div>
                        <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $week ? 'Journal entry done' : 'No journal entry yet' }}</div>
                        <div class="font-body-sm text-body-sm text-secondary">{{ $week ? rtrim(rtrim(number_format($week->hours, 1), '0'), '.').' hours logged' : ($team ? 'Write what you did this week' : 'Join a team to keep a journal') }}</div>
                    </div>
                </div>
            </a>

            <a href="{{ route('student.submissions.index') }}" class="group block">
                @php $have = collect($deliverables)->where('done', true)->count(); @endphp
                <div class="flex items-center justify-between font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Documents</span><span class="material-symbols-outlined text-[16px] opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                <div class="mt-space-sm flex items-baseline gap-1"><span class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $have }}</span><span class="font-body-md text-body-md text-secondary">of {{ count($deliverables) }} uploaded</span></div>
                <div class="mt-space-sm flex gap-[3px]" aria-hidden="true">
                    @foreach ($deliverables as $d)<span title="{{ $d['code'] }} · {{ $d['title'] }}" class="h-1.5 flex-1 rounded-full {{ $d['done'] ? 'bg-primary' : 'bg-surface-container-high' }}"></span>@endforeach
                </div>
            </a>

            <a href="{{ route('student.diagrams.index') }}" class="group block">
                <div class="flex items-center justify-between font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Diagrams</span><span class="material-symbols-outlined text-[16px] opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                <div class="mt-space-sm flex items-center gap-space-sm">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface-container text-primary"><span class="material-symbols-outlined text-[18px]">account_tree</span></span>
                    <div>
                        <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $diagramCount ? $diagramCount.' '.str('diagram')->plural($diagramCount) : 'No diagrams yet' }}</div>
                        <div class="font-body-sm text-body-sm text-secondary">{{ $diagramCount ? 'Shared with your adviser and panel' : 'Draw your workflow' }}</div>
                    </div>
                </div>
            </a>
        </div>

        {{-- Team --}}
        <section class="mt-space-xl border-t border-outline-variant/40 pt-space-lg" aria-label="Your team">
            <div class="flex items-baseline justify-between">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">{{ $team ? $team->alias : 'Your team' }}</h2>
                @if ($team)<a href="{{ route('student.team.show') }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Manage</a>@endif
            </div>
            @if ($team)
                <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $memberCount }} of {{ Team::MAX_MEMBERS }} members{{ $project ? ' · '.$project->status->label() : '' }}{{ $project?->title ? ' · '.$project->title : '' }}</p>
                @if ($project?->code)
                    <p class="mt-space-xs font-body-sm text-body-sm text-secondary">Project code <span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $project->code }}</span>, {{ $project->submitted_at ? 'submitted '.$project->submitted_at->diffForHumans() : 'not submitted yet' }}.</p>
                @endif
                <ul class="mt-space-md grid grid-cols-1 gap-x-space-lg sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($team->activeMembers as $m)
                        <li class="flex items-center gap-space-sm py-space-xs">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-fixed font-label-md text-label-md font-semibold text-on-primary-fixed-variant">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span>
                            <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}{{ $m->user_id === auth()->id() ? ' (you)' : '' }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</div></div>
                        </li>
                    @endforeach
                    @for ($i = $memberCount; $i < Team::MAX_MEMBERS; $i++)
                        <li class="flex items-center gap-space-sm py-space-xs"><span class="flex h-9 w-9 items-center justify-center rounded-full border border-dashed border-outline-variant text-outline"><span class="material-symbols-outlined text-[16px]">add</span></span><span class="font-body-sm text-body-sm text-outline">Open seat</span></li>
                    @endfor
                </ul>
                @if ($memberCount < Team::MAX_MEMBERS)<p class="mt-space-xs font-body-sm text-body-sm text-outline">Share the join code from the team page to fill the seats.</p>@endif
            @else
                <p class="mt-space-xs font-body-md text-body-md text-secondary">No team yet. A team has up to {{ Team::MAX_MEMBERS }} students, one role each.</p>
                <a href="{{ route('student.team.show') }}" class="mt-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">Create or join a team <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
            @endif
        </section>
    </div>
</x-app-layout>
