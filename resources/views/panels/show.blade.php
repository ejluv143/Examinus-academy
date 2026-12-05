@php
    // The two required members, then every extra member already invited, then one empty seat to invite another (ten in all).
    $seats = [['chair', 'Chair', $chair, true]];
    foreach ($members as $i => $m) { $seats[] = ['member', 'Member '.($i + 1), $m, $i < 2]; }
    for ($i = $members->count(); $i < max(2, min($members->count() + 1, 8)); $i++) { $seats[] = ['member', 'Member '.($i + 1), null, $i < 2]; }
    $seats[] = ['expert', 'Content expert', $expert, false];
    $full = $defense->panel->count() >= \App\Services\PanelService::MAX_PANEL;
    $eligible = $candidates->whereNull('reason')->count();
@endphp

<x-app-layout>
    <x-slot name="title">Panel · {{ $team->alias }}</x-slot>

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl" x-data="{ edit: false }">
        <a href="{{ route('panels.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All defenses</a>

        <div class="mt-space-md flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $defense->kindLabel() }}@if ($team->project?->code) · {{ $team->project->code }}@endif</div>
                <h1 class="mt-0.5 font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Team {{ $team->alias }}</h1>
                <p class="font-body-md text-body-md text-secondary">{{ $team->project?->title ?: 'Untitled proposal' }}</p>
            </div>
            <span class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold ring-1 ring-outline-variant/60 md:self-end"><span class="h-2 w-2 rounded-full {{ $complete ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>{{ $complete ? 'Panel complete' : 'Needs panel' }}</span>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        {{-- When and where --}}
        <section class="mt-space-lg flex flex-col justify-between gap-space-sm rounded-xl bg-surface-container-low p-space-md md:flex-row md:items-center">
            <div class="flex flex-wrap gap-x-space-xl gap-y-space-xs">
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">When</div><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $defense->scheduled_at->format('l, M j, Y · g:i A') }}</div></div>
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Where</div><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $defense->venue }}</div></div>
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Adviser</div><div class="font-label-md text-label-md font-semibold {{ $adviser ? 'text-on-surface' : 'text-amber-800' }}">{{ $adviser?->name ?? 'None yet' }}</div></div>
            </div>
            <button type="button" @click="edit = ! edit" class="self-start rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface ring-1 ring-outline-variant/60 transition-colors hover:bg-surface-container md:self-auto" x-text="edit ? 'Cancel' : 'Change date or venue'">Change date or venue</button>
        </section>
        <form x-show="edit" x-cloak method="POST" action="{{ route('panels.update', $defense) }}" class="mt-space-xs grid grid-cols-1 gap-space-md rounded-xl bg-surface-container-low p-space-md md:grid-cols-12">
            @csrf @method('PUT')
            <div class="md:col-span-5"><label for="scheduled_at" class="font-label-md text-[13px] font-medium text-on-surface">Date and time</label><input id="scheduled_at" type="datetime-local" name="scheduled_at" required min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('scheduled_at', $defense->scheduled_at->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
            <div class="md:col-span-5"><label for="venue" class="font-label-md text-[13px] font-medium text-on-surface">Venue</label><input id="venue" name="venue" required maxlength="120" value="{{ old('venue', $defense->venue) }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></div>
            <div class="flex items-end md:col-span-2"><button class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save</button></div>
        </form>

        {{-- The panel --}}
        <section class="mt-space-xl">
            <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Panel</h2><span class="font-label-sm text-label-sm text-outline">A chair and at least two members are required; up to {{ \App\Services\PanelService::MAX_PANEL }} people can be invited ({{ $defense->panel->count() }} so far). Each faculty member can sit on up to {{ $max }} panels a term.</span></div>

            <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                @foreach ($seats as [$role, $label, $seat, $required])
                    <li class="flex flex-col gap-space-sm py-space-md md:flex-row md:items-center md:justify-between">
                        <div class="w-40 shrink-0">
                            <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</div>
                            <div class="font-body-sm text-body-sm {{ $required && ! $seat ? 'text-amber-800' : 'text-outline' }}">{{ $required ? ($seat ? 'Required' : 'Required · empty') : ($role === 'member' && ! $seat ? 'Invite another' : 'Optional') }}</div>
                        </div>

                        @if ($seat)
                            <div class="flex flex-1 items-center justify-between gap-space-md">
                                <div class="flex items-center gap-space-sm">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-fixed font-label-sm text-label-sm font-semibold text-on-primary-fixed-variant">{{ mb_strtoupper(mb_substr(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', $seat->user->name), 0, 1)) }}</span>
                                    <div><div class="font-label-md text-label-md text-on-surface">{{ $seat->user->name }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $seat->user->email }}</div></div>
                                </div>
                                <form method="POST" action="{{ route('panels.remove', $seat) }}">@csrf @method('DELETE')<button class="font-label-md text-label-md font-medium text-error hover:underline">Remove</button></form>
                            </div>
                        @elseif ($full)
                            <p class="flex-1 font-body-sm text-body-sm text-outline">The panel is full ({{ \App\Services\PanelService::MAX_PANEL }} people).</p>
                        @else
                            <form method="POST" action="{{ route('panels.assign', $defense) }}" class="flex flex-1 flex-wrap items-center gap-space-xs">
                                @csrf
                                <input type="hidden" name="role" value="{{ $role }}">
                                <label for="seat-{{ $loop->index }}" class="sr-only">Faculty for {{ $label }}</label>
                                <select id="seat-{{ $loop->index }}" name="user_id" required class="min-w-64 flex-1 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                    <option value="">{{ $eligible ? 'Choose faculty' : 'Nobody is available' }}</option>
                                    @foreach ($candidates as $c)
                                        <option value="{{ $c['user']->id }}" @disabled($c['reason'])>{{ $c['user']->name }} — {{ $c['reason'] ?? $c['load'].' of '.$max.' panels' }}</option>
                                    @endforeach
                                </select>
                                <button class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Add</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-app-layout>
