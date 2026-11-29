@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $name = trim(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', auth()->user()->name));
    $total = $rows->count();
    $numbers = [
        [$total, 'Defenses on your panel', $term?->label ?? config('academy.term_label')],
        [$upcoming->count(), 'Coming up', $upcoming->count() ? 'Next: '.$upcoming->first()['defense']->scheduled_at->format('M j, g:i A') : 'None scheduled'],
        [$scoreSheets, 'Score sheets to start', $scoreSheets ? 'Waiting for you' : 'All started'],
        [$toIssue, 'Verdicts to issue', $toIssue ? 'You are the chair' : 'None ready'],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Panel overview</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Panel mode</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-md flex flex-col justify-between gap-space-lg lg:flex-row lg:items-end">
            <div class="max-w-2xl">
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">{{ $greeting }}, <span class="text-primary">{{ $name }}</span>.</h1>
                <p class="mt-space-sm font-body-md text-body-md text-secondary">
                    @if (! $term) No term is open yet.
                    @elseif ($total === 0) You are not on any panel yet. The coordinator assigns panelists to each defense.
                    @elseif ($needs->isEmpty()) Nothing needs you right now. You sit on <span class="font-semibold text-on-surface">{{ $total }} {{ str('defense')->plural($total) }}</span>.
                    @else <span class="font-semibold text-on-surface">{{ $needs->count() }} {{ str('item')->plural($needs->count()) }}</span> {{ $needs->count() === 1 ? 'needs' : 'need' }} you, across <span class="font-semibold text-on-surface">{{ $total }} {{ str('defense')->plural($total) }}</span>.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-space-xs">
                <a href="{{ route('schedule.index') }}" class="flex items-center gap-1.5 rounded-full px-space-sm py-2 font-label-md text-label-md text-secondary ring-1 ring-outline-variant/60 transition-colors hover:bg-surface-container-low hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">calendar_today</span>Defense schedule</a>
                <a href="{{ route('evaluations.index') }}" class="flex items-center gap-1.5 rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">assignment_turned_in</span>Score sheets</a>
            </div>
        </div>

        <dl class="mt-space-xl grid grid-cols-2 gap-space-md md:grid-cols-4">
            @foreach ($numbers as [$value, $label, $hint])
                <div class="rounded-xl bg-surface-container-low p-space-md">
                    <dd class="font-heading text-[28px] font-semibold text-on-surface">{{ $value }}</dd>
                    <dt class="font-label-md text-label-md text-on-surface">{{ $label }}</dt>
                    <div class="font-body-sm text-body-sm text-secondary">{{ $hint }}</div>
                </div>
            @endforeach
        </dl>

        <div class="mt-space-xl grid grid-cols-1 gap-space-xl lg:grid-cols-5">
            <section class="lg:col-span-3">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Needs you</h2>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @forelse ($needs as $n)
                        <li class="flex items-center justify-between gap-space-md py-space-sm">
                            <div class="flex min-w-0 items-start gap-space-sm">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n['dot'] }}"></span>
                                <div class="min-w-0"><div class="font-body-md text-body-md font-semibold text-on-surface">Team {{ $n['team']->alias }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $n['reason'] }}</div></div>
                            </div>
                            <a href="{{ $n['href'] }}" class="shrink-0 rounded-full px-space-md py-1 font-label-md text-label-md font-semibold text-primary ring-1 ring-primary hover:bg-primary-fixed/40">{{ $n['action'] }}</a>
                        </li>
                    @empty
                        <li class="py-space-md font-body-md text-body-md text-secondary">{{ $total ? 'Nothing needs you right now.' : 'Defenses you are seated on appear here.' }}</li>
                    @endforelse
                </ul>

                <h2 class="mt-space-xl font-heading text-[18px] font-semibold text-on-surface">Latest uploads from your defense teams</h2>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @forelse ($uploads as $u)
                        <li class="flex items-center justify-between gap-space-md py-space-sm">
                            <div class="min-w-0"><div class="truncate font-body-md text-body-md font-medium text-on-surface">{{ $u->original_name }}</div><div class="font-body-sm text-body-sm text-secondary">Team {{ $u->document->project->team->alias }} · {{ $u->created_at->diffForHumans() }}</div></div>
                            <a href="{{ route('reviews.show', $u) }}" class="shrink-0 font-label-md text-label-md font-semibold text-primary hover:underline">Read</a>
                        </li>
                    @empty
                        <li class="py-space-md font-body-md text-body-md text-secondary">No files uploaded yet.</li>
                    @endforelse
                </ul>
            </section>

            <section class="lg:col-span-2">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Coming up</h2>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @forelse ($upcoming as $r)
                        <li class="py-space-sm">
                            <div class="font-body-md text-body-md font-semibold text-on-surface">{{ $r['defense']->scheduled_at->format('D, M j · g:i A') }}</div>
                            <div class="font-body-sm text-body-sm text-secondary">Team {{ $r['team']->alias }} · {{ \App\Models\Defense::KINDS[$r['defense']->kind] ?? $r['defense']->kind }}</div>
                            <div class="font-body-sm text-body-sm text-secondary">{{ $r['defense']->venue ?: 'Venue to be set' }} · you are {{ strtolower($r['role']) }}</div>
                        </li>
                    @empty
                        <li class="py-space-md font-body-md text-body-md text-secondary">No upcoming defenses.</li>
                    @endforelse
                </ul>

                @if ($rows->isNotEmpty())
                    <h2 class="mt-space-xl font-heading text-[18px] font-semibold text-on-surface">All your defenses</h2>
                    <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                        @foreach ($rows as $r)
                            <li class="flex items-center justify-between gap-space-sm py-space-sm">
                                <div><div class="font-body-md text-body-md font-medium text-on-surface">Team {{ $r['team']->alias }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $r['role'] }} · {{ $r['defense']->scheduled_at->format('M j') }}</div></div>
                                <span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold {{ $r['issued'] ? 'bg-emerald-100 text-emerald-800' : ($r['started'] ? 'bg-blue-100 text-blue-800' : 'bg-surface-container text-secondary') }}">{{ $r['issued'] ? 'Verdict issued' : ($r['started'] ? 'Scoring' : ($r['scorer'] ? 'Not started' : 'Observer')) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
