<x-app-layout>
    <x-slot name="title">Terms</x-slot>

    @php
        $current = $terms->first(fn ($t) => $t->is_current && $t->track === 'capstone');
        $currentSys = $terms->first(fn ($t) => $t->is_current && $t->track === 'system');
        $viewing = \App\Models\Term::viewing();
        $nextYear = $current ? ((int) substr($current->school_year, 0, 4) + ($current->semester == 2 ? 1 : 0)) : (int) date('Y');
        $suggest = $nextYear.'-'.($nextYear + 1);
        $suggestSem = $current && $current->semester == 1 ? 2 : 1;
    @endphp

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[30px] font-semibold leading-tight tracking-tight text-on-surface">Academic <span class="text-primary">terms</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">The current term is where new teams are created. Staff can look at any other term from the top bar, and nothing from earlier terms is ever deleted.</p>

        @if (session('status'))<div class="mt-space-lg rounded-xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-xl bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div class="mt-space-lg grid gap-space-md lg:grid-cols-5">
            {{-- Current term: the hero card --}}
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary to-primary-container p-space-lg text-on-primary lg:col-span-3 lg:self-start">
                <span class="material-symbols-outlined pointer-events-none absolute -right-4 -top-6 text-[150px] opacity-10" aria-hidden="true">calendar_month</span>
                @if ($current)
                    <span class="inline-flex items-center gap-1 rounded-full bg-white/20 px-3 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-widest"><span class="h-2 w-2 rounded-full bg-emerald-300"></span>Current term</span>
                    <h2 class="mt-space-md font-heading text-[28px] font-semibold leading-tight">{{ $current->label }}</h2>
                    <div class="mt-space-lg flex gap-space-lg">
                        <div><div class="font-heading text-[34px] font-semibold leading-none">{{ $teams[$current->id] ?? 0 }}</div><div class="mt-1 font-label-md text-label-md opacity-80">{{ \Illuminate\Support\Str::plural('team', $teams[$current->id] ?? 0) }}</div></div>
                        <div><div class="font-heading text-[34px] font-semibold leading-none">{{ $projects[$current->id] ?? 0 }}</div><div class="mt-1 font-label-md text-label-md opacity-80">{{ \Illuminate\Support\Str::plural('project', $projects[$current->id] ?? 0) }}</div></div>
                    </div>
                    @php $dc = ($defenses[$current->id] ?? collect()); @endphp
                    <div class="mt-space-lg border-t border-white/20 pt-space-md">
                        <div class="font-label-sm text-label-sm uppercase tracking-widest opacity-80">Defenses</div>
                        <div class="mt-space-xs flex flex-wrap gap-space-xs">
                            <span class="rounded-full bg-white/15 px-3 py-1 font-label-md text-label-md font-semibold">Proposal · {{ $dc->firstWhere('kind', 'proposal')->n ?? 0 }}</span>
                            <span class="rounded-full bg-white/15 px-3 py-1 font-label-md text-label-md font-semibold">Final · {{ $dc->firstWhere('kind', 'final')->n ?? 0 }}</span>
                        </div>
                    </div>
                @else
                    <h2 class="font-heading text-[24px] font-semibold">No term is open</h2>
                    <p class="mt-1 font-body-md text-body-md opacity-90">Add one so students can create teams.</p>
                @endif
            </section>

            @if ($currentSys)
                @php $sc = ($defenses[$currentSys->id] ?? collect())->sum('n'); @endphp
                <section class="rounded-3xl bg-gradient-to-br from-tertiary to-tertiary-container p-space-lg text-on-tertiary lg:col-span-3">
                    <span class="inline-flex items-center gap-1 rounded-full bg-white/20 px-3 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-widest"><span class="h-2 w-2 rounded-full bg-emerald-300"></span>Current system defense term</span>
                    <h2 class="mt-space-sm font-heading text-[22px] font-semibold leading-tight">{{ $currentSys->label }}</h2>
                    <div class="mt-space-sm font-body-md text-body-md opacity-90">{{ $teams[$currentSys->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('team', $teams[$currentSys->id] ?? 0) }} · {{ $sc }} {{ \Illuminate\Support\Str::plural('defense', $sc) }}</div>
                </section>
            @endif

            {{-- Add a term --}}
            <form method="POST" action="{{ route('super-admin.terms.store') }}" class="rounded-3xl bg-surface-container-low p-space-lg lg:col-span-2 lg:self-start" x-data="{ sem: '{{ old('semester', $suggestSem) }}', track: '{{ old('track', 'capstone') }}' }">
                @csrf
                <h2 class="font-title-md text-[16px] font-semibold text-on-surface">Open a new term</h2>
                <div class="mt-space-md font-label-md text-label-md text-secondary">Defense track</div>
                <div class="mt-1 grid grid-cols-2 gap-1 rounded-full bg-surface-container p-1" role="radiogroup">
                    @foreach (\App\Models\Term::TRACKS as $tk => $tl)
                        <label class="cursor-pointer rounded-full py-1.5 text-center font-label-md text-label-md font-semibold transition" :class="track == '{{ $tk }}' ? 'bg-primary text-on-primary shadow' : 'text-secondary hover:text-on-surface'">
                            <input type="radio" name="track" value="{{ $tk }}" class="sr-only" x-model="track">{{ $tl }}
                        </label>
                    @endforeach
                </div>
                <label class="mt-space-md block font-label-md text-label-md text-secondary">School year
                    <input name="school_year" value="{{ old('school_year', $suggest) }}" placeholder="2026-2027" required inputmode="numeric" class="mt-1 w-full rounded-xl border-0 bg-surface px-space-sm py-space-sm font-body-md text-body-md text-on-surface ring-1 ring-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-primary">
                </label>
                <div class="mt-space-md font-label-md text-label-md text-secondary">Semester</div>
                <div class="mt-1 grid grid-cols-2 gap-1 rounded-full bg-surface-container p-1" role="radiogroup">
                    @foreach ([1 => 'Term 1', 2 => 'Term 2'] as $n => $lbl)
                        <label class="cursor-pointer rounded-full py-1.5 text-center font-label-md text-label-md font-semibold transition" :class="sem == '{{ $n }}' ? 'bg-primary text-on-primary shadow' : 'text-secondary hover:text-on-surface'">
                            <input type="radio" name="semester" value="{{ $n }}" class="sr-only" x-model="sem">{{ $lbl }}
                        </label>
                    @endforeach
                </div>
                <label class="mt-space-md flex cursor-pointer items-center gap-space-sm font-body-md text-body-md text-on-surface"><input type="checkbox" name="make_current" value="1" class="rounded"> Make it the current term</label>
                <button class="mt-space-md w-full rounded-full bg-primary px-space-md py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">Add term</button>
            </form>
        </div>

        {{-- Every term, newest first, as a timeline --}}
        <h2 class="mt-space-xl font-title-md text-[16px] font-semibold text-on-surface">All terms</h2>
        <ol class="relative mt-space-md space-y-space-sm border-l-2 border-outline-variant/50 pl-space-lg">
            @forelse ($terms as $t)
                <li class="relative">
                    <span class="absolute -left-[calc(var(--spacing-space-lg,1.5rem)+7px)] top-5 h-3 w-3 rounded-full ring-4 ring-surface {{ $t->is_current ? 'bg-primary' : 'bg-outline-variant' }}"></span>
                    <div class="flex flex-col justify-between gap-space-sm rounded-2xl bg-surface-container-low p-space-md sm:flex-row sm:items-center {{ $viewing?->id === $t->id ? 'ring-2 ring-primary/60' : '' }}">
                        <div>
                            <div class="flex flex-wrap items-center gap-space-xs">
                                <span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $t->label }}</span>@if ($t->isSystem())<span class="rounded-full bg-tertiary-fixed px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-tertiary-fixed">System Defense</span>@endif
                                @if ($t->is_current)<span class="rounded-full bg-emerald-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-emerald-800">Current</span>@endif
                                @if ($viewing?->id === $t->id && ! $t->is_current)<span class="rounded-full bg-tertiary-fixed px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-tertiary-fixed">Viewing</span>@endif
                            </div>
                            <div class="mt-0.5 font-body-sm text-body-sm text-secondary">{{ $teams[$t->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('team', $teams[$t->id] ?? 0) }} · {{ $projects[$t->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('project', $projects[$t->id] ?? 0) }}</div>
                        </div>
                        <div class="flex items-center gap-space-xs">
                            @if ($viewing?->id !== $t->id)
                                <form method="POST" action="{{ route('term.select') }}">@csrf<input type="hidden" name="term" value="{{ $t->id }}"><button class="rounded-full px-space-sm py-1.5 font-label-md text-label-md font-semibold text-secondary hover:bg-surface-container">View</button></form>
                            @endif
                            @unless ($t->is_current)
                                <form method="POST" action="{{ route('super-admin.terms.current', $t) }}">@csrf<button class="rounded-full bg-primary/10 px-space-sm py-1.5 font-label-md text-label-md font-semibold text-primary hover:bg-primary/20">Make current</button></form>
                            @endunless
                        </div>
                    </div>
                </li>
            @empty
                <li class="py-space-md font-body-md text-body-md text-secondary">No term yet. Add one so students can create teams.</li>
            @endforelse
        </ol>
    </div>
</x-app-layout>
