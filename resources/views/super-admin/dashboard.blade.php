@php
    $weekAgo = now()->subWeek();
    $busiest = max(1, $days->max('count'));
    $changes = $days->sum('count');
    $steps = ['bg-outline-variant', 'bg-primary-fixed-dim', 'bg-amber-400', 'bg-primary'];
@endphp

<x-app-layout>
    <x-slot name="title">Super Admin</x-slot>

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <div class="flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">System overview</h1>
                <p class="mt-1 font-body-md text-body-md text-secondary">{{ $term?->fullLabel() ?? 'No term is open. Add one on the Terms page.' }}</p>
            </div>
            <div class="flex flex-wrap gap-space-sm">
                <a href="{{ route('super-admin.terms.index') }}" class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium text-primary hover:bg-surface-container">Manage terms</a>
                <a href="{{ route('super-admin.users.index') }}" class="rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90">Manage accounts</a>
            </div>
        </div>

        {{-- The seating chart: one seat per account, a row per role. --}}
        <section aria-labelledby="seats-title" class="mt-space-lg rounded-2xl bg-board p-space-md text-white sm:p-space-lg">
            <div class="flex flex-wrap items-end justify-between gap-space-md">
                <div>
                    <h2 id="seats-title" class="font-body-md text-body-md text-on-board-muted">Accounts by role</h2>
                    <p class="mt-1 font-heading text-[40px] font-semibold leading-none tracking-tight">{{ number_format($totalUsers) }} <span class="text-[20px] tracking-normal">{{ Str::plural('person', $totalUsers) }}</span></p>
                </div>
                <ul class="flex flex-wrap gap-x-space-md gap-y-space-xs font-body-sm text-body-sm text-on-board">
                    <li class="flex items-center gap-space-sm"><span class="h-3 w-3 rounded-[4px] bg-amber-300"></span>{{ $newUsers }} new this week</li>
                    <li><a href="{{ route('super-admin.users.index', ['state' => 'inactive']) }}" class="flex items-center gap-space-sm hover:text-white hover:underline"><span class="h-3 w-3 rounded-[4px] border border-dashed border-board-line"></span>{{ $deactivated }} deactivated</a></li>
                    @if ($unverified > 0)<li>{{ $unverified }} {{ Str::plural('email', $unverified) }} not verified yet</li>@endif
                </ul>
            </div>

            <ul class="mt-space-lg space-y-space-md">
                @foreach ($roles as $r)
                    <li class="grid gap-space-sm sm:grid-cols-[9rem_1fr] sm:gap-space-md">
                        <a href="{{ route('super-admin.users.index', ['role' => $r['role']->value]) }}" class="flex items-baseline justify-between gap-space-sm self-start rounded font-body-md text-body-md text-on-board hover:text-white hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white sm:pt-1.5">
                            <span>{{ $r['role']->label() }}</span><span class="font-semibold tabular-nums text-white">{{ $r['count'] }}</span>
                        </a>
                        {{-- A picture of the row for the eye and the mouse; the link beside it opens the same people. --}}
                        <div class="flex flex-wrap gap-1.5" aria-hidden="true">
                            @forelse ($r['people'] as $person)
                                <a href="{{ route('super-admin.users.index', ['q' => $person->email]) }}" tabindex="-1" title="{{ $person->name }}{{ $person->deactivated_at ? ' (deactivated)' : '' }}" style="animation-delay: {{ $loop->index * 14 }}ms"
                                    @class([
                                        'flex h-8 w-8 items-center justify-center rounded-t-xl rounded-b-[4px] text-[11px] font-semibold hover:-translate-y-0.5 motion-safe:[animation:row-in_.4s_backwards]',
                                        'border border-dashed border-board-line text-on-board-muted' => $person->deactivated_at,
                                        'bg-amber-300 text-board' => ! $person->deactivated_at && $person->created_at >= $weekAgo,
                                        'bg-board-seat text-on-board hover:bg-board-seat-hover' => ! $person->deactivated_at && $person->created_at < $weekAgo,
                                    ])>{{ $person->initials() }}</a>
                            @empty
                                <span class="flex h-8 items-center font-body-sm text-body-sm text-on-board-muted">No one yet</span>
                            @endforelse
                            @if ($r['count'] > $r['people']->count())<span class="flex h-8 items-center px-space-xs font-body-sm text-body-sm font-semibold text-on-board">+{{ number_format($r['count'] - $r['people']->count()) }}</span>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="mt-space-xl grid grid-cols-1 gap-x-space-xl gap-y-space-xl lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-space-xl">
                <section aria-labelledby="days-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-space-md">
                        <h2 id="days-title" class="font-heading text-[18px] font-semibold text-on-surface">Activity in the last four weeks</h2>
                        <p class="font-body-sm text-body-sm text-secondary">{{ $changes }} recorded {{ Str::plural('change', $changes) }}</p>
                    </div>
                    <ol class="mt-space-md flex h-28 items-end gap-1 border-b border-outline-variant">
                        @foreach ($days as $day)
                            @php($label = $day['date']->format('D, M j').': '.$day['count'].' '.Str::plural('change', $day['count']))
                            <li class="flex h-full flex-1 items-end" title="{{ $label }}">
                                <span class="sr-only">{{ $label }}</span>
                                <span aria-hidden="true" class="w-full rounded-t-[3px] {{ $day['count'] ? 'bg-primary' : 'bg-outline-variant' }}" style="height: {{ $day['count'] ? max(6, round($day['count'] / $busiest * 100)) : 2 }}%"></span>
                            </li>
                        @endforeach
                    </ol>
                    <div class="mt-space-xs flex justify-between font-body-sm text-body-sm text-secondary" aria-hidden="true"><span>{{ $days->first()['date']->format('M j') }}</span><span>Today</span></div>
                </section>

                <section aria-labelledby="feed-title" x-data="{ accounts: false }">
                    <div class="flex flex-wrap items-center justify-between gap-space-sm">
                        <h2 id="feed-title" class="font-heading text-[18px] font-semibold text-on-surface">Latest activity</h2>
                        <div class="flex items-center gap-space-md">
                            <div class="flex rounded-lg bg-surface-container p-1 font-label-md text-label-md" role="group" aria-label="Show">
                                <button type="button" @click="accounts = false" :aria-pressed="! accounts" :class="accounts ? 'text-secondary' : 'bg-surface-container-lowest text-on-surface shadow-sm'" class="rounded-md px-3 py-1 font-medium">Everything</button>
                                <button type="button" @click="accounts = true" :aria-pressed="accounts" :class="accounts ? 'bg-surface-container-lowest text-on-surface shadow-sm' : 'text-secondary'" class="rounded-md px-3 py-1 font-medium">Accounts only</button>
                            </div>
                            <a href="{{ route('super-admin.audit.index') }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Audit log</a>
                        </div>
                    </div>
                    @foreach ([['! accounts', $events, 'Nothing has happened yet.'], ['accounts', $accountEvents, 'No account changes yet.']] as [$when, $list, $empty])
                        <ul x-show="{{ $when }}" @if ($when === 'accounts') x-cloak @endif class="mt-space-sm divide-y divide-outline-variant/40">
                            @forelse ($list as $e)
                                <li class="flex items-baseline justify-between gap-space-md py-space-sm font-body-md text-body-md text-on-surface">
                                    <span class="min-w-0"><strong class="font-semibold">{{ $e->actor?->name ?? 'System' }}</strong> {{ \App\Support\EventLabels::for($e) }}</span>
                                    <time datetime="{{ $e->created_at->toIso8601String() }}" class="shrink-0 font-body-sm text-body-sm text-secondary">{{ $e->created_at->diffForHumans(short: true) }}</time>
                                </li>
                            @empty
                                <li class="py-space-sm font-body-md text-body-md text-secondary">{{ $empty }}</li>
                            @endforelse
                        </ul>
                    @endforeach
                </section>
            </div>

            <div class="space-y-space-xl">
                <section aria-labelledby="health-title">
                    <h2 id="health-title" class="flex items-center gap-space-sm font-heading text-[18px] font-semibold text-on-surface">
                        <span class="material-symbols-outlined text-[22px] {{ $health ? 'text-emerald-600 dark:text-emerald-400' : 'text-error' }}" aria-hidden="true">{{ $health ? 'check_circle' : 'error' }}</span>{{ $health ? 'System healthy' : 'System needs attention' }}
                    </h2>
                    <dl class="mt-space-sm space-y-space-sm">
                        @foreach ($checks as $check)
                            <div class="flex items-baseline justify-between gap-space-md font-body-md text-body-md">
                                <dt class="text-secondary">{{ $check['label'] }}</dt>
                                <dd class="text-right {{ $check['ok'] ? 'text-on-surface' : 'font-semibold text-error' }}">{{ $check['note'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <a href="{{ route('super-admin.system') }}" class="mt-space-sm inline-block font-label-md text-label-md font-semibold text-primary hover:underline">Open System Health</a>
                </section>

                <section aria-labelledby="term-title">
                    <h2 id="term-title" class="font-heading text-[18px] font-semibold text-on-surface">This term</h2>
                    <p class="mt-1 font-body-md text-body-md text-on-surface">{{ $teams }} {{ Str::plural('team', $teams) }}, {{ $projects }} {{ Str::plural('project', $projects) }}</p>
                    @if ($projects > 0)
                        <div class="mt-space-sm flex h-3 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
                            @foreach ($projectStatuses as $i => $s)@if ($s['count'])<span class="{{ $steps[$i] }}" style="flex: {{ $s['count'] }}"></span>@endif @endforeach
                        </div>
                        <dl class="mt-space-sm space-y-space-xs">
                            @foreach ($projectStatuses as $i => $s)
                                <div class="flex items-center gap-space-sm font-body-md text-body-md"><span class="h-2.5 w-2.5 rounded-full {{ $steps[$i] }}" aria-hidden="true"></span><dt class="text-secondary">{{ $s['label'] }}</dt><dd class="ml-auto tabular-nums text-on-surface">{{ $s['count'] }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                </section>

                <section aria-labelledby="newest-title">
                    <h2 id="newest-title" class="font-heading text-[18px] font-semibold text-on-surface">Newest accounts</h2>
                    <ul class="mt-space-sm space-y-space-sm">
                        @forelse ($recentUsers as $u)
                            <li class="flex items-center gap-space-sm">
                                <x-avatar :user="$u" />
                                <div class="min-w-0 flex-1"><div class="truncate font-body-md text-body-md font-medium text-on-surface">{{ $u->name }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $u->role->label() }}</div></div>
                                <span class="shrink-0 font-body-sm text-body-sm text-secondary">{{ $u->created_at->diffForHumans(short: true) }}</span>
                            </li>
                        @empty
                            <li class="font-body-md text-body-md text-secondary">No accounts yet.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
