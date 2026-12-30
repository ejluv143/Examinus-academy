<x-app-layout>
    <x-slot name="title">Terms</x-slot>

    @php
        $current = $terms->first(fn ($t) => $t->is_current && $t->track === 'capstone');
        $currentSys = $terms->first(fn ($t) => $t->is_current && $t->track === 'system');
        $viewing = \App\Models\Term::viewing();
        $nextYear = $current ? ((int) substr($current->school_year, 0, 4) + ($current->semester == 2 ? 1 : 0)) : (int) date('Y');
        $suggest = $nextYear.'-'.($nextYear + 1);
        $suggestSem = $current && $current->semester == 1 ? 2 : 1;
        $counted = fn (int $n, string $word) => $n.' '.Str::plural($word, $n);
        // One row per school year, newest first, with the suggested next year when it has no term yet.
        $years = $terms->pluck('school_year')->push($suggest)->unique()->sortDesc()->values();
        $slots = $terms->keyBy(fn ($t) => "{$t->school_year}/{$t->semester}/{$t->track}");
    @endphp

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg" x-data="{
        year: {{ Js::from(old('school_year', $suggest)) }}, sem: '{{ (int) old('semester', $suggestSem) }}', track: {{ Js::from(old('track', 'capstone')) }},
        plan(year, sem, track) { this.year = year; this.sem = sem; this.track = track; this.$nextTick(() => this.$refs.add.focus()); },
    }">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Terms</h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">New teams are created in the current term. Staff can look at any other term from the top bar, and nothing from earlier terms is ever deleted.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <section aria-label="Current terms" class="mt-space-lg grid gap-space-lg rounded-2xl bg-board p-space-md text-on-board sm:p-space-lg {{ $currentSys ? 'lg:grid-cols-[1fr_20rem]' : '' }}">
            <div>
                @if ($current)
                    @php($held = $defenses[$current->id] ?? collect())
                    <h2 class="font-body-md text-body-md text-on-board-muted">Current term</h2>
                    <p class="mt-1 font-heading text-[28px] font-semibold leading-tight tracking-tight text-white sm:text-[36px]">{{ $current->label }}</p>
                    <dl class="mt-space-lg flex flex-wrap gap-x-space-xl gap-y-space-md">
                        @foreach (['Teams' => $teams[$current->id] ?? 0, 'Projects' => $projects[$current->id] ?? 0, 'Proposal hearings' => $held->firstWhere('kind', 'proposal')->n ?? 0, 'Final defenses' => $held->firstWhere('kind', 'final')->n ?? 0] as $label => $n)
                            <div class="flex flex-col-reverse"><dt class="font-body-md text-body-md">{{ $label }}</dt><dd class="font-heading text-[22px] font-semibold tabular-nums text-white">{{ $n }}</dd></div>
                        @endforeach
                    </dl>
                @else
                    <h2 class="font-heading text-[28px] font-semibold text-white">No term is open</h2>
                    <p class="mt-1 font-body-md text-body-md">Add one below so students can create teams.</p>
                @endif
            </div>
            @if ($currentSys)
                <div class="rounded-xl bg-board-seat/60 p-space-md">
                    <h2 class="font-body-md text-body-md text-on-board-muted">Current system defense term</h2>
                    <p class="mt-1 font-heading text-[20px] font-semibold leading-tight text-white">{{ $currentSys->label }}</p>
                    <p class="mt-space-sm font-body-md text-body-md">{{ $counted($teams[$currentSys->id] ?? 0, 'team') }}, {{ $counted(($defenses[$currentSys->id] ?? collect())->sum('n'), 'defense') }}</p>
                </div>
            @endif
        </section>

        <div class="mt-space-xl grid grid-cols-1 gap-space-xl lg:grid-cols-[minmax(0,1fr)_20rem]">
            {{-- The planner: a row per school year, a slot per semester, a line per track. --}}
            <section aria-labelledby="planner-title">
                <h2 id="planner-title" class="font-heading text-[18px] font-semibold text-on-surface">School years</h2>
                <ol class="mt-space-md space-y-space-lg">
                    @foreach ($years as $year)
                        <li>
                            <h3 class="font-title-md text-[15px] font-semibold text-on-surface">{{ str_replace('-', '–', $year) }}</h3>
                            <div class="mt-space-sm grid gap-space-sm sm:grid-cols-2">
                                @foreach ([1, 2] as $sem)
                                    <div class="rounded-xl bg-surface-container-low p-space-md">
                                        <h4 class="font-body-md text-body-md text-secondary">Term {{ $sem }}</h4>
                                        <ul class="mt-space-xs space-y-space-sm">
                                            @foreach (\App\Models\Term::TRACKS as $track => $trackLabel)
                                                @if ($t = $slots->get("{$year}/{$sem}/{$track}"))
                                                    <li>
                                                        <div class="flex flex-wrap items-center gap-space-sm font-body-md text-body-md">
                                                            <span class="font-semibold text-on-surface">{{ $trackLabel }}</span>
                                                            @if ($t->is_current)<span class="rounded bg-primary px-2 py-0.5 font-body-sm text-body-sm font-medium text-on-primary">Current</span>@endif
                                                            @if ($viewing?->id === $t->id)<span class="font-body-sm text-body-sm text-secondary">You are viewing this</span>@endif
                                                        </div>
                                                        <div class="font-body-sm text-body-sm text-secondary">{{ $counted($teams[$t->id] ?? 0, 'team') }}, {{ $counted($projects[$t->id] ?? 0, 'project') }}</div>
                                                        <div class="flex flex-wrap gap-space-md">
                                                            @if ($viewing?->id !== $t->id)
                                                                <form method="POST" action="{{ route('term.select') }}">@csrf<input type="hidden" name="term" value="{{ $t->id }}"><button aria-label="View {{ $t->fullLabel() }}" class="py-1 font-label-md text-label-md font-medium text-primary hover:underline">View</button></form>
                                                            @endif
                                                            @unless ($t->is_current)
                                                                <form method="POST" action="{{ route('super-admin.terms.current', $t) }}">@csrf<button aria-label="Make {{ $t->fullLabel() }} current" class="py-1 font-label-md text-label-md font-medium text-primary hover:underline">Make current</button></form>
                                                            @endunless
                                                        </div>
                                                    </li>
                                                @else
                                                    <li><button type="button" @click="plan('{{ $year }}', '{{ $sem }}', '{{ $track }}')" aria-label="Plan {{ $trackLabel }}, {{ $year }} term {{ $sem }}" class="flex w-full items-center gap-space-xs rounded-lg border border-dashed border-outline-variant px-space-sm py-2 text-left font-body-md text-body-md text-secondary hover:border-primary hover:text-primary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ $trackLabel }}</button></li>
                                                @endif
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <form method="POST" action="{{ route('super-admin.terms.store') }}" class="space-y-space-md self-start lg:sticky lg:top-24" aria-labelledby="add-title">
                @csrf
                <div>
                    <h2 id="add-title" class="font-heading text-[18px] font-semibold text-on-surface">Add a term</h2>
                    <p class="mt-1 font-body-md text-body-md text-secondary">Pick an empty slot, or fill this in.</p>
                </div>
                <label class="block font-label-md text-label-md text-secondary">School year
                    <input name="school_year" x-model="year" value="{{ old('school_year', $suggest) }}" placeholder="2026-2027" required inputmode="numeric" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-2 font-body-md text-body-md text-on-surface ring-1 ring-outline-variant focus:outline-none focus:ring-2 focus:ring-primary">
                </label>
                @foreach ([['Semester', 'semester', 'sem', [1 => 'Term 1', 2 => 'Term 2']], ['Track', 'track', 'track', \App\Models\Term::TRACKS]] as [$legend, $name, $model, $options])
                    <fieldset>
                        <legend class="font-label-md text-label-md text-secondary">{{ $legend }}</legend>
                        <div class="mt-1 grid grid-cols-2 gap-1 rounded-lg bg-surface-container p-1">
                            @foreach ($options as $value => $label)
                                <label class="cursor-pointer rounded-md py-1.5 text-center font-label-md text-label-md font-medium text-secondary has-checked:bg-surface-container-lowest has-checked:text-on-surface has-checked:shadow-sm has-focus-visible:ring-2 has-focus-visible:ring-primary"><input type="radio" name="{{ $name }}" value="{{ $value }}" class="sr-only" x-model="{{ $model }}">{{ $label }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <label class="flex cursor-pointer items-center gap-space-sm font-body-md text-body-md text-on-surface"><input type="checkbox" name="make_current" value="1" class="rounded border-outline text-primary focus:ring-primary"> Make it the current term</label>
                <button x-ref="add" class="w-full rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Add term</button>
            </form>
        </div>
    </div>
</x-app-layout>
