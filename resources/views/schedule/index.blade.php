<x-app-layout>
    <x-slot name="title">Defense Schedules</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ sel: null }">
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-col justify-between gap-space-md lg:flex-row lg:items-start">
                <div>
                    <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80"><span>Defenses</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span></div>
                    <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Defense schedule</h1>
                    <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-on-primary/90">{{ $manage ? 'Every proposal hearing and final defense of the term.' : 'The defenses of the teams you advise and the panels you sit on.' }}</p>
                </div>
                @if ($manage)<a href="{{ route('panels.index') }}" class="inline-flex items-center gap-1.5 self-start rounded-full bg-white px-space-md py-2 font-label-md text-label-md font-semibold text-primary transition-opacity hover:opacity-90"><span class="material-symbols-outlined text-[18px]">group</span>Panels and scheduling</a>@endif
            </div>
            <dl class="relative mt-space-lg grid grid-cols-2 gap-space-sm md:max-w-md">
                @foreach ([[$upcoming->count(), 'Upcoming', 'event_upcoming'], [$thisWeek, 'Next 7 days', 'today']] as [$n, $label, $icon])
                    <div class="rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                        <div class="flex items-center justify-between"><dd class="font-heading text-[30px] font-semibold leading-none tracking-tight">{{ $n }}</dd><span class="material-symbols-outlined text-[24px] text-on-primary/70">{{ $icon }}</span></div>
                        <dt class="mt-space-sm font-label-md text-label-md font-semibold">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </header>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($defenses->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No defenses are scheduled yet.@if ($manage) Schedule one from <a href="{{ route('panels.index') }}" class="font-semibold text-primary hover:underline">Panel assignments</a>.@endif</p>
        @else
            {{-- Needs attention --}}
            @if ($attention->isNotEmpty())
                <section class="mt-space-lg rounded-xl bg-amber-50 p-space-md ring-1 ring-amber-200" aria-label="Needs attention">
                    <h2 class="font-label-md text-label-md font-semibold text-amber-900">Panel still incomplete within two weeks</h2>
                    <ul class="mt-1 space-y-0.5">
                        @foreach ($attention as $d)
                            <li class="font-body-md text-body-md text-amber-900">{{ $d->team ? 'Team '.$d->team->alias : 'No team yet' }} · {{ $d->kindLabel() }} · {{ $d->scheduled_at->format('M j, g:i A') }}@if ($manage) · <a href="{{ route('panels.index') }}" class="font-semibold underline">Complete the panel</a>@endif</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Calendar --}}
            <section class="mt-space-lg" aria-label="Calendar">
                <div class="mb-space-sm flex flex-wrap items-center justify-end gap-space-md font-label-sm text-label-sm text-secondary">
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full" style="background: #2563eb"></span>Panel complete</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full" style="background: #b45309"></span>Needs panel</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full" style="background: #737686"></span>Held</span>
                </div>
                <div x-data x-init="window.academyCalendar($refs.cal, { events: @js($events), initialDate: @js($initialDate), onEventClick: (e) => { sel = e.extendedProps; $nextTick(() => document.getElementById('defense-detail')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })) } })">
                    <div x-ref="cal" class="academy-calendar"></div>
                </div>
            </section>

            {{-- Selected defense --}}
            <section id="defense-detail" x-show="sel" x-cloak class="mt-space-lg rounded-xl bg-surface-container-low p-space-md" aria-label="Defense details">
                <template x-if="sel">
                    <div class="flex flex-col justify-between gap-space-md md:flex-row">
                        <div>
                            <div class="font-label-sm text-label-sm uppercase tracking-wider text-outline" x-text="sel.kind"></div>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface" x-text="(sel.team ? 'Team ' + sel.team : 'No team yet')"></h2>
                            <p class="font-body-md text-body-md text-secondary" x-text="sel.project || 'Untitled proposal'"></p>
                            <p class="mt-space-xs font-label-md text-label-md text-on-surface"><span x-text="sel.when"></span> · <span x-text="sel.venue"></span></p>
                            <p class="font-body-sm text-body-sm text-secondary" x-show="sel.adviser" x-text="'Adviser: ' + sel.adviser"></p>
                            <a x-show="sel.url" :href="sel.url" class="mt-space-xs inline-block font-label-md text-label-md font-semibold text-primary hover:underline" x-text="sel.complete ? 'Open panel' : 'Complete the panel'"></a>
                        </div>
                        <div class="md:min-w-64">
                            <div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Panel</div>
                            <ul class="mt-1 space-y-1">
                                <template x-for="m in sel.panel" :key="m.name + m.role"><li class="font-body-md text-body-md text-on-surface"><span x-text="m.name"></span> <span class="text-secondary" x-text="'· ' + m.role"></span><span x-show="m.me" class="ml-1 rounded-full bg-primary-fixed px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary-fixed">You</span></li></template>
                                <li x-show="sel.panel.length === 0" class="font-body-md text-body-md text-amber-800">No panel yet</li>
                            </ul>
                        </div>
                    </div>
                </template>
            </section>

            {{-- Upcoming --}}
            <section class="mt-space-xl" aria-label="Upcoming defenses">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Coming up</h2>
                @if ($upcoming->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">Nothing upcoming. All scheduled defenses are in the past.</p>
                @else
                    <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                        @foreach ($upcoming->take(10) as $d)
                            @php $chair = $d->panel->firstWhere('role', 'chair'); @endphp
                            <li class="grid grid-cols-1 gap-x-space-lg gap-y-1 py-space-sm md:grid-cols-12 md:items-center">
                                <div class="md:col-span-3"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $d->scheduled_at->format('D, M j') }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $d->scheduled_at->format('g:i A') }} · {{ $d->scheduled_at->diffForHumans() }}</div></div>
                                <div class="md:col-span-4"><div class="font-label-md text-label-md text-on-surface">{{ $d->team ? 'Team '.$d->team->alias : 'No team yet' }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $d->kindLabel() }} · {{ $d->venue }}</div></div>
                                <div class="md:col-span-3 font-body-sm text-body-sm text-secondary">{{ $chair ? 'Chair: '.$chair->user->name : 'No chair yet' }}</div>
                                <div class="md:col-span-2 md:text-right"><span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $d->isPanelComplete() ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>{{ $d->isPanelComplete() ? 'Panel complete' : 'Needs panel' }}</span></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endunless
    </div>
</x-app-layout>
