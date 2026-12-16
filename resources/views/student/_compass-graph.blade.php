{{-- Who cites whom: which of the papers found cite each other. The layout is worked out when the search is saved;
     hovering (or arrow-keying to) a paper lights up its own connections and dims the rest. --}}
@php
    $g = $data['graph'] ?? null;
    $shades = ['#8fb0ff', '#5b8cff', '#c9d6ff', '#8b97b4', '#b8c0d4'];
@endphp
<p class="font-body-md text-body-md text-secondary">A map of which papers found here cite each other, so you can see which ones the others build on.</p>
<section class="mt-space-md">
    <h2 class="font-heading text-[26px] font-semibold tracking-tight text-on-surface">Which of these papers cite each other</h2>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Each circle is a paper found for this search, sized by how many of the others cite it. No paper is added.</p>
    @if ($g === null)
        <p class="mt-space-md font-body-md text-body-md text-secondary">This search was saved before this map existed. Run it again to see it.</p>
    @elseif (empty($g['nodes']))
        <p class="mt-space-md font-body-md text-body-md text-secondary">None of the {{ $found }} papers cite another one found here, so there is nothing to draw.</p>
    @else
        @php $isNew = isset($g['edges'][0]['p']); @endphp
        @if (! $isNew)
            {{-- Saved by an earlier version: still drawn, just without the hover, until the search is run again --}}
            <div class="mt-space-md rounded-3xl p-space-md text-slate-200 shadow-xl ring-1 ring-white/10" style="background: radial-gradient(120% 90% at 50% 0%, #17306b 0%, #0b1631 70%)">
                <p class="font-mono text-[12px] text-slate-400">{{ $g['edge_count'] }} citations between the {{ $found }} papers found for this search</p>
                <svg viewBox="0 0 1000 560" class="mt-space-sm h-auto w-full" role="img" aria-label="Citation map: {{ count($g['nodes']) }} papers, {{ $g['edge_count'] }} citations">
                    <defs><marker id="cs-arrow-old" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto"><path d="M0 0 L10 5 L0 10 z" style="fill: #b4c5ff" opacity=".6"/></marker></defs>
                    @foreach ($g['edges'] as [$x1, $y1, $x2, $y2])<line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" marker-end="url(#cs-arrow-old)" style="stroke: var(--color-secondary); stroke-opacity: .4"/>@endforeach
                    @foreach ($g['nodes'] as $n)
                        <a href="{{ $n['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"><circle cx="{{ $n['x'] }}" cy="{{ $n['y'] }}" r="{{ $n['r'] }}" style="fill: {{ $shades[$n['topic']] ?? $shades[4] }}"><title>{{ $n['title'] }}</title></circle></a>
                        @if ($n['label'])<text x="{{ $n['x'] }}" y="{{ $n['y'] + $n['r'] + 14 }}" text-anchor="middle" fill="#cbd5e1" style="font-size: 12px; font-family: ui-monospace, monospace">{{ $n['label'] }}</text>@endif
                    @endforeach
                </svg>
                <p class="mt-space-sm font-body-sm text-body-sm text-slate-300">This search was saved before the map could be explored (hover, dashed lines). Run it again to get that.</p>
            </div>
        @else
        <div class="mt-space-md rounded-3xl p-space-md text-slate-200 shadow-xl ring-1 ring-white/10" style="background: radial-gradient(120% 90% at 50% 0%, #17306b 0%, #0b1631 70%)"
             x-data="{ hover: null, nbs: @js(collect($g['nodes'])->pluck('nb')), n: {{ count($g['nodes']) }},
                       near(i) { return this.hover === i || (this.hover !== null && this.nbs[this.hover].includes(i)); },
                       move(e, d) { const t = (document.activeElement.dataset.i * 1 + d + this.n) % this.n; e.preventDefault(); this.$refs['n' + t].focus(); } }">
            <p class="font-body-md text-body-md text-slate-300">Which of the {{ $found }} papers found for this search cite each other</p>
            <p class="font-mono text-[12px] text-slate-400">{{ $g['edge_count'] }} citations between the {{ $found }} papers found for this search</p>

            <div class="relative mt-space-sm">
                <svg viewBox="0 0 1000 560" class="h-auto w-full" role="group" aria-label="Citation map: {{ count($g['nodes']) }} papers, {{ $g['edge_count'] }} citations. Use the arrow keys to move between papers." @keydown.arrow-right="move($event, 1)" @keydown.arrow-down="move($event, 1)" @keydown.arrow-left="move($event, -1)" @keydown.arrow-up="move($event, -1)">
                    <defs>
                        <marker id="cs-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto"><path d="M0 0 L10 5 L0 10 z" style="fill: #b4c5ff" opacity=".6"/></marker>
                        <marker id="cs-arrow-on" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto"><path d="M0 0 L10 5 L0 10 z" style="fill: #ffffff"/></marker>
                    </defs>
                    @foreach ($g['edges'] as $e)
                        @php [$x1, $y1, $x2, $y2] = $e['p']; @endphp
                        <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" @if ($e['dash']) stroke-dasharray="5 5" @endif
                              :marker-end="{{ $e['dash'] ? 'null' : '(hover === '.$e['a'].' || hover === '.$e['b'].') ? \'url(#cs-arrow-on)\' : \'url(#cs-arrow)\'' }}"
                              :style="'stroke:' + ((hover === {{ $e['a'] }} || hover === {{ $e['b'] }}) ? '#ffffff' : '#b4c5ff') + ';stroke-opacity:' + (hover === null ? {{ $e['dash'] ? '.22' : '.4' }} : ((hover === {{ $e['a'] }} || hover === {{ $e['b'] }}) ? 1 : .06)) + ';stroke-width:' + ((hover === {{ $e['a'] }} || hover === {{ $e['b'] }}) ? 2 : 1)"/>
                    @endforeach
                    @foreach ($g['nodes'] as $i => $n)
                        <a href="{{ $n['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" tabindex="0" data-i="{{ $i }}" x-ref="n{{ $i }}" aria-label="{{ $n['title'] }}, {{ $n['year'] }}, cited by {{ $n['cited_by'] }} of the other papers found"
                           @mouseenter="hover = {{ $i }}" @mouseleave="hover = null" @focus="hover = {{ $i }}" @blur="hover = null" class="outline-none">
                            <circle cx="{{ $n['x'] }}" cy="{{ $n['y'] }}" r="{{ $n['r'] + 7 }}" fill="transparent"/>
                            <circle cx="{{ $n['x'] }}" cy="{{ $n['y'] }}" r="{{ $n['r'] }}" :r="hover === {{ $i }} ? {{ $n['r'] + 2 }} : {{ $n['r'] }}" :opacity="hover === null || near({{ $i }}) ? 1 : .22" :stroke="hover === {{ $i }} ? '#ffffff' : 'none'" stroke-width="2" style="fill: {{ $shades[$n['topic']] ?? $shades[4] }}; transition: opacity .15s"/>
                        </a>
                        @if ($n['label'])<text x="{{ $n['x'] }}" y="{{ $n['y'] + $n['r'] + 14 }}" text-anchor="middle" class="pointer-events-none" fill="#cbd5e1" :opacity="hover === null || near({{ $i }}) ? 1 : .15" style="font-size: 12px; font-family: ui-monospace, monospace; transition: opacity .15s">{{ $n['label'] }}</text>@endif
                    @endforeach
                </svg>

                {{-- The paper under the pointer: its title, year, how many of the others cite it, its topic --}}
                @foreach ($g['nodes'] as $i => $n)
                    <div x-show="hover === {{ $i }}" x-cloak x-transition.opacity.duration.100ms role="tooltip" class="pointer-events-none absolute z-10 w-[17rem] rounded-xl bg-surface-container-lowest p-3 shadow-xl ring-1 ring-outline-variant/60"
                         style="top: {{ round(($n['y'] + $n['r'] + 8) / 560 * 100, 2) }}%; {{ $n['x'] > 640 ? 'right: '.round((1000 - $n['x'] + $n['r'] + 6) / 1000 * 100, 2).'%' : 'left: '.round(($n['x'] + $n['r'] + 6) / 1000 * 100, 2).'%' }}">
                        <div class="font-label-md text-label-md font-semibold leading-snug text-on-surface">{{ $n['title'] }}</div>
                        <div class="mt-1 font-mono text-[12px] leading-relaxed text-secondary">{{ $n['year'] }} · Cited by {{ $n['cited_by'] }} of the {{ $found }} papers found for this search{{ '' }}@if ($n['topic_name']) · {{ $n['topic_name'] }}@endif</div>
                    </div>
                @endforeach
            </div>

            <div class="mt-space-sm flex flex-wrap items-center gap-x-space-md gap-y-1 font-body-sm text-body-sm text-slate-300">
                <span class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-slate-400">Coloured by topic</span>
                @foreach ($g['topics'] as $i => $name)<span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $shades[$i] }}"></span>{{ $name }}</span>@endforeach
                @if (count($g['topics']) >= 4)<span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $shades[4] }}"></span>Other topics</span>@endif
            </div>
            @if ($g['hidden'] > 0)<p class="mt-space-sm font-body-sm text-body-sm text-slate-300">{{ $g['hidden'] }} of the {{ $found }} papers found for this search neither cite nor are cited by another paper here, so they are not drawn.</p>@endif
            <p class="mt-space-xs font-body-sm text-body-sm text-slate-300">Larger circles are cited by more of the other papers here. Each line is one paper's own reference list naming another paper found for this search. No paper is added, only the connections between the ones found.</p>
            <p class="mt-space-xs font-mono text-[12px] text-slate-400">Hover a paper to light up its connections. Arrow keys move between papers, Enter opens one.</p>
        </div>
        <p class="mt-space-md font-body-md text-body-md text-secondary">Solid: one paper cites the other. Dashed: the two papers cite 3 or more of the same sources.</p>
        @endif
    @endif
</section>
