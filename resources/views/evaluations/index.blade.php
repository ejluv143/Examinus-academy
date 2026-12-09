<x-app-layout>
    <x-slot name="title">Evaluations</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        @php $reader = \App\Support\FacultyMode::isAdviser(auth()->user()); @endphp
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative">
                <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                    <span>Evaluation</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
                </div>
                <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Defense evaluations</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-on-primary/90">{{ $reader ? "Read what each panelist gave your teams, and the panel's combined total." : 'Panelists score each defense, the adviser and coordinator add their parts, and the panel chair issues the verdict. Grades are worked out per student with the weights from the guidelines.' }}</p>
            </div>
            <dl class="relative mt-space-lg grid grid-cols-3 gap-space-sm">
                @foreach ([[$rows->count(), 'Defenses', 'gavel'], [$toIssue, 'Ready to issue', 'pending_actions'], [$issuedCount, 'Verdicts issued', 'verified']] as [$n, $label, $icon])
                    <div class="rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                        <div class="flex items-center justify-between"><dd class="font-heading text-[30px] font-semibold leading-none tracking-tight">{{ $n }}</dd><span class="material-symbols-outlined text-[24px] text-on-primary/70">{{ $icon }}</span></div>
                        <dt class="mt-space-sm font-label-md text-label-md font-semibold">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </header>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">{{ auth()->user()->hasRole(\App\Enums\UserRole::Faculty) ? 'You have no defense to evaluate yet. Defenses you sit on, or that your teams have, appear here.' : 'No defenses are scheduled yet. Schedule one in Panel assignments.' }}</p>
        @else
            @php $pastCount = $rows->filter(fn ($r) => $r['defense']->hasPassed())->count(); @endphp
            <div x-data="{ showPast: false }">
            @if ($pastCount)
                <div class="mt-space-lg flex items-center justify-between gap-space-sm rounded-xl bg-surface-container px-space-md py-space-xs">
                    <span class="font-body-md text-body-md text-secondary"><span class="material-symbols-outlined align-middle text-[18px]">inventory_2</span> {{ $pastCount }} past {{ str('defense')->plural($pastCount) }} are kept apart below the active ones.</span>
                    <button type="button" @click="showPast = ! showPast" class="rounded-full px-space-sm py-1 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container-high" x-text="showPast ? 'Hide past defenses' : 'Show past defenses'"></button>
                </div>
            @endif
            <ul class="mt-space-lg grid grid-cols-1 gap-space-md md:grid-cols-2">
                @foreach ($rows as $r)
                    @php
                        $d = $r['defense']; $s = $r['summary'];
                        $state = $s['issued'] ? ['Verdict issued', 'bg-emerald-500', 'bg-emerald-100 text-emerald-800'] : ($s['ready'] ? ['Ready to issue', 'bg-blue-500', 'bg-blue-100 text-blue-800'] : ['In progress', 'bg-amber-500', 'bg-amber-100 text-amber-900']);
                    @endphp
                    <li @if ($d->hasPassed()) x-show="showPast" x-cloak @endif>
                        <a href="{{ route('evaluations.show', $d) }}" class="group relative block h-full overflow-hidden rounded-2xl bg-surface-container-lowest p-space-md pt-space-lg ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-primary/50">
                            <span class="absolute inset-x-0 top-0 h-1.5 {{ $state[1] }}"></span>
                            <div class="flex items-start justify-between gap-space-sm">
                                <div class="min-w-0">
                                    <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $d->kindLabel() }}</div>
                                    <div class="mt-0.5 font-title-md text-[17px] font-semibold leading-snug text-on-surface transition-colors group-hover:text-primary">Team {{ $d->team->alias }}</div>
                                    @if ($d->team->project?->title)<div class="truncate font-body-sm text-body-sm text-secondary">{{ $d->team->project->title }}</div>@endif
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold {{ $state[2] }}"><span class="h-2 w-2 rounded-full {{ $state[1] }}"></span>{{ $state[0] }}</span>
                            </div>
                            <div class="mt-space-md flex flex-wrap items-center justify-between gap-x-space-md gap-y-1 border-t border-outline-variant/40 pt-space-sm font-body-sm text-body-sm text-secondary">
                                <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">event</span>{{ $d->scheduled_at->format('M j, Y · g:i A') }}</span>
                                <span>
                                    @if (! $reader && count($r['mine'])) You score: {{ collect(config('grading.kinds.'.$d->kind.'.parts'))->whereIn('key', $r['mine'])->pluck('label')->implode(', ') }} @else Read only @endif
                                    @if ($r['chair'])<span class="ml-1 rounded-full bg-primary-fixed px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary-fixed">Chair</span>@endif
                                </span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            </div>
        @endunless
    </div>
</x-app-layout>
