<x-app-layout>
    <x-slot name="title">Panel Assignments</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ adding: {{ $errors->has('panel') && old('venue') ? 'true' : 'false' }} }">
        <x-page-banner :eyebrow="['Defense panels', $term?->label ?? config('academy.term_label')]" title="Panel assignments" subtitle="Schedule {{ $term?->isSystem() ? 'a system defense' : 'a proposal hearing or final defense' }} and choose its panel in the same form: a chair and at least two members, up to ten people in all.">
            <div class="flex gap-space-sm text-center">
                <div class="min-w-24 rounded-2xl bg-white/12 px-space-md py-space-sm ring-1 ring-white/20 backdrop-blur"><div class="font-heading text-[28px] font-semibold leading-none">{{ $defenses->count() }}</div><div class="mt-1 font-label-sm text-label-sm text-on-primary/80">Defenses</div></div>
                <div class="min-w-24 rounded-2xl bg-white/12 px-space-md py-space-sm ring-1 ring-white/20 backdrop-blur"><div class="font-heading text-[28px] font-semibold leading-none">{{ $needPanel }}</div><div class="mt-1 font-label-sm text-label-sm text-on-primary/80">Need a panel</div></div>
            </div>
            @if ($term)<button type="button" @click="adding = ! adding" class="flex items-center gap-1.5 rounded-full bg-white px-space-md py-2 font-label-md text-label-md font-semibold text-primary transition-opacity hover:opacity-90" x-text="adding ? 'Close' : 'Schedule a defense'">Schedule a defense</button>@endif
        </x-page-banner>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <form x-show="adding" x-cloak method="POST" action="{{ route('panels.store') }}" class="mt-space-lg grid grid-cols-1 gap-space-md rounded-xl bg-surface-container-low p-space-md md:grid-cols-12">
            @csrf
            <div class="md:col-span-4"><label for="kind" class="font-label-md text-[13px] font-medium text-on-surface">Kind</label>
                <select id="kind" name="kind" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">@php $can = \App\Models\Defense::schedulableKinds($term); @endphp
                    @if (! $term?->isSystem())<optgroup label="Capstone">@foreach (\App\Models\Defense::KINDS as $k => $label)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ $label }}</option>@endforeach</optgroup>@endif
                    <optgroup label="System defense">@foreach (\App\Models\Defense::allKinds() as $k => $label)@continue(! str_starts_with($k, \App\Models\Defense::SYSTEM))<option value="{{ $k }}" @selected(old('kind') === $k) @disabled(! isset($can[$k]))>{{ str_replace('System defense · ', '', $label) }}{{ isset($can[$k]) ? '' : ' (switched off)' }}</option>@endforeach</optgroup>
                    </select></div>
            <div class="md:col-span-4"><label for="scheduled_at" class="font-label-md text-[13px] font-medium text-on-surface">Date and time</label>
                <input id="scheduled_at" x-init="academyDate($el)" type="datetime-local" name="scheduled_at" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('scheduled_at') }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
            <div class="md:col-span-4"><label for="venue" class="font-label-md text-[13px] font-medium text-on-surface">Venue</label>
                <input id="venue" name="venue" required maxlength="120" value="{{ old('venue') }}" placeholder="Conference Hall A" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
            <div class="md:col-span-12" x-data="{ members: @js(array_pad(array_map('strval', old('members', [])), 2, '')) }">
                <div class="font-label-md text-[13px] font-medium text-on-surface">Panel <span class="font-normal text-outline">· a chair and at least two members, up to {{ \App\Services\PanelService::MAX_PANEL }} people.</span></div>
                <div class="mt-1 grid grid-cols-1 gap-space-sm md:grid-cols-3">
                    <select name="chair" aria-label="Chair" x-init="academyPick($el)" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="">Chair</option>@foreach ($roster as $r)<option value="{{ $r['user']->id }}" @selected((string) old('chair') === (string) $r['user']->id)>{{ $r['user']->name }} — {{ $r['load'] }} {{ \Illuminate\Support\Str::plural('panel', $r['load']) }}</option>@endforeach</select>
                    <template x-for="(id, i) in members" :key="i">
                        <div class="flex items-center gap-space-xs">
                            <select name="members[]" x-model="members[i]" x-init="$nextTick(() => academyPick($el))" :aria-label="'Member ' + (i + 1)" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="" x-text="'Member ' + (i + 1)"></option>@foreach ($roster as $r)<option value="{{ $r['user']->id }}">{{ $r['user']->name }} — {{ $r['load'] }} {{ \Illuminate\Support\Str::plural('panel', $r['load']) }}</option>@endforeach</select>
                            <button type="button" x-show="i >= 2" @click="members.splice(i, 1)" class="font-label-md text-label-md font-medium text-error hover:underline">Remove</button>
                        </div>
                    </template>
                </div>
                <button type="button" x-show="members.length < {{ \App\Services\PanelService::SEATS['member'] }}" @click="members.push('')" class="mt-space-xs font-label-md text-label-md font-medium text-primary hover:underline">+ Add another member</button>
            </div>
            <div class="flex items-end md:col-span-12 md:justify-end"><button class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Schedule defense</button></div>
        </form>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($defenses->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No defenses scheduled yet. Use “Schedule a defense” to add the first one.</p>
        @else
            @php $pastCount = $defenses->filter->hasPassed()->count(); @endphp
            <div x-data="{ showPast: false }">
            @if ($pastCount)
                <div class="mt-space-lg flex items-center justify-between gap-space-sm rounded-xl bg-surface-container px-space-md py-space-xs">
                    <span class="font-body-md text-body-md text-secondary"><span class="material-symbols-outlined align-middle text-[18px]">inventory_2</span> {{ $pastCount }} past {{ str('defense')->plural($pastCount) }} are kept apart below the active ones.</span>
                    <button type="button" @click="showPast = ! showPast" class="rounded-full px-space-sm py-1 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container-high" x-text="showPast ? 'Hide past defenses' : 'Show past defenses'"></button>
                </div>
            @endif
            <ul class="mt-space-lg space-y-space-sm">
                @foreach ($defenses as $d)
                    @php
                        $chair = $d->panel->firstWhere('role', 'chair'); $members = $d->panel->where('role', 'member'); $complete = $d->isPanelComplete();
                    @endphp
                    <li x-data="{ editing: false, archiving: false }" @if ($d->hasPassed()) x-show="showPast" x-cloak @endif class="rounded-2xl bg-surface-container-lowest px-space-md ring-1 ring-outline-variant/40 transition hover:shadow-md">
                        <div class="grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md md:grid-cols-12">
                            <div class="md:col-span-3">
                                @if ($d->team)<div class="font-label-md text-label-md font-semibold text-on-surface">Team {{ $d->team->alias }}</div>
                                @else
                                    @php
                                        $open = $teams->reject(fn ($t) => $defenses->contains(fn ($x) => $x->team_id === $t->id && $x->kind === $d->kind));
                                        // For a final defense, teams whose adviser approved the final manuscript come first.
                                        if ($d->kind === 'final') { $open = $open->sortByDesc(fn ($t) => (int) $t->project?->readyForFinalDefense())->values(); }
                                    @endphp
                                    <form method="POST" action="{{ route('panels.team', $d) }}" class="flex items-center gap-space-xs">
                                        @csrf @method('PUT')
                                        <select name="team_id" required aria-label="Assign a team" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-1 font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                            <option value="">{{ $open->isEmpty() ? 'No team free' : 'Assign a team' }}</option>@foreach ($open as $t)<option value="{{ $t->id }}">{{ $t->alias }}@if ($d->kind === 'final' && $t->project?->readyForFinalDefense()) · ready for defense @endif</option>@endforeach
                                        </select>
                                        <button class="font-label-md text-label-md font-medium text-primary hover:underline">Assign</button>
                                    </form>
                                @endif
                                <div class="font-body-sm text-body-sm text-secondary">{{ $d->kindLabel() }}</div>
                            </div>
                            <div class="md:col-span-3">
                                <div class="font-label-md text-label-md text-on-surface">{{ $d->scheduled_at->format('D, M j · g:i A') }}</div>
                                <div class="font-body-sm text-body-sm text-secondary">{{ $d->venue }}</div>
                            </div>
                            <div class="md:col-span-4">
                                <div class="font-label-md text-label-md text-on-surface">{{ $chair ? 'Chair: '.$chair->user->name : 'No chair yet' }}</div>
                                <div class="font-body-sm text-body-sm text-secondary">{{ $members->isEmpty() ? 'No members yet' : $members->map(fn ($m) => $m->user->name)->implode(', ') }}</div>
                            </div>
                            <div class="flex items-center justify-between md:col-span-2 md:justify-end md:gap-space-sm">
                                <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $complete ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>{{ $complete ? 'Panel complete' : 'Needs panel' }}</span>
                                <button type="button" @click="editing = ! editing" class="font-label-md text-label-md font-medium text-primary hover:underline">Edit</button>
                                <button type="button" @click="archiving = true" class="font-label-md text-label-md font-medium text-error hover:underline" title="Archive this defense">Archive</button>
                            </div>
                        </div>
                        <div x-show="archiving" x-cloak x-transition.opacity @keydown.escape.window="archiving = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-space-md" @click.self="archiving = false">
                            <div role="alertdialog" aria-modal="true" aria-label="Archive defense" class="w-full max-w-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl ring-1 ring-outline-variant/40">
                                <div class="flex items-start gap-space-md">
                                    <span class="material-symbols-outlined rounded-full bg-error-container p-2 text-error">inventory_2</span>
                                    <div>
                                        <h2 class="font-heading text-[20px] font-semibold text-on-surface">Archive this defense?</h2>
                                        <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $d->team ? 'Team '.$d->team->alias : 'No team yet' }} · {{ $d->kindLabel() }} · {{ $d->scheduled_at->format('D, M j · g:i A') }}</p>
                                        <p class="mt-space-sm font-body-md text-body-md text-on-surface">It disappears from this list. Its panel and scores are kept, and you can schedule it again.</p>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('panels.archive', $d) }}" class="mt-space-lg flex justify-end gap-space-sm">
                                    @csrf @method('DELETE')
                                    <button type="button" @click="archiving = false" class="rounded-lg bg-surface-container-low px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container">Cancel</button>
                                    <button class="rounded-lg bg-error px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-error hover:opacity-90">Archive</button>
                                </form>
                            </div>
                        </div>
                        <div x-show="editing" x-cloak x-transition.opacity @keydown.escape.window="editing = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-space-md" @click.self="editing = false">
                            <div role="dialog" aria-modal="true" aria-label="Edit defense" class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl ring-1 ring-outline-variant/40">
                                <div class="mb-space-md flex items-start justify-between gap-space-md">
                                    <div>
                                        <h2 class="font-heading text-[20px] font-semibold text-on-surface">Edit defense</h2>
                                        <p class="font-body-sm text-body-sm text-secondary">{{ $d->team ? 'Team '.$d->team->alias : 'No team yet' }} · {{ $d->kindLabel() }}</p>
                                    </div>
                                    <button type="button" @click="editing = false" aria-label="Close" class="rounded-full p-1 text-secondary hover:bg-surface-container-low hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
                                </div>
                                <div class="grid grid-cols-1 gap-space-md md:grid-cols-12">
                            <form method="POST" action="{{ route('panels.update', $d) }}" class="grid grid-cols-1 gap-space-sm md:col-span-12 md:grid-cols-12">
                                @csrf @method('PUT')
                                <div class="md:col-span-4"><label for="at-{{ $d->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Date and time</label>
                                    <input id="at-{{ $d->id }}" x-init="academyDate($el)" type="datetime-local" name="scheduled_at" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ $d->scheduled_at->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
                                <div class="md:col-span-3"><label for="venue-{{ $d->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Venue</label>
                                    <input id="venue-{{ $d->id }}" name="venue" required maxlength="120" value="{{ $d->venue }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
                                @php $kinds = \App\Models\Defense::schedulableKinds($term); $kinds[$d->kind] ??= $d->kindLabel(); @endphp
                                <div class="md:col-span-3"><label for="kind-{{ $d->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Kind</label>
                                    @if ($d->scores()->exists() || $d->rubric !== null)
                                        <p class="mt-1 rounded-lg bg-surface-container px-space-sm py-space-sm font-body-md text-body-md text-secondary" title="Scoring has started, so the kind can no longer change.">{{ $d->kindLabel() }}</p>
                                    @else
                                        <select id="kind-{{ $d->id }}" name="kind" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">@foreach ($kinds as $k => $label)<option value="{{ $k }}" @selected($d->kind === $k)>{{ $label }}</option>@endforeach</select>
                                    @endif
                                </div>
                                <div class="flex items-end md:col-span-2"><button class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save</button></div>
                            </form>
                            <form method="POST" action="{{ route('panels.save', $d) }}" class="md:col-span-12" x-data="{ members: @js(array_pad($members->pluck('user_id')->map(fn ($id) => (string) $id)->values()->all(), 2, '')) }">
                                @csrf @method('PUT')
                                <div class="font-label-md text-[13px] font-medium text-on-surface">Panel <span class="font-normal text-outline">· a chair and at least two members, up to {{ \App\Services\PanelService::MAX_PANEL }} people. Clashes are checked when you save.</span></div>
                                <div class="mt-1 grid grid-cols-1 gap-space-sm md:grid-cols-3">
                                    <select name="chair" aria-label="Chair" x-init="academyPick($el)" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="">Chair</option>@foreach ($roster as $r)<option value="{{ $r['user']->id }}" @selected($chair && $chair->user_id === $r['user']->id)>{{ $r['user']->name }} — {{ $r['load'] }} {{ \Illuminate\Support\Str::plural('panel', $r['load']) }}</option>@endforeach</select>
                                    <template x-for="(id, i) in members" :key="i">
                                        <div class="flex items-center gap-space-xs">
                                            <select name="members[]" x-model="members[i]" x-init="$nextTick(() => academyPick($el))" :aria-label="'Member ' + (i + 1)" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="" x-text="'Member ' + (i + 1)"></option>@foreach ($roster as $r)<option value="{{ $r['user']->id }}">{{ $r['user']->name }} — {{ $r['load'] }} {{ \Illuminate\Support\Str::plural('panel', $r['load']) }}</option>@endforeach</select>
                                            <button type="button" x-show="i >= 2" @click="members.splice(i, 1)" class="font-label-md text-label-md font-medium text-error hover:underline">Remove</button>
                                        </div>
                                    </template>
                                </div>
                                <button type="button" x-show="members.length < {{ \App\Services\PanelService::SEATS['member'] }}" @click="members.push('')" class="mt-space-xs font-label-md text-label-md font-medium text-primary hover:underline">+ Add another member</button>
                                <div class="mt-space-sm flex md:justify-end"><button class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save panel</button></div>
                            </form>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            </div>
        @endunless
    </div>
</x-app-layout>
