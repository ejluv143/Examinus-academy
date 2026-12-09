@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $name = trim(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', auth()->user()->name));
    $total = $rows->count();
    $next = $upcoming->first();
    $numbers = [
        [$total, 'Defenses on your panel', $term?->label ?? config('academy.term_label'), 'gavel', 'bg-violet-100 text-violet-800'],
        [$upcoming->count(), 'Coming up', $next ? 'Next: '.$next['defense']->scheduled_at->format('M j, g:i A') : 'None scheduled', 'event_upcoming', 'bg-blue-100 text-blue-800'],
        [$scoreSheets, 'Score sheets to start', $scoreSheets ? 'Waiting for you' : 'All started', 'assignment_turned_in', 'bg-amber-100 text-amber-800'],
        [$toIssue, 'Verdicts to issue', $toIssue ? 'You are the chair' : 'None ready', 'verified', 'bg-emerald-100 text-emerald-800'],
    ];
    $toneFor = ['bg-tertiary' => 'bg-violet-100 text-violet-800', 'bg-blue-500' => 'bg-blue-100 text-blue-800', 'bg-error' => 'bg-rose-100 text-rose-800'];
@endphp

<x-app-layout>
    <x-slot name="title">Panel overview</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">

        {{-- Banner: greeting, and the next defense as a feature card --}}
        <x-page-banner :eyebrow="['Panel mode', $term?->label ?? config('academy.term_label')]" :title="$greeting.', '.$name.'.'">
            <x-slot name="sub">
                @if (! $term) No term is open yet.
                @elseif ($total === 0) You are not on any panel yet. The coordinator assigns panelists to each defense.
                @elseif ($needs->isEmpty()) Nothing needs you right now. You sit on {{ $total }} {{ str('defense')->plural($total) }}.
                @else {{ $needs->count() }} {{ str('item')->plural($needs->count()) }} {{ $needs->count() === 1 ? 'needs' : 'need' }} you, across {{ $total }} {{ str('defense')->plural($total) }}.
                @endif
            </x-slot>
            @if ($next)
                <div class="flex items-center gap-space-md rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                    <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-white text-primary"><span class="font-label-sm text-label-sm uppercase leading-none">{{ $next['defense']->scheduled_at->format('M') }}</span><span class="font-heading text-[22px] font-semibold leading-none">{{ $next['defense']->scheduled_at->format('j') }}</span></span>
                    <div class="min-w-0">
                        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-on-primary/80">Next defense · {{ $next['defense']->scheduled_at->diffForHumans() }}</div>
                        <div class="truncate font-title-md text-[16px] font-semibold">Team {{ $next['team']->alias }} · {{ \App\Models\Defense::KINDS[$next['defense']->kind] ?? $next['defense']->kind }}</div>
                        <div class="truncate font-body-sm text-body-sm text-on-primary/85">{{ $next['defense']->scheduled_at->format('g:i A') }} · {{ $next['defense']->venue ?: 'Venue to be set' }} · you are {{ strtolower($next['role']) }}</div>
                    </div>
                </div>
            @else
                <a href="{{ route('schedule.index') }}" class="flex items-center gap-1.5 rounded-full bg-white/15 px-space-md py-2 font-label-md text-label-md font-semibold ring-1 ring-white/30 backdrop-blur transition-colors hover:bg-white/25"><span class="material-symbols-outlined text-[18px]">calendar_today</span>Defense schedule</a>
                <a href="{{ route('evaluations.index') }}" class="flex items-center gap-1.5 rounded-full bg-white px-space-md py-2 font-label-md text-label-md font-semibold text-primary transition-opacity hover:opacity-90"><span class="material-symbols-outlined text-[18px]">assignment_turned_in</span>Score sheets</a>
            @endif
        </x-page-banner>

        {{-- Key numbers --}}
        <dl class="mt-space-lg grid grid-cols-2 gap-space-md lg:grid-cols-4" aria-label="Key numbers">
            @foreach ($numbers as [$value, $label, $hint, $icon, $tone])
                <div class="flex items-start justify-between gap-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    <div class="min-w-0">
                        <dd class="font-heading text-[34px] font-semibold leading-none tracking-tight text-on-surface">{{ $value }}</dd>
                        <dt class="mt-space-sm font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</dt>
                        <div class="font-body-sm text-body-sm text-outline">{{ $hint }}</div>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}"><span class="material-symbols-outlined text-[24px]">{{ $icon }}</span></span>
                </div>
            @endforeach
        </dl>

        <div class="mt-space-xl grid grid-cols-1 gap-space-lg lg:grid-cols-12">
            <div class="space-y-space-xl lg:col-span-7">
                {{-- Needs you --}}
                <section aria-label="Needs your attention">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Needs you</h2>
                    @if ($needs->isEmpty())
                        <p class="mt-space-sm flex items-center gap-2 rounded-2xl bg-surface-container-lowest p-space-md font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40"><span class="material-symbols-outlined text-[22px] text-emerald-600">check_circle</span>{{ $total ? 'Nothing needs you right now.' : 'Defenses you are seated on appear here.' }}</p>
                    @else
                        <ul class="mt-space-sm space-y-space-sm">
                            @foreach ($needs as $n)
                                <li>
                                    <a href="{{ $n['href'] }}" class="group flex items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-primary/30">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $toneFor[$n['dot']] ?? 'bg-surface-container-high text-on-surface-variant' }}"><span class="material-symbols-outlined text-[22px]">{{ $n['icon'] ?? 'task_alt' }}</span></span>
                                        <span class="min-w-0 flex-1"><span class="block font-title-md text-[15px] font-semibold text-on-surface group-hover:text-primary">Team {{ $n['team']->alias }}</span><span class="block font-body-sm text-body-sm text-secondary">{{ $n['reason'] }}</span></span>
                                        <span class="shrink-0 rounded-full bg-primary-fixed/60 px-space-sm py-1 font-label-md text-label-md font-semibold text-primary transition-colors group-hover:bg-primary group-hover:text-on-primary">{{ $n['action'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Latest uploads --}}
                <section aria-label="Latest uploads">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Latest from your defense teams</h2>
                    @if ($uploads->isEmpty())
                        <p class="mt-space-sm rounded-2xl bg-surface-container-lowest p-space-md font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40">No files uploaded yet.</p>
                    @else
                        <ul class="mt-space-sm space-y-space-sm">
                            @foreach ($uploads as $u)
                                <li class="flex items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-fixed/60 text-primary"><span class="material-symbols-outlined text-[22px]">description</span></span>
                                    <div class="min-w-0 flex-1"><div class="truncate font-label-md text-label-md font-semibold text-on-surface" title="{{ $u->original_name }}">{{ $u->document->deliverable->title() }}</div><div class="font-body-sm text-body-sm text-secondary">Team {{ $u->document->project->team->alias }} · {{ $u->created_at->diffForHumans() }}</div></div>
                                    <a href="{{ route('reviews.show', $u) }}" class="shrink-0 rounded-full bg-primary-fixed/60 px-space-md py-1 font-label-md text-label-md font-semibold text-primary transition-colors hover:bg-primary hover:text-on-primary">Read</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            {{-- Your defenses: each one with its three steps --}}
            <section class="lg:col-span-5" aria-label="Your defenses">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Your defenses</h2>
                @if ($rows->isEmpty())
                    <p class="mt-space-sm rounded-2xl bg-surface-container-lowest p-space-md font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40">No defenses yet.</p>
                @else
                    @php $pastCount = $rows->where('past', true)->count(); @endphp
                    <div x-data="{ showPast: false }">
                    @if ($pastCount)
                        <div class="mt-space-sm flex items-center justify-between gap-space-sm rounded-xl bg-surface-container px-space-md py-space-xs">
                            <span class="font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined align-middle text-[18px]">inventory_2</span> {{ $pastCount }} past {{ str('defense')->plural($pastCount) }} archived</span>
                            <button type="button" @click="showPast = ! showPast" class="rounded-full px-space-sm py-1 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container-high" x-text="showPast ? 'Hide' : 'Show'"></button>
                        </div>
                    @endif
                    <ul class="mt-space-sm space-y-space-sm">
                        @foreach ($rows as $r)
                            @php
                                $steps = [['Scoring', $r['started'] || $r['issued']], ['All scores in', $r['ready'] || $r['issued']], ['Verdict', $r['issued']]];
                            @endphp
                            <li @if ($r['past']) x-show="showPast" x-cloak @endif class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                <div class="flex items-start justify-between gap-space-sm">
                                    <div class="min-w-0">
                                        <div class="truncate font-title-md text-[15px] font-semibold text-on-surface">Team {{ $r['team']->alias }}</div>
                                        <div class="font-body-sm text-body-sm text-secondary">{{ \App\Models\Defense::KINDS[$r['defense']->kind] ?? $r['defense']->kind }} · {{ $r['defense']->scheduled_at->format('D, M j · g:i A') }}</div>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-surface-container px-space-sm py-0.5 font-label-sm text-label-sm font-semibold text-on-surface-variant">{{ $r['role'] }}</span>
                                </div>
                                <ol class="mt-space-md grid grid-cols-3 gap-1">
                                    @foreach ($steps as [$label, $done])
                                        <li>
                                            <div class="h-1.5 rounded-full {{ $done ? 'bg-emerald-500' : 'bg-surface-container-high' }}"></div>
                                            <div class="mt-1 flex items-center gap-1 font-label-sm text-label-sm {{ $done ? 'text-emerald-700' : 'text-outline' }}"><span class="material-symbols-outlined text-[14px]">{{ $done ? 'check_circle' : 'radio_button_unchecked' }}</span>{{ $label }}</div>
                                        </li>
                                    @endforeach
                                </ol>
                            </li>
                        @endforeach
                    </ul>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
