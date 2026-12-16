{{-- Keywords: how your search words overlap, where the research is thin, and the words that keep showing up. --}}
@php
    $terms = $data['terms'] ?? [];
    $overlap = $data['overlap'] ?? [];
    $thin = $data['thin'] ?? [];
    $oMax = max(1, collect($overlap)->flatten()->max() ?? 1);
    $kws = collect($data['keywords'] ?? []);
    $kMax = max(1, $kws->max('papers') ?? 1);
@endphp
<p class="font-body-md text-body-md text-secondary">How many papers use each pair of your search words, and which topics have only a few papers.</p>

<section class="mt-space-md rounded-3xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40" x-data="{ show: false }">
    <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[22px]" style="color: var(--color-primary)">grid_view</span><h2 class="font-heading text-[24px] font-semibold tracking-tight text-on-surface">How your keywords combine</h2></div>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Each square counts the papers that use both keywords.</p>
    <h3 class="mt-space-md font-label-md text-label-md font-semibold text-on-surface">How the terms overlap</h3>
    @if (count($terms) < 2)
        <p class="mt-space-xs font-body-md text-body-md text-secondary">{{ $terms ? 'Your search has only one keyword, so there is nothing to compare.' : 'This search was saved before the overlap was kept. Run it again to see it.' }}</p>
    @else
        <button type="button" x-show="! show" @click="show = true" class="mt-space-xs inline-flex items-center gap-1 rounded-full bg-primary px-5 py-2 font-label-md text-label-md font-semibold text-on-primary shadow-sm hover:opacity-90"><span class="material-symbols-outlined text-[18px]">visibility</span>Show how the terms overlap</button>
        <div x-show="show" x-cloak x-transition.opacity class="mt-space-sm overflow-x-auto">
            <table class="border-separate border-spacing-1.5 text-center font-body-sm text-body-sm">
                <thead><tr><th></th>@foreach ($terms as $t)<th class="px-2 pb-1 font-label-md text-label-md font-semibold text-on-surface">{{ $t }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($terms as $a => $ta)
                        <tr><th class="pr-2 text-right font-label-md text-label-md font-semibold text-on-surface">{{ $ta }}</th>
                            @foreach ($terms as $b => $tb)
                                @php $v = $overlap[$a][$b] ?? 0; $pct = round($v / $oMax * 100); @endphp
                                <td class="h-14 w-20 rounded-xl font-heading text-[18px] font-semibold {{ $pct > 55 ? 'text-on-primary' : 'text-on-surface' }} {{ $a === $b ? 'ring-2 ring-primary/40' : '' }}" style="background: color-mix(in srgb, var(--color-primary) {{ max(6, $pct) }}%, transparent)" title="{{ $ta }} + {{ $tb }}: {{ $v }} papers">{{ $v }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="mt-space-xs font-body-sm text-body-sm text-secondary">The diagonal is how many papers use that keyword at all (in the title or abstract).</p>
        </div>
    @endif
</section>

<section class="mt-space-md rounded-3xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40" x-data="{ show: false }">
    <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[22px]" style="color: var(--color-primary)">radar</span><h2 class="font-heading text-[24px] font-semibold tracking-tight text-on-surface">Where there are only a few papers</h2></div>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Combinations of a topic in this search and one of its search terms, with the fewest papers.</p>
    @if ($thin)
        <button type="button" x-show="! show" @click="show = true" class="mt-space-md inline-flex items-center gap-1 rounded-full px-5 py-2 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-on-surface hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">visibility</span>Show thin areas</button>
        <ul x-show="show" x-cloak x-transition.opacity class="mt-space-md grid grid-cols-1 gap-2 md:grid-cols-2">
            @foreach ($thin as $row)
                <li class="flex items-center justify-between gap-space-md rounded-2xl bg-surface-container-low px-space-md py-space-sm font-body-md text-body-md text-on-surface"><span class="min-w-0"><span class="font-semibold">{{ $row['term'] }}</span> <span class="text-secondary">in</span> <span class="line-clamp-1">{{ $row['topic'] }}</span></span><span class="shrink-0 rounded-full px-3 py-0.5 font-label-md text-label-md {{ $row['papers'] === 0 ? 'bg-error-container font-semibold text-on-error-container' : 'bg-surface-container-lowest text-secondary ring-1 ring-outline-variant/60' }}">{{ $row['papers'] }} {{ $row['papers'] === 1 ? 'paper' : 'papers' }}</span></li>
            @endforeach
        </ul>
    @else
        <p class="mt-space-sm font-body-md text-body-md text-secondary">Nothing to show for this search.</p>
    @endif
</section>

@if ($kws->isNotEmpty())
    <section class="mt-space-md rounded-3xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40">
        <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[22px]" style="color: var(--color-primary)">sell</span><h2 class="font-heading text-[24px] font-semibold tracking-tight text-on-surface">Words that keep showing up</h2></div>
        <p class="mt-1 font-body-sm text-body-sm text-secondary">Keywords the papers themselves carry. Try them as search terms. Bigger means more papers.</p>
        <div class="mt-space-md flex flex-wrap items-center gap-space-xs">
            @foreach ($kws as $k)
                @php $w = $k['papers'] / $kMax; @endphp
                <span class="inline-flex items-center gap-2 rounded-full bg-surface-container-low font-semibold text-on-surface ring-1 ring-outline-variant/50 transition hover:-translate-y-0.5 hover:shadow-md" style="padding: {{ 6 + round($w * 6) }}px {{ 14 + round($w * 10) }}px; font-size: {{ 13 + round($w * 6) }}px">{{ $k['name'] }}<span class="rounded-full bg-primary/10 px-2 font-label-sm text-[11px] text-primary">{{ $k['papers'] }}</span></span>
            @endforeach
        </div>
    </section>
@endif
