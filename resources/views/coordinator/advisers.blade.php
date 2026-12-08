<x-app-layout>
    <x-slot name="title">Assign Advisers</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        {{-- Banner: what this page does and how many teams still need an adviser --}}
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                        <span>Capstone Coordinator</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
                    </div>
                    <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Assign advisers</h1>
                    <p class="mt-space-xs font-body-md text-body-md text-on-primary/90">Pick the faculty adviser of each team. You can change it at any stage, even after the proposal is submitted. The new adviser joins the team chat right away.</p>
                    @if ($term)
                        <span class="mt-space-sm inline-flex items-center gap-1.5 rounded-full bg-white px-space-sm py-1 font-label-md text-label-md font-semibold {{ $unassigned > 0 ? 'text-amber-800' : 'text-emerald-700' }}"><span class="material-symbols-outlined text-[18px]">{{ $unassigned > 0 ? 'person_alert' : 'verified_user' }}</span>{{ $unassigned > 0 ? $unassigned.' without an adviser' : 'Every team has an adviser' }}</span>
                    @endif
                </div>
                @if ($term)
                    <div class="grid shrink-0 grid-cols-3 gap-space-sm text-center">
                        @foreach ([[$rows->count(), 'Teams'], [$rows->count() - $unassigned, 'With adviser'], [$unassigned, 'Need one']] as [$n, $l])
                            <div class="min-w-24 rounded-2xl bg-white/12 px-space-md py-space-sm ring-1 ring-white/20 backdrop-blur">
                                <div class="font-heading text-[28px] font-semibold leading-none">{{ $n }}</div>
                                <div class="mt-1 font-label-sm text-label-sm text-on-primary/80">{{ $l }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </header>

        @if (session('status'))
            <div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif

        @if (! $term)
            <div class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No teams yet this term. Teams appear here as students create them.</p>
        @elseif ($faculty->isEmpty())
            <div class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No faculty accounts exist yet, so there is nobody to assign.</div>
        @endif

        <div class="mt-space-lg grid grid-cols-1 gap-space-lg lg:grid-cols-12">
            {{-- One card per team; the ones without an adviser come first --}}
            <ul class="grid grid-cols-1 gap-space-md md:grid-cols-2 lg:col-span-9">
                @foreach ($rows as $r)
                    @php $team = $r['team']; $project = $r['project']; $adviser = $r['adviser']; @endphp
                    <li @class(['flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1', 'ring-outline-variant/40' => $adviser, 'ring-2 ring-amber-400/70' => ! $adviser])>
                        <div class="flex items-start justify-between gap-space-sm">
                            <div class="min-w-0">
                                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $project?->code ?? 'No code yet' }}</div>
                                <div class="mt-0.5 truncate font-title-md text-[16px] font-semibold text-on-surface">{{ $team->alias }}</div>
                                <div class="truncate font-body-sm text-body-sm text-secondary">{{ $project?->title ?: 'No title yet' }}</div>
                            </div>
                            <span class="shrink-0 rounded-full bg-surface-container px-space-sm py-0.5 font-label-sm text-label-sm font-semibold text-on-surface-variant">{{ $project?->status->label() ?? 'Draft' }}</span>
                        </div>

                        <div class="flex items-center gap-space-sm">
                            <div class="flex -space-x-2">
                                @foreach ($team->activeMembers->take(4) as $m)
                                    <x-avatar :user="$m->user" size="h-7 w-7" class="ring-2 ring-surface-container-lowest" />
                                @endforeach
                            </div>
                            <span class="font-body-sm text-body-sm text-secondary">{{ $team->activeMembers->count() }} {{ \Illuminate\Support\Str::plural('member', $team->activeMembers->count()) }}</span>
                            <span class="ml-auto flex items-center gap-1 font-label-md text-label-md font-semibold {{ $adviser ? 'text-emerald-700' : 'text-amber-800' }}">
                                <span class="material-symbols-outlined text-[18px]">{{ $adviser ? 'verified_user' : 'person_alert' }}</span>{{ $adviser ? 'Has an adviser' : 'Needs an adviser' }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('advisers.update', $team) }}" class="mt-auto flex items-center gap-space-xs rounded-xl bg-surface-container-low p-space-xs">
                            @csrf
                            <label for="adviser-{{ $team->id }}" class="sr-only">Adviser for {{ $team->alias }}</label>
                            <span class="material-symbols-outlined pl-1 text-[20px] text-outline">supervisor_account</span>
                            <select id="adviser-{{ $team->id }}" name="adviser_id" class="min-w-0 flex-1 rounded-lg border-0 bg-transparent px-space-xs py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="">No adviser</option>
                                @foreach ($faculty as $f)
                                    <option value="{{ $f->id }}" @selected($adviser?->id === $f->id)>{{ $f->name }} ({{ $load[$f->id] ?? 0 }} {{ ($load[$f->id] ?? 0) === 1 ? 'team' : 'teams' }})</option>
                                @endforeach
                            </select>
                            <button class="shrink-0 rounded-full bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary transition-opacity hover:opacity-90">{{ $adviser ? 'Change' : 'Assign' }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>

            {{-- Workload: how many teams each adviser has --}}
            @if ($faculty->isNotEmpty())
                <aside class="lg:col-span-3" aria-label="Adviser workload">
                    <h2 class="font-label-md text-label-md font-semibold uppercase tracking-[0.14em] text-outline">Workload</h2>
                    @php $most = max(1, (int) $load->max()); @endphp
                    <ul class="mt-space-sm space-y-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                        @foreach ($faculty as $f)
                            @php $n = $load[$f->id] ?? 0; @endphp
                            <li>
                                <div class="flex items-baseline justify-between gap-space-sm"><span class="truncate font-label-md text-label-md text-on-surface">{{ $f->name }}</span><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $n }}</span></div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary" style="width: {{ $n / $most * 100 }}%"></div></div>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            @endif
        </div>
    </div>
</x-app-layout>
