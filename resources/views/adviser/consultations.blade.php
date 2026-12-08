<x-app-layout>
    <x-slot name="title">Consultations</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        @php
            $teamCount = $teams->count();
            $onTrack = $teams->filter(fn ($t) => $counts[$t->id] >= $required)->count();
            $heldTotal = $teams->sum(fn ($t) => $counts[$t->id]);
        @endphp
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative">
                <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                    <span>Adviser</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $month->format('F Y') }}</span>
                </div>
                <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Consultations</h1>
                <p class="mt-space-xs font-body-md text-body-md text-on-primary/90">Log each meeting with a team. The guidelines ask for at least {{ $required }} a month.</p>
            </div>
            <dl class="relative mt-space-lg grid grid-cols-3 gap-space-sm">
                @foreach ([[$teamCount, 'Teams', 'groups'], [$heldTotal, 'Held this month', 'event_available'], [$onTrack.' of '.$teamCount, 'On track', 'task_alt']] as [$n, $label, $icon])
                    <div class="rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                        <div class="flex items-center justify-between"><dd class="font-heading text-[30px] font-semibold leading-none tracking-tight">{{ $n }}</dd><span class="material-symbols-outlined text-[24px] text-on-primary/70">{{ $icon }}</span></div>
                        <dt class="mt-space-sm font-label-md text-label-md font-semibold">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </header>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @if ($teams->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">You are not the adviser of any team yet.</p>
        @endif

        <div class="mt-space-lg space-y-space-md">
            @foreach ($teams as $t)
                @php $n = $counts[$t->id]; $p = $t->project; @endphp
                <section x-data="{ open: {{ $focus === $t->id ? 'true' : 'false' }} }" class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-center">
                        <div>
                            <div class="font-title-md text-[17px] font-semibold text-on-surface">Team {{ $t->alias }}</div>
                            <div class="font-body-sm text-body-sm text-secondary">{{ $p->title ?: 'Untitled proposal' }} · {{ $t->activeMembers->count() }} members</div>
                        </div>
                        <div class="flex items-center gap-space-md">
                            <div class="w-48" title="{{ $n }} of {{ $required }} this month">
                                <div class="flex justify-between font-label-md text-label-md {{ $n >= $required ? 'text-emerald-700' : 'text-on-surface' }}"><span>{{ $n }} of {{ $required }} this month</span>@if ($n >= $required)<span class="material-symbols-outlined text-[18px]">check_circle</span>@endif</div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-surface-container-high"><div class="h-full rounded-full {{ $n >= $required ? 'bg-emerald-500' : 'bg-primary' }}" style="width: {{ min(100, (int) round($n / max(1, $required) * 100)) }}%"></div></div>
                            </div>
                            <button type="button" @click="open = ! open" class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface" x-text="open ? 'Close' : 'Log consultation'">Log consultation</button>
                            <a href="{{ route('consultations.export', [$t, 'csv']) }}" data-no-loader class="font-label-md text-label-md font-semibold text-primary hover:underline">CSV</a>
                            <a href="{{ route('consultations.export', [$t, 'pdf']) }}" data-no-loader class="font-label-md text-label-md font-semibold text-primary hover:underline">PDF</a>
                        </div>
                    </div>

                    <form x-show="open" x-cloak method="POST" action="{{ route('consultations.store', $t) }}" class="mt-space-md space-y-space-sm rounded-xl bg-surface-container-low p-space-md">
                        @csrf
                        <div class="grid grid-cols-1 gap-space-md md:grid-cols-3">
                            <div>
                                <label for="held-{{ $t->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Date</label>
                                <input id="held-{{ $t->id }}" type="date" name="held_on" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <fieldset class="md:col-span-2">
                                <legend class="font-label-md text-[13px] font-medium text-on-surface">Who came</legend>
                                <div class="mt-1 flex flex-wrap gap-x-space-md gap-y-1">
                                    @foreach ($t->activeMembers as $m)<label class="flex items-center gap-1.5 font-body-md text-body-md text-on-surface"><input type="checkbox" name="attendees[]" value="{{ $m->id }}" checked class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-0">{{ $m->user->name }}</label>@endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div>
                            <label for="notes-{{ $t->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Notes</label>
                            <textarea id="notes-{{ $t->id }}" name="notes" rows="3" required maxlength="3000" placeholder="What was discussed and agreed?" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                        </div>
                        <button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save consultation</button>
                    </form>

                    @if ($live[$t->id])
                        <p class="mt-space-sm flex items-center gap-space-xs font-body-md text-body-md font-semibold text-emerald-700"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>In progress now: started {{ $live[$t->id]->started_at->timezone(config('academy.timezone'))->format('g:i A') }}{{ $live[$t->id]->topic ? ' · '.$live[$t->id]->topic : '' }} · {{ $live[$t->id]->attendances->count() }} present so far</p>
                    @endif

                    <div x-data="{ details: {{ $focus === $t->id ? 'true' : 'false' }} }" class="mt-space-sm">
                        <button type="button" @click="details = ! details" class="font-label-md text-label-md font-semibold text-primary hover:underline" x-text="details ? 'Hide attendance and consultations' : 'Show attendance and consultations ({{ $logs[$t->id]->sessions()->count() }})'">Show attendance and consultations</button>
                        <div x-show="details" x-cloak x-transition.duration.200ms class="mt-space-sm">
                            @include('partials.consultation-log', ['log' => $logs[$t->id], 'live' => null])
                        </div>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
