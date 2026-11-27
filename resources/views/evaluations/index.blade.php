<x-app-layout>
    <x-slot name="title">Evaluations</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Evaluation</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Defense <span class="text-primary">evaluations</span></h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Panelists score each defense, the adviser and coordinator add their parts, and the panel chair issues the verdict. Grades are worked out per student with the weights from the guidelines.</p>
            </div>
            <dl class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Defenses</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $rows->count() }}</dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Ready to issue</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $toIssue }}</dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Issued</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $issuedCount }}</dd></div>
            </dl>
        </div>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">{{ auth()->user()->hasRole(\App\Enums\UserRole::Faculty) ? 'You have no defense to evaluate yet. Defenses you sit on, or that your teams have, appear here.' : 'No defenses are scheduled yet. Schedule one in Panel assignments.' }}</p>
        @else
            <ul class="mt-space-xl divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                @foreach ($rows as $r)
                    @php
                        $d = $r['defense']; $s = $r['summary'];
                        $state = $s['issued'] ? ['Verdict issued', 'bg-emerald-500'] : ($s['ready'] ? ['Ready to issue', 'bg-blue-500'] : ['In progress', 'bg-amber-500']);
                    @endphp
                    <li>
                        <a href="{{ route('evaluations.show', $d) }}" class="group grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md transition-colors hover:bg-surface-container-low/60 md:grid-cols-12">
                            <div class="md:col-span-4"><div class="font-label-md text-label-md font-semibold text-on-surface group-hover:text-primary">Team {{ $d->team->alias }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $d->kindLabel() }} · {{ $d->scheduled_at->format('M j, Y · g:i A') }}</div></div>
                            <div class="md:col-span-4 font-body-sm text-body-sm text-secondary">
                                @if (count($r['mine'])) You score: {{ collect(config('grading.kinds.'.$d->kind.'.parts'))->whereIn('key', $r['mine'])->pluck('label')->implode(', ') }} @else Read only @endif
                                @if ($r['chair'])<span class="ml-1 rounded-full bg-primary-fixed px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary-fixed">Chair</span>@endif
                            </div>
                            <div class="md:col-span-3"><span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $state[1] }}"></span>{{ $state[0] }}</span></div>
                            <div class="md:col-span-1 md:text-right"><span class="material-symbols-outlined text-[18px] text-outline opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span></div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endunless
    </div>
</x-app-layout>
