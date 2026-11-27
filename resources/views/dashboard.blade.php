@php
    use App\Enums\ProjectStatus;
    use App\Support\EventLabels;

    $total = $teams->count();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $first = explode(' ', trim(auth()->user()->name))[0];
    $bars = ['draft' => 'bg-outline-variant', 'proposed' => 'bg-blue-300', 'revision_requested' => 'bg-rose-400', 'approved_by_adviser' => 'bg-primary'];
    $numbers = [
        [$total, 'Teams', $term?->label ?? config('academy.term_label')],
        [$submitted, 'Proposals submitted', $total ? round($submitted / $total * 100).'% of teams' : 'No teams yet'],
        [$canAssign ? $withoutAdviser : $total - $withoutAdviser, $canAssign ? 'Without an adviser' : 'With you as adviser', $canAssign ? ($withoutAdviser ? 'Assign them below' : 'All assigned') : 'Teams you advise'],
        [$filesThisWeek, 'Files this week', 'Uploaded in the last 7 days'],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Overview</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">

        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Capstone Coordinator Dashboard</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-md flex flex-col justify-between gap-space-lg lg:flex-row lg:items-end">
            <div class="max-w-2xl">
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">{{ $greeting }}, <span class="text-primary">{{ $first }}</span>.</h1>
                <p class="mt-space-sm font-body-md text-body-md text-secondary">
                    @if (! $term)
                        No term is open yet.
                    @elseif ($needs->isEmpty())
                        Nothing needs you right now. <span class="font-semibold text-on-surface">{{ $total }} {{ str('team')->plural($total) }}</span> in the registry.
                    @else
                        <span class="font-semibold text-on-surface">{{ $needs->count() }} {{ str('item')->plural($needs->count()) }}</span> {{ $needs->count() === 1 ? 'needs' : 'need' }} you, across <span class="font-semibold text-on-surface">{{ $total }} {{ str('team')->plural($total) }}</span>.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-space-xs">
                <a href="{{ route('projects.index') }}" class="flex items-center gap-1.5 rounded-full px-space-sm py-2 font-label-md text-label-md text-secondary ring-1 ring-outline-variant/60 transition-colors hover:bg-surface-container-low hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">folder</span>Projects</a>
                @if ($canAssign)
                    <a href="{{ route('advisers.index') }}" class="flex items-center gap-1.5 rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">supervisor_account</span>Assign advisers</a>
                @endif
            </div>
        </div>

        {{-- Pipeline --}}
        @if ($total > 0)
            <section class="mt-space-xl" aria-label="Teams by status">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-label-md text-label-md font-semibold uppercase tracking-[0.14em] text-outline">Pipeline</h2>
                    <span class="font-data-tabular text-data-tabular text-secondary"><span class="font-semibold text-on-surface">{{ $total }}</span> {{ str('team')->plural($total) }}</span>
                </div>
                <div class="mt-space-sm flex h-3 gap-1">
                    @foreach (ProjectStatus::cases() as $s)
                        @if (($statusCounts[$s->value] ?? 0) > 0)
                            <div class="{{ $bars[$s->value] }} rounded-full" style="flex: {{ $statusCounts[$s->value] }} 1 0" title="{{ $s->label() }}: {{ $statusCounts[$s->value] }}"></div>
                        @endif
                    @endforeach
                </div>
                <div class="mt-space-sm flex flex-wrap gap-x-space-lg gap-y-space-xs">
                    @foreach (ProjectStatus::cases() as $s)
                        <div class="flex items-baseline gap-1.5"><span class="h-2 w-2 rounded-full {{ $bars[$s->value] }}"></span><span class="font-label-md text-label-md text-secondary">{{ $s->label() }}</span><span class="font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $statusCounts[$s->value] ?? 0 }}</span></div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Numbers --}}
        <section class="mt-space-xl grid grid-cols-2 border-y border-outline-variant/40 lg:grid-cols-4" aria-label="Key numbers">
            @foreach ($numbers as $i => [$n, $label, $hint])
                <div @class(['py-space-lg', 'lg:pl-space-lg lg:border-l border-outline-variant/40' => $i > 0, 'pl-space-lg border-l border-outline-variant/40 lg:pl-space-lg' => $i % 2 === 1])>
                    <div class="font-heading text-[40px] font-light leading-none tracking-tight text-on-surface">{{ $n }}</div>
                    <div class="mt-space-sm font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</div>
                    <div class="font-body-sm text-body-sm text-outline">{{ $hint }}</div>
                </div>
            @endforeach
        </section>

        <div class="mt-space-xl grid grid-cols-1 gap-x-space-xl gap-y-space-xl lg:grid-cols-12">

            {{-- Needs you --}}
            <section class="lg:col-span-7" aria-label="Needs your attention">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Needs you</h2>
                    <a href="{{ route('projects.index') }}" class="font-label-md text-label-md text-primary hover:underline">All projects</a>
                </div>
                @if ($needs->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">{{ $total ? 'All caught up.' : 'Teams appear here as students create them.' }}</p>
                @else
                    <ul class="mt-space-sm divide-y divide-outline-variant/40">
                        @foreach ($needs->take(8) as $n)
                            @php $project = $n['team']->project; @endphp
                            <li class="group flex items-start gap-space-md py-space-md">
                                <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $n['dot'] }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('projects.show', $n['team']) }}" class="font-title-md text-[15px] font-semibold leading-snug text-on-surface hover:text-primary">{{ $project?->title ?: 'Untitled proposal' }}</a>
                                    <div class="mt-0.5 font-body-sm text-body-sm text-secondary">Team {{ $n['team']->alias }}@if ($project?->code) · <span class="font-data-tabular">{{ $project->code }}</span>@endif</div>
                                    <div class="mt-1 flex items-center gap-1 font-label-md text-label-md text-on-surface-variant"><span class="material-symbols-outlined text-[16px]">{{ $n['icon'] }}</span>{{ $n['reason'] }}</div>
                                </div>
                                <a href="{{ $n['href'] }}" class="shrink-0 rounded-full px-space-sm py-1 font-label-md text-label-md font-medium text-primary opacity-70 ring-1 ring-transparent transition-all hover:bg-primary-fixed/50 group-hover:opacity-100 group-hover:ring-primary/20">{{ $n['action'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($needs->count() > 8)<p class="mt-space-xs font-body-sm text-body-sm text-outline">And {{ $needs->count() - 8 }} more.</p>@endif
                @endif
            </section>

            {{-- Activity --}}
            <section class="lg:col-span-5" aria-label="Recent activity">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Activity</h2>
                @if ($events->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">Nothing has happened yet.</p>
                @else
                    <ul class="mt-space-sm space-y-space-md">
                        @foreach ($events as $e)
                            <li class="flex gap-space-sm">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-surface-container font-label-sm text-label-sm font-semibold text-on-surface-variant">{{ mb_strtoupper(mb_substr($e->actor?->name ?? '?', 0, 1)) }}</span>
                                <p class="font-body-sm text-body-sm leading-relaxed text-secondary"><span class="font-semibold text-on-surface">{{ $e->actor?->name ?? 'System' }}</span> {{ EventLabels::for($e) }} <span class="text-outline">· {{ $e->created_at->diffForHumans() }}</span></p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Latest uploads --}}
            <section class="lg:col-span-12" aria-label="Recent uploads">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Latest uploads</h2>
                @if ($uploads->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">No files uploaded yet.</p>
                @else
                    <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                        @foreach ($uploads as $u)
                            <li class="flex items-center gap-space-md py-space-sm">
                                <span class="material-symbols-outlined text-[22px] text-outline">description</span>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $u->original_name }}</div>
                                    <div class="font-body-sm text-body-sm text-secondary">{{ $u->document->deliverable->value }} · v{{ $u->number }} · Team {{ $u->document->project->team->alias }} · {{ $u->uploader->name }} · {{ $u->created_at->diffForHumans() }} · {{ $u->humanSize() }}</div>
                                </div>
                                <a href="{{ route('projects.download', $u) }}" class="shrink-0 font-label-md text-label-md font-semibold text-primary hover:underline">Download</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
