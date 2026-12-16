{{-- Authors: who appears most often in the papers found, as cards. --}}
@php
    $authors = collect($data['authors'] ?? []);
    $maxP = max(1, $authors->max('papers') ?? 1);
    $hues = ['var(--color-primary)', 'var(--color-primary-container)', '#5b8cff', '#2150e0', '#7a8aa8'];
@endphp
<p class="font-body-md text-body-md text-secondary">The authors who appear most often across the papers found, and the topics they write on.</p>
<h2 class="mt-space-md font-heading text-[26px] font-semibold tracking-tight text-on-surface">Authors who appear most in these results</h2>
<p class="mt-1 font-body-sm text-body-sm text-secondary">Counted across the {{ $found }} papers found for this search, by the author name OpenAlex holds. Only authors on 2 or more papers are listed.</p>
<div class="mt-space-md grid grid-cols-1 gap-space-sm md:grid-cols-2">
    @forelse ($authors as $a)
        <article class="cs-rise group flex items-center gap-space-md rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md" style="--i: {{ min($loop->index, 8) }}">
            {{-- A ring around the initial fills with the author's share of the most-published author --}}
            <div class="relative h-14 w-14 shrink-0">
                <svg viewBox="0 0 36 36" class="absolute inset-0 -rotate-90" aria-hidden="true"><circle cx="18" cy="18" r="16" fill="none" stroke="currentColor" stroke-opacity=".12" stroke-width="3"/><circle cx="18" cy="18" r="16" fill="none" stroke-width="3" stroke-linecap="round" stroke-dasharray="{{ round($a['papers'] / $maxP * 100.5) }} 100.5" style="stroke: {{ $hues[$loop->index % 5] }}"/></svg>
                <span class="absolute inset-[7px] flex items-center justify-center rounded-full font-heading text-[18px] font-semibold text-on-primary" style="background: {{ $hues[$loop->index % 5] }}">{{ mb_strtoupper(mb_substr($a['name'], 0, 1)) }}</span>
            </div>
            <div class="min-w-0 flex-1">
                <div class="truncate font-heading text-[18px] font-medium text-on-surface">{{ $a['name'] }}</div>
                <div class="truncate font-body-sm text-body-sm text-secondary"><span class="font-semibold text-on-surface">{{ $a['papers'] }} papers in these results</span>{{ '' }}@if (! empty($a['topic'])) · {{ $a['topic'] }}@endif</div>
                <a href="{{ route('student.compass.searches.show', ['search' => $search, 'tab' => 'papers', 'author' => $a['name']]) }}" class="mt-1 inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary"><span class="underline underline-offset-4">Show their papers</span><span class="material-symbols-outlined text-[16px] transition group-hover:translate-x-1">arrow_forward</span></a>
            </div>
        </article>
    @empty
        <p class="rounded-2xl bg-surface-container-low p-space-lg font-body-md text-body-md text-secondary md:col-span-2">No author appears on more than one of these papers.</p>
    @endforelse
</div>
