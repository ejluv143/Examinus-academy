<x-app-layout>
    <x-slot name="title">Super Admin</x-slot>

    <div class="mx-auto w-full max-w-7xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin · {{ $term?->label ?? 'No term open' }}</div>
        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">System <span class="text-primary">overview</span></h1>
                <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Everyone on the system, what changed lately, and shortcuts to manage accounts. </p>
            </div>
            <a href="{{ route('super-admin.users.index') }}" class="self-start rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface">Manage accounts</a>
        </div>

        <dl class="mt-space-xl grid grid-cols-2 gap-space-md md:grid-cols-4">
            @foreach ([['Accounts', $totalUsers, 'groups'], ['New this week', $newUsers, 'person_add'], ['Teams this term', $teams, 'diversity_3'], ['Projects this term', $projects, 'folder']] as [$label, $value, $icon])
                <div class="rounded-xl bg-surface-container-low p-space-md">
                    <dt class="flex items-center gap-space-xs font-label-md text-label-md text-secondary"><span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $label }}</dt>
                    <dd class="mt-1 font-heading text-[28px] font-semibold text-on-surface">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-space-lg flex flex-wrap gap-space-sm">
            <a href="{{ route('super-admin.system') }}" class="flex items-center gap-space-xs rounded-full px-3 py-1 font-label-md text-label-md font-semibold {{ $health ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}"><span class="material-symbols-outlined text-[16px]">monitor_heart</span>{{ $health ? 'System healthy' : 'System needs attention' }}</a>
            <a href="{{ route('super-admin.terms.index') }}" class="rounded-full bg-surface-container px-3 py-1 font-label-md text-label-md font-semibold text-secondary">{{ $term?->label ?? 'No term open' }}</a>
        </div>

        @if ($deactivated > 0 || $unverified > 0)
            <div class="mt-space-lg flex flex-wrap gap-space-sm">
                @if ($deactivated > 0)<a href="{{ route('super-admin.users.index', ['state' => 'inactive']) }}" class="rounded-full bg-amber-100 px-3 py-1 font-label-md text-label-md font-semibold text-amber-900">{{ $deactivated }} deactivated {{ \Illuminate\Support\Str::plural('account', $deactivated) }}</a>@endif
                @if ($unverified > 0)<span class="rounded-full bg-surface-container px-3 py-1 font-label-md text-label-md font-semibold text-secondary">{{ $unverified }} {{ \Illuminate\Support\Str::plural('email', $unverified) }} not verified yet</span>@endif
            </div>
        @endif

        <div class="mt-space-xl grid grid-cols-1 gap-space-xl lg:grid-cols-3">
            <section>
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Accounts by role</h2>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @foreach ($roles as $r)
                        <li class="flex items-center justify-between py-space-sm">
                            <a href="{{ route('super-admin.users.index', ['role' => $r['role']->value]) }}" class="font-body-md text-body-md text-on-surface hover:underline">{{ $r['role']->label() }}</a>
                            <span class="font-data-tabular text-data-tabular text-secondary">{{ $r['count'] }}</span>
                        </li>
                    @endforeach
                </ul>

                <h2 class="mt-space-xl font-heading text-[18px] font-semibold text-on-surface">Newest accounts</h2>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @forelse ($recentUsers as $u)
                        <li class="py-space-sm"><div class="font-body-md text-body-md font-medium text-on-surface">{{ $u->name }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $u->role->label() }} · {{ $u->created_at->diffForHumans() }}</div></li>
                    @empty
                        <li class="py-space-sm font-body-md text-body-md text-secondary">No accounts yet.</li>
                    @endforelse
                </ul>
            </section>

            <section>
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Account changes</h2>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @forelse ($accountEvents as $e)
                        <li class="py-space-sm font-body-md text-body-md text-on-surface"><strong>{{ $e->actor?->name ?? 'System' }}</strong> {{ \App\Support\EventLabels::for($e) }}<div class="font-body-sm text-body-sm text-secondary">{{ $e->created_at->diffForHumans() }}</div></li>
                    @empty
                        <li class="py-space-sm font-body-md text-body-md text-secondary">No account changes yet.</li>
                    @endforelse
                </ul>
            </section>

            <section>
                <div class="flex items-center justify-between"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Latest activity</h2><a href="{{ route('super-admin.audit.index') }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Audit log</a></div>
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @forelse ($events as $e)
                        <li class="py-space-sm font-body-md text-body-md text-on-surface"><strong>{{ $e->actor?->name ?? 'System' }}</strong> {{ \App\Support\EventLabels::for($e) }}<div class="font-body-sm text-body-sm text-secondary">{{ $e->created_at->diffForHumans() }}</div></li>
                    @empty
                        <li class="py-space-sm font-body-md text-body-md text-secondary">Nothing has happened yet.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
