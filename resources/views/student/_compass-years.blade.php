{{-- Papers per year: counted over everything OpenAlex holds for the search, not only the papers kept here. --}}
@php
    $yc = collect($data['year_counts'] ?? []);
    $max = max(1, $yc->max('count') ?? 1);
    $thisYear = now()->year;
    $peak = $yc->sortByDesc('count')->first();
    $first = $yc->first();
    $lastFull = $yc->where('year', '<', $thisYear)->last();
    $trend = ($first && $lastFull && $first['count'] > 0) ? round(($lastFull['count'] - $first['count']) / $first['count'] * 100) : null;
@endphp
<p class="font-body-md text-body-md text-secondary">How many papers matching your search came out each year.</p>
<h2 class="mt-space-md font-heading text-[26px] font-semibold tracking-tight text-on-surface">Papers per year</h2>
@if ($yc->isNotEmpty())
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Out of the {{ number_format($search->total) }} in the record matching this search, per OpenAlex. Every count is printed above its bar.</p>
    <div class="mt-space-md grid grid-cols-1 gap-space-sm sm:grid-cols-3">
        @if ($peak)<div class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40"><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Busiest year</div><div class="font-heading text-[28px] font-semibold text-on-surface">{{ $peak['year'] }}</div><div class="font-body-sm text-body-sm text-secondary">{{ number_format($peak['count']) }} papers</div></div>@endif
        @if ($trend !== null)<div class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40"><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Since {{ $first['year'] }}</div><div class="flex items-center gap-1 font-heading text-[28px] font-semibold text-on-surface"><span class="material-symbols-outlined text-[26px]" style="color: var(--color-primary)">{{ $trend >= 0 ? 'trending_up' : 'trending_down' }}</span>{{ $trend >= 0 ? '+' : '' }}{{ $trend }}%</div><div class="font-body-sm text-body-sm text-secondary">to {{ $lastFull['year'] }}, full years</div></div>@endif
        <div class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40"><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">In this window</div><div class="font-heading text-[28px] font-semibold text-on-surface">{{ number_format($yc->sum('count')) }}</div><div class="font-body-sm text-body-sm text-secondary">papers, {{ $first['year'] }} to {{ $yc->last()['year'] }}</div></div>
    </div>

    <section class="mt-space-md rounded-3xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40">
        <div class="flex h-64 items-end gap-2 sm:gap-3">
            @foreach ($yc as $y)
                <div class="group flex h-full flex-1 flex-col justify-end text-center" title="{{ $y['year'] }}: {{ number_format($y['count']) }} papers">
                    <span class="mb-1 font-mono text-[12px] text-secondary transition group-hover:text-on-surface">{{ number_format($y['count']) }}</span>
                    <span class="cs-rise block w-full rounded-t-xl transition group-hover:brightness-110" style="--i: {{ $loop->index }}; height: {{ max(3, round($y['count'] / $max * 100)) }}%; background: linear-gradient(180deg, var(--color-primary-container), var(--color-primary)); opacity: {{ $y['year'] === $thisYear ? .45 : 1 }}; {{ $peak && $y['year'] === $peak['year'] ? 'box-shadow: 0 0 0 2px var(--color-primary-fixed-dim)' : '' }}"></span>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex gap-2 sm:gap-3">@foreach ($yc as $y)<span class="flex-1 text-center font-mono text-[12px] text-secondary">{{ $y['year'] }}</span>@endforeach</div>
        @if ($yc->contains('year', $thisYear))<p class="mt-space-md font-body-sm text-body-sm text-secondary">The current year is still filling, so its bar is lighter.</p>@endif
    </section>
@else
    <p class="mt-space-sm rounded-2xl bg-surface-container-low p-space-lg font-body-md text-body-md text-secondary">This search was saved before yearly counts were kept, or OpenAlex did not answer. Run it again to see them.</p>
@endif
