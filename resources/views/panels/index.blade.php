<x-app-layout>
    <x-slot name="title">Panel Assignments</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ adding: {{ $errors->has('panel') && old('venue') ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Defense panels</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Panel <span class="text-primary">assignments</span></h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Schedule a team's proposal hearing or final defense, then choose its panel: a chair and at least two members, plus an optional content expert, up to ten people in all. A team's adviser can never sit on its panel.</p>
            </div>
            <div class="flex items-end gap-space-lg">
                <dl class="flex gap-space-lg">
                    <div><dt class="font-label-sm text-label-sm text-outline">Defenses</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $defenses->count() }}</dd></div>
                    <div><dt class="font-label-sm text-label-sm text-outline">Need a panel</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $needPanel }}</dd></div>
                </dl>
                @if ($term && $teams->isNotEmpty())<button type="button" @click="adding = ! adding" class="rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface" x-text="adding ? 'Close' : 'Schedule a defense'">Schedule a defense</button>@endif
            </div>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <form x-show="adding" x-cloak method="POST" action="{{ route('panels.store') }}" class="mt-space-lg grid grid-cols-1 gap-space-md rounded-xl bg-surface-container-low p-space-md md:grid-cols-12">
            @csrf
            <div class="md:col-span-3"><label for="team_id" class="font-label-md text-[13px] font-medium text-on-surface">Team</label>
                <select id="team_id" name="team_id" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="">Choose a team</option>@foreach ($teams as $t)<option value="{{ $t->id }}" @selected(old('team_id') == $t->id)>{{ $t->alias }}{{ $t->project?->title ? ' · '.\Illuminate\Support\Str::limit($t->project->title, 30) : '' }}</option>@endforeach
                </select></div>
            <div class="md:col-span-2"><label for="kind" class="font-label-md text-[13px] font-medium text-on-surface">Kind</label>
                <select id="kind" name="kind" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">@foreach (\App\Models\Defense::KINDS as $k => $label)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ $label }}</option>@endforeach</select></div>
            <div class="md:col-span-3"><label for="scheduled_at" class="font-label-md text-[13px] font-medium text-on-surface">Date and time</label>
                <input id="scheduled_at" type="datetime-local" name="scheduled_at" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('scheduled_at') }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
            <div class="md:col-span-3"><label for="venue" class="font-label-md text-[13px] font-medium text-on-surface">Venue</label>
                <input id="venue" name="venue" required maxlength="120" value="{{ old('venue') }}" placeholder="Conference Hall A" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
            <div class="flex items-end md:col-span-1"><button class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Add</button></div>
        </form>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($defenses->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">{{ $teams->isEmpty() ? 'No teams yet, so there is nothing to schedule.' : 'No defenses scheduled yet. Use “Schedule a defense” to add the first one.' }}</p>
        @else
            <ul class="mt-space-xl divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                @foreach ($defenses as $d)
                    @php
                        $chair = $d->panel->firstWhere('role', 'chair'); $members = $d->panel->where('role', 'member'); $complete = $d->isPanelComplete();
                    @endphp
                    <li>
                        <a href="{{ route('panels.show', $d) }}" class="group grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md transition-colors hover:bg-surface-container-low/60 md:grid-cols-12">
                            <div class="md:col-span-3">
                                <div class="font-label-md text-label-md font-semibold text-on-surface group-hover:text-primary">Team {{ $d->team->alias }}</div>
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
                                <span class="material-symbols-outlined text-[18px] text-outline opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endunless
    </div>
</x-app-layout>
