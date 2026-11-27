@php
    use App\Support\EventLabels;

    $total = $teams->count();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $name = trim(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', auth()->user()->name));
    $numbers = [
        [$total, 'Teams you advise', $term?->label ?? config('academy.term_label')],
        [$waiting, 'Proposals to decide', $waiting ? 'Waiting for you' : 'None waiting'],
        [$unacknowledged, 'Journal entries', $unacknowledged ? 'To acknowledge' : 'All acknowledged'],
        [$openComments, 'Open review comments', $openComments ? 'Across your teams' : 'Nothing open'],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Overview</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Adviser Dashboard</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-md flex flex-col justify-between gap-space-lg lg:flex-row lg:items-end">
            <div class="max-w-2xl">
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">{{ $greeting }}, <span class="text-primary">{{ $name }}</span>.</h1>
                <p class="mt-space-sm font-body-md text-body-md text-secondary">
                    @if (! $term) No term is open yet.
                    @elseif ($total === 0) You are not the adviser of any team yet. The coordinator assigns advisers.
                    @elseif ($needs->isEmpty()) Nothing needs you right now. <span class="font-semibold text-on-surface">{{ $total }} {{ str('team')->plural($total) }}</span> on track.
                    @else <span class="font-semibold text-on-surface">{{ $needs->count() }} {{ str('item')->plural($needs->count()) }}</span> {{ $needs->count() === 1 ? 'needs' : 'need' }} you, across <span class="font-semibold text-on-surface">{{ $total }} {{ str('team')->plural($total) }}</span>.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-space-xs">
                <a href="{{ route('projects.index') }}" class="flex items-center gap-1.5 rounded-full px-space-sm py-2 font-label-md text-label-md text-secondary ring-1 ring-outline-variant/60 transition-colors hover:bg-surface-container-low hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">groups</span>My teams</a>
                <a href="{{ route('consultations.index') }}" class="flex items-center gap-1.5 rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">event_available</span>Log consultation</a>
            </div>
        </div>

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
            <section class="lg:col-span-7" aria-label="Needs your attention">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Needs you</h2><span class="font-data-tabular text-data-tabular text-secondary">{{ $onTrack }} of {{ $total }} on track for consultations</span></div>
                @if ($needs->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">{{ $total ? 'All caught up.' : 'Your teams appear here once the coordinator assigns you.' }}</p>
                @else
                    <ul class="mt-space-sm divide-y divide-outline-variant/40">
                        @foreach ($needs->take(10) as $n)
                            <li class="group flex items-start gap-space-md py-space-md">
                                <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $n['dot'] }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('projects.show', $n['team']) }}" class="font-title-md text-[15px] font-semibold leading-snug text-on-surface hover:text-primary">Team {{ $n['team']->alias }}</a>
                                    <div class="font-body-sm text-body-sm text-secondary">{{ $n['team']->project?->title ?: 'Untitled proposal' }}</div>
                                    <div class="mt-1 flex items-center gap-1 font-label-md text-label-md text-on-surface-variant"><span class="material-symbols-outlined text-[16px]">{{ $n['icon'] }}</span>{{ $n['reason'] }}</div>
                                </div>
                                <a href="{{ $n['href'] }}" class="shrink-0 rounded-full px-space-sm py-1 font-label-md text-label-md font-medium text-primary opacity-70 ring-1 ring-transparent transition-all hover:bg-primary-fixed/50 group-hover:opacity-100 group-hover:ring-primary/20">{{ $n['action'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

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

            <section class="lg:col-span-12" aria-label="Recent uploads">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Latest uploads</h2><a href="{{ route('reviews.index') }}" class="font-label-md text-label-md text-primary hover:underline">Review queue</a></div>
                @if ($uploads->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">No files uploaded by your teams yet.</p>
                @else
                    <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                        @foreach ($uploads as $u)
                            <li class="flex items-center gap-space-md py-space-sm">
                                <span class="material-symbols-outlined text-[22px] text-outline">description</span>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $u->original_name }}</div>
                                    <div class="font-body-sm text-body-sm text-secondary">{{ $u->document->deliverable->value }} · v{{ $u->number }} · Team {{ $u->document->project->team->alias }} · {{ $u->uploader->name }} · {{ $u->created_at->diffForHumans() }}</div>
                                </div>
                                <a href="{{ route('reviews.show', $u) }}" class="shrink-0 font-label-md text-label-md font-semibold text-primary hover:underline">Review</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
