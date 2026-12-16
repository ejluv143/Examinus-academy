{{-- Summary: the whole search at a glance. --}}
@php
    $topics = $data['topics'] ?? [];
    $top = $topics[0] ?? null;
    $max = max(1, $top['papers'] ?? 1);
    $papersAll = collect($data['papers'] ?? []);
    $recent = $papersAll->where('year', '>=', now()->year - 2)->count();
    $tiles = [
        ['n' => number_format($search->total), 'l' => 'papers match', 'i' => 'library_books'],
        ['n' => $found, 'l' => 'closest ones read', 'i' => 'menu_book'],
        ['n' => count($topics), 'l' => count($topics) === 1 ? 'topic' : 'topics', 'i' => 'account_tree'],
        ['n' => $recent, 'l' => 'from the last 3 years', 'i' => 'schedule'],
    ];
@endphp
<div class="grid grid-cols-2 gap-space-sm md:grid-cols-4">
    @foreach ($tiles as $t)
        <div class="cs-rise rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" style="--i: {{ $loop->index }}">
            <span class="material-symbols-outlined text-[22px]" style="color: var(--color-primary)">{{ $t['i'] }}</span>
            <div class="mt-1 font-heading text-[30px] font-semibold leading-none text-on-surface">{{ $t['n'] }}</div>
            <div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $t['l'] }}</div>
        </div>
    @endforeach
</div>

<section class="cs-rise mt-space-md overflow-hidden rounded-3xl bg-surface-container-lowest ring-1 ring-outline-variant/40" style="--i: 3">
    <div class="grid md:grid-cols-5">
        <div class="relative p-space-lg text-on-primary md:col-span-2" style="background: linear-gradient(160deg, var(--color-primary), var(--color-primary-container))">
            <div class="font-label-sm text-label-sm uppercase tracking-[0.2em] text-on-primary/70">The big picture</div>
            @if ($top)
                <div class="mt-space-sm font-heading text-[72px] font-semibold leading-none">{{ $top['papers'] }}</div>
                <h2 class="mt-space-xs font-heading text-[22px] font-medium leading-snug">Of the {{ $found }} papers found, {{ $top['papers'] }} {{ $top['papers'] === 1 ? 'is' : 'are' }} mainly about {{ $top['name'] }}.</h2>
            @else
                <p class="mt-space-sm font-body-md text-body-md">No papers came back. Try fewer or more common words.</p>
            @endif
        </div>
        <div class="p-space-lg md:col-span-3">
            @if ($top)
                <div class="space-y-3.5">
                    @foreach (array_slice($topics, 0, 5) as $t)
                        <div>
                            <div class="flex items-baseline justify-between gap-3 font-body-sm text-body-sm"><span class="truncate text-on-surface" title="{{ $t['name'] }}">{{ $t['name'] }}</span><span class="shrink-0 font-semibold text-on-surface">{{ $t['papers'] }}</span></div>
                            <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full" style="width: {{ round($t['papers'] / $max * 100) }}%; background: linear-gradient(90deg, var(--color-primary), var(--color-primary-container)); opacity: {{ 1 - $loop->index * .14 }}"></div></div>
                        </div>
                    @endforeach
                </div>
                <a href="{{ $link('topics') }}" class="mt-space-md inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary">See all topics<span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
            @endif
        </div>
    </div>
</section>

@if (! empty($data['questions']))
    <section class="mt-space-lg">
        <h2 class="font-heading text-[24px] font-semibold tracking-tight text-on-surface">Three questions to help you narrow your topic</h2>
        <p class="font-body-sm text-body-sm text-secondary">Each one is drawn from your results. Your answers can help you say what your own research is about.</p>
        <div class="mt-space-md grid grid-cols-1 gap-space-md md:grid-cols-3">
            @foreach ($data['questions'] as $q)
                @php $at = $q['from'] ? $papersAll->search(fn ($p) => $p['title'] === $q['from']) : false; @endphp
                <article class="cs-rise group relative flex flex-col overflow-hidden rounded-3xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40 transition hover:-translate-y-1 hover:shadow-lg" style="--i: {{ $loop->index + 4 }}">
                    <span class="pointer-events-none absolute -right-4 -top-6 font-heading text-[140px] font-bold leading-none opacity-[.07]" style="color: var(--color-primary)">{{ $loop->iteration }}</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full font-heading text-[16px] font-semibold text-on-primary" style="background: linear-gradient(135deg, var(--color-primary), var(--color-primary-container))">{{ $loop->iteration }}</span>
                    <p class="relative mt-space-sm font-body-md text-body-md leading-relaxed text-on-surface">{{ $q['text'] }}</p>
                    <div class="mt-auto pt-space-md">
                        @if ($q['from'])<p class="font-body-sm text-body-sm text-secondary">From: {{ $q['from'] }}</p>@endif
                        @if ($at !== false)<a href="{{ route('student.compass.searches.show', ['search' => $search, 'tab' => 'papers', 'open' => $at]) }}#paper-{{ $at }}" class="mt-1 inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary"><span class="underline underline-offset-4">Read the paper behind it</span><span class="material-symbols-outlined text-[16px] no-underline transition group-hover:translate-x-1">arrow_forward</span></a>@endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif

@if (! empty($data['read_first']))
    <div class="mt-space-xl flex items-baseline justify-between"><h2 class="font-heading text-[24px] font-semibold tracking-tight text-on-surface">Start with these three</h2><a href="{{ $link('papers') }}" class="font-label-md text-label-md font-semibold text-primary">See all {{ $found }} papers →</a></div>
    <p class="font-body-sm text-body-sm text-secondary">Each one is here for a different reason. Open one to start reading.</p>
    <div class="mt-space-md grid grid-cols-1 gap-space-md md:grid-cols-3">
        @foreach ($data['read_first'] as $p)
            @php $tone = ['var(--color-primary)', 'var(--color-primary-container)', 'var(--color-primary-fixed-dim)'][$loop->index]; @endphp
            <a href="{{ $p['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="cs-rise group block overflow-hidden rounded-3xl bg-surface-container-lowest ring-1 ring-outline-variant/40 transition hover:-translate-y-1 hover:shadow-lg" style="--i: {{ $loop->index + 7 }}">
                <div class="h-1.5" style="background: {{ $tone }}"></div>
                <div class="p-space-md">
                    <span class="inline-flex items-center gap-2 rounded-full bg-surface-container px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-secondary"><span class="h-2 w-2 rounded-full" style="background: {{ $tone }}"></span>{{ $p['label'] }}</span>
                    <h3 class="mt-space-sm font-heading text-[18px] font-medium leading-snug text-on-surface group-hover:underline">{{ $p['title'] }}</h3>
                    <p class="mt-space-xs font-body-sm text-body-sm text-secondary">{{ $p['note'] }}</p>
                </div>
            </a>
        @endforeach
    </div>
@endif

<section class="mt-space-xl flex flex-wrap items-center justify-between gap-space-sm rounded-3xl p-space-lg" style="background: color-mix(in srgb, var(--color-primary) 8%, transparent)">
    <div class="max-w-xl"><div class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-primary">Your next step</div><p class="mt-1 font-heading text-[19px] font-medium text-on-surface">Your topic is mapped. Check a reference list to verify every source before you start writing.</p></div>
    <div class="flex items-center gap-space-sm">
        <a href="{{ route('student.assistant.show', 'compass') }}?mode=claim" class="font-label-md text-label-md font-semibold text-on-surface underline underline-offset-4">Test a claim instead</a>
        <a href="{{ route('student.assistant.show', 'citations') }}" class="rounded-full bg-primary px-5 py-2.5 font-label-md text-label-md font-semibold text-on-primary shadow-md transition hover:opacity-90">Check my sources</a>
    </div>
</section>
