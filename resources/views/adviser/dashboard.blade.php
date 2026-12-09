@php
    $total = $teams->count();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $name = trim(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', auth()->user()->name));
    $numbers = [
        [$total, 'Teams you advise', $term?->label ?? config('academy.term_label'), 'groups'],
        [$waiting, 'Proposals to decide', $waiting ? 'Waiting for you' : 'None waiting', 'rule'],
        [$unacknowledged, 'Journal entries', $unacknowledged ? 'To acknowledge' : 'All acknowledged', 'edit_note'],
        [$openComments, 'Open review comments', $openComments ? 'Across your teams' : 'Nothing open', 'forum'],
    ];
    $tone = ['bg-tertiary' => 'bg-violet-100 text-violet-800', 'bg-blue-500' => 'bg-blue-100 text-blue-800', 'bg-error' => 'bg-rose-100 text-rose-800', 'bg-outline' => 'bg-surface-container-high text-on-surface-variant'];
    $dots = ['draft' => 'bg-outline', 'proposed' => 'bg-blue-500', 'revision_requested' => 'bg-rose-500', 'approved_by_adviser' => 'bg-emerald-500'];
@endphp

<x-app-layout>
    <x-slot name="title">Overview</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        {{-- Banner: the greeting, what is waiting, and the four numbers --}}
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/4 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-col justify-between gap-space-md lg:flex-row lg:items-start">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                        <span>Adviser Dashboard</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
                    </div>
                    <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">{{ $greeting }}, {{ $name }}.</h1>
                    <p class="mt-space-xs font-body-md text-body-md text-on-primary/90">
                        @if (! $term) No term is open yet.
                        @elseif ($total === 0) You are not the adviser of any team yet. The coordinator assigns advisers.
                        @elseif ($needs->isEmpty()) Nothing needs you right now. <span class="font-semibold">{{ $total }} {{ str('team')->plural($total) }}</span> on track.
                        @else <span class="font-semibold">{{ $needs->count() }} {{ str('item')->plural($needs->count()) }}</span> {{ $needs->count() === 1 ? 'needs' : 'need' }} you, across <span class="font-semibold">{{ $total }} {{ str('team')->plural($total) }}</span>.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs">
                    <a href="{{ route('projects.index') }}" class="flex items-center gap-1.5 rounded-full bg-white/15 px-space-md py-2 font-label-md text-label-md font-semibold ring-1 ring-white/30 backdrop-blur transition-colors hover:bg-white/25"><span class="material-symbols-outlined text-[18px]">folder</span>My teams</a>
                    <a href="{{ route('consultations.index') }}" class="flex items-center gap-1.5 rounded-full bg-white px-space-md py-2 font-label-md text-label-md font-semibold text-primary transition-opacity hover:opacity-90"><span class="material-symbols-outlined text-[18px]">event_available</span>Log consultation</a>
                </div>
            </div>
            <section class="relative mt-space-lg grid grid-cols-2 gap-space-sm lg:grid-cols-4" aria-label="Key numbers">
                @foreach ($numbers as [$n, $label, $hint, $icon])
                    <div class="rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                        <div class="flex items-center justify-between"><span class="font-heading text-[36px] font-semibold leading-none tracking-tight">{{ $n }}</span><span class="material-symbols-outlined text-[26px] text-on-primary/70">{{ $icon }}</span></div>
                        <div class="mt-space-sm font-label-md text-label-md font-semibold">{{ $label }}</div>
                        <div class="font-body-sm text-body-sm text-on-primary/75">{{ $hint }}</div>
                    </div>
                @endforeach
            </section>
        </header>

        {{-- Needs you --}}
        <section class="mt-space-xl" aria-label="Needs your attention">
            <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Needs you</h2><span class="font-data-tabular text-data-tabular text-secondary">{{ $onTrack }} of {{ $total }} on track for consultations</span></div>
            @if ($needs->isEmpty())
                <p class="mt-space-sm flex items-center gap-2 rounded-2xl bg-surface-container-lowest p-space-md font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40"><span class="material-symbols-outlined text-[22px] text-emerald-600">check_circle</span>{{ $total ? 'All caught up.' : 'Your teams appear here once the coordinator assigns you.' }}</p>
            @else
                <ul class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2">
                    @foreach ($needs->take(10) as $n)
                        <li>
                            <a href="{{ $n['href'] }}" class="group flex h-full items-start gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-primary/50">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone[$n['dot']] ?? 'bg-surface-container-high text-on-surface-variant' }}"><span class="material-symbols-outlined text-[22px]">{{ $n['icon'] }}</span></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-title-md text-[15px] font-semibold leading-snug text-on-surface group-hover:text-primary">Team {{ $n['team']->alias }}</span>
                                    <span class="block truncate font-body-sm text-body-sm text-secondary">{{ $n['team']->project?->title ?: 'Untitled proposal' }}</span>
                                    <span class="mt-1 block font-label-md text-label-md text-on-surface-variant">{{ $n['reason'] }}</span>
                                </span>
                                <span class="shrink-0 self-center rounded-full bg-primary-fixed/60 px-space-sm py-1 font-label-md text-label-md font-semibold text-primary transition-colors group-hover:bg-primary group-hover:text-on-primary">{{ $n['action'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Your teams --}}
        @if ($teams->isNotEmpty())
            <section class="mt-space-xl" aria-label="Your teams">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Your teams</h2>
                <ul class="mt-space-sm grid grid-cols-1 gap-space-md md:grid-cols-2">
                    @foreach ($teams as $t)
                        @php $p = $t->project; $h = $held[$t->id] ?? 0; $per = \App\Models\Consultation::PER_MONTH; @endphp
                        <li>
                            <a href="{{ route('projects.show', $t) }}" class="group block h-full rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-primary/50">
                                <div class="flex items-start justify-between gap-space-sm">
                                    <div class="min-w-0">
                                        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $p?->code ?? 'Team '.$t->alias }}</div>
                                        <div class="mt-0.5 truncate font-title-md text-[16px] font-semibold text-on-surface group-hover:text-primary">{{ $p?->title ?: 'Untitled proposal' }}</div>
                                        <div class="font-body-sm text-body-sm text-secondary">Team {{ $t->alias }}@if ($p?->client) · {{ $p->client }}@endif</div>
                                    </div>
                                    @if ($p)<span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold ring-1 ring-outline-variant/60"><span class="h-2 w-2 rounded-full {{ $dots[$p->status->value] }}"></span>{{ $p->status->label() }}</span>@endif
                                </div>
                                <div class="mt-space-md flex items-center justify-between gap-space-sm">
                                    <div class="flex -space-x-2">
                                        @foreach ($t->activeMembers->take(5) as $m)
                                            <span title="{{ $m->user->name }}" class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-fixed font-label-sm text-label-sm font-bold text-primary ring-2 ring-surface-container-lowest">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span>
                                        @endforeach
                                    </div>
                                    <div class="w-40">
                                        <div class="flex justify-between font-body-sm text-body-sm text-secondary"><span>Consultations</span><span>{{ $h }} of {{ $per }}</span></div>
                                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-surface-container-high"><div class="h-full rounded-full {{ $h >= $per ? 'bg-emerald-500' : 'bg-primary' }}" style="width: {{ min(100, (int) round($h / max(1, $per) * 100)) }}%"></div></div>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Latest uploads --}}
        <section class="mt-space-xl" aria-label="Recent uploads">
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Latest uploads</h2>
            @if ($uploads->isEmpty())
                <p class="mt-space-sm font-body-md text-body-md text-secondary">No files uploaded by your teams yet.</p>
            @else
                <ul class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($uploads as $u)
                        <li>
                            <a href="{{ route('reviews.show', $u) }}" class="group flex h-full items-start gap-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:ring-primary/50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-container text-outline"><span class="material-symbols-outlined text-[22px]">description</span></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-label-md text-label-md font-semibold text-on-surface group-hover:text-primary">{{ $u->original_name }}</span>
                                    <span class="block font-body-sm text-body-sm text-secondary">Team {{ $u->document->project->team->alias }} · v{{ $u->number }} · {{ $u->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
