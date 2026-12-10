<x-app-layout>
    <x-slot name="title">Defense Schedules</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-init="@if (session('status')) say(@js(session('status'))) @endif @if ($errors->any()) say(@js($errors->first()), false) @endif" x-data="{ sel: null, toast: null, toastOk: true, say(msg, ok = true) { this.toast = msg; this.toastOk = ok; clearTimeout(this._t); this._t = setTimeout(() => this.toast = null, 4500) } }">
        <h1 class="sr-only">Defense schedule</h1>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($defenses->isEmpty() && ! $manage)
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No defenses are scheduled yet.</p>
        @else
            {{-- Needs attention --}}
            @if ($attention->isNotEmpty())
                <section class="mt-space-lg rounded-xl bg-amber-50 p-space-md ring-1 ring-amber-200" aria-label="Needs attention">
                    <h2 class="font-label-md text-label-md font-semibold text-amber-900">Panel still incomplete within two weeks</h2>
                    <ul class="mt-1 space-y-0.5">
                        @foreach ($attention as $d)
                            <li class="font-body-md text-body-md text-amber-900">{{ $d->team ? 'Team '.$d->team->alias : 'No team yet' }} · {{ $d->kindLabel() }} · {{ $d->scheduled_at->format('M j, g:i A') }}@if ($manage) · <button type="button" @click="$dispatch('open-composer', { edit: @js($events->firstWhere('id', (string) $d->id)['extendedProps']['edit'] ?? null) })" class="font-semibold underline">Complete the panel</button>@endif</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Calendar --}}
            <section class="mt-space-lg" aria-label="Calendar">
                @if ($manage)
                    <p class="mb-space-xs font-body-sm text-body-sm text-secondary">Click or drag an empty slot to schedule a defense. Drag a defense to move it to another time.</p>
                    <div x-show="toast" x-cloak x-transition role="status" class="mb-space-sm rounded-lg px-space-md py-space-sm font-body-md text-body-md" :class="toastOk ? 'bg-secondary-container text-on-secondary-container' : 'bg-error-container text-on-error-container'" x-text="toast"></div>
                @endif

                <div class="grid gap-space-md {{ $manage ? 'lg:grid-cols-[15rem_minmax(0,1fr)]' : '' }}">
                @if ($manage)
                    <aside class="space-y-space-md">
                        <button type="button" @click="$dispatch('open-composer', { at: '' })" class="inline-flex items-center gap-2 rounded-2xl bg-white px-space-md py-3 font-label-md text-label-md font-semibold text-on-surface shadow-md ring-1 ring-outline-variant/40 transition-shadow hover:shadow-lg"><span class="material-symbols-outlined text-[24px] text-primary">add</span>Create</button>
                        <div x-data x-init="window.academyMiniCalendar($refs.mini, { initialDate: @js($initialDate), onPick: (d) => window.__defenseCal?.gotoDate(d) })"><div x-ref="mini" class="academy-mini"></div></div>
                        <div x-data="{ f: '', track: @js($teamLists->keys()->first() ?? 'capstone') }">
                            <h2 class="font-label-md text-label-md font-semibold text-on-surface">Teams to schedule</h2>
                            <p class="font-body-sm text-body-sm text-secondary">Drag a team onto the calendar.</p>
                            @if ($teamLists->count() > 1)
                                <div role="tablist" aria-label="Defense" class="mt-space-xs inline-flex w-full rounded-full bg-surface-container p-0.5">
                                    @foreach (['capstone' => 'Capstone', 'system' => 'System'] as $key => $label)
                                        @continue(! $teamLists->has($key))
                                        <button type="button" role="tab" @click="track = '{{ $key }}'" :aria-selected="track === '{{ $key }}'" class="flex-1 rounded-full px-2 py-1 font-label-sm text-label-sm font-semibold transition-colors" :class="track === '{{ $key }}' ? 'bg-primary text-on-primary' : 'text-secondary hover:bg-surface-container-high'">{{ $label }} <span class="opacity-70">{{ $teamLists[$key]->count() }}</span></button>
                                    @endforeach
                                </div>
                            @endif
                            <input type="search" x-model="f" placeholder="Search teams" aria-label="Search teams" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-1.5 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary">
                            @foreach ($teamLists as $track => $list)
                                <ul x-show="track === '{{ $track }}'" x-init="window.academyTeamDrag($el)" aria-label="{{ $track === 'system' ? 'System defense' : 'Capstone defense' }} teams" class="mt-1 max-h-64 space-y-1 overflow-y-auto pr-0.5">
                                    @forelse ($list as $t)
                                        <li class="team-chip flex cursor-grab items-center gap-2 rounded-xl bg-surface-container-lowest px-2.5 py-1.5 shadow-sm ring-1 ring-outline-variant/50 active:cursor-grabbing" data-team="{{ $t['id'] }}" data-alias="{{ $t['alias'] }}" data-track="{{ $track }}" x-show="!f || @js(mb_strtolower($t['alias'].' '.$t['project'])).includes(f.toLowerCase())">
                                            <span class="material-symbols-outlined text-[18px] text-outline">drag_indicator</span>
                                            <span class="min-w-0"><span class="block truncate font-label-md text-label-md font-medium text-on-surface">Team {{ $t['alias'] }}</span>@if ($t['project'])<span class="block truncate font-body-sm text-body-sm text-secondary">{{ $t['project'] }}</span>@endif @if ($t['scheduled'])<span class="flex items-center gap-1 truncate font-label-sm text-label-sm text-emerald-700"><span class="material-symbols-outlined text-[14px]">event_available</span>{{ implode(', ', $t['scheduled']) }}</span>@endif</span>
                                        </li>
                                    @empty
                                        <li class="font-body-sm text-body-sm text-secondary">No teams in this term yet.</li>
                                    @endforelse
                                </ul>
                            @endforeach
                            @if ($teamLists->isEmpty())<p class="mt-1 font-body-sm text-body-sm text-secondary">No defenses can be scheduled in this term yet.</p>@endif
                        </div>
                        <div class="space-y-1.5 font-label-sm text-label-sm text-secondary">
                            <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background: #2563eb"></span>Panel complete</span>
                            <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background: #b45309"></span>Needs panel</span>
                            <span class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background: #737686"></span>Held</span>
                        </div>
                    </aside>
                @endif
                <div class="min-w-0">
                @unless ($manage)
                <div class="mb-space-sm flex flex-wrap items-center justify-end gap-space-md font-label-sm text-label-sm text-secondary">
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full" style="background: #2563eb"></span>Panel complete</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full" style="background: #b45309"></span>Needs panel</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full" style="background: #737686"></span>Held</span>
                </div>
                @endunless
                <div x-data x-init="window.academyCalendar($refs.cal, {
                        events: @js($events), initialDate: @js($initialDate), slotMinutes: @js($minutes), editable: @js($manage),
                        onEventClick: (e, pos) => {
                            @if ($manage) if (e.extendedProps.edit) { $dispatch('open-composer', { edit: e.extendedProps.edit, ...pos }); return; } @endif
                            sel = e.extendedProps; $nextTick(() => document.getElementById('defense-detail')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })) },
                        @if ($manage)
                        onSelect: (start, pos) => $dispatch('open-composer', { at: localStamp(start), ...pos }),
                        onDrop: (start, pos, team, track) => $dispatch('open-composer', { at: localStamp(start), team, track, ...pos }),
                        onMove: async (event, start) => {
                            const res = await fetch(event.extendedProps.moveUrl, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ scheduled_at: localStamp(start) }) });
                            const data = await res.json().catch(() => ({}));
                            if (! res.ok) { say(data.message || Object.values(data.errors || {})[0]?.[0] || 'That defense could not be moved.', false); throw new Error('rejected'); }
                            say(data.message);
                        },
                        @endif
                    }).then((c) => window.__defenseCal = c)">
                    <div x-ref="cal" class="academy-calendar"></div>
                </div>
                </div>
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

    @if ($manage && $term)
        @include('schedule._composer')
    @endif

    <script>
        /** A Date as the local "YYYY-MM-DDTHH:mm" the server expects (not UTC). */
        window.localStamp = (d) => {
            const p = (n) => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + 'T' + p(d.getHours()) + ':' + p(d.getMinutes());
        };
    </script>
</x-app-layout>
