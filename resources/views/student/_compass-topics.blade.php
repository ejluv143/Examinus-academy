{{-- Topics: a block map sized by paper count, then each topic with its best papers. --}}
@php
    $all = collect($data['papers'] ?? []);
    $own = collect($data['topics'] ?? [])->filter(fn ($t) => $t['papers'] >= 3)->values();
    $rest = collect($data['topics'] ?? [])->filter(fn ($t) => $t['papers'] < 3);
    $max = max(1, $own->max('papers') ?? 1);
    $tones = ['var(--color-primary)', 'var(--color-primary-container)', 'var(--color-primary-fixed-dim)', '#7a8aa8', '#a9b2c3', '#c7cddb'];
@endphp
<p class="font-body-md text-body-md text-secondary">The papers sorted by the topic each one is mainly about, with the papers inside each topic.</p>

<section class="mt-space-md">
    <h2 class="font-heading text-[26px] font-semibold tracking-tight text-on-surface">What the {{ $found }} papers are mainly about</h2>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Each paper is counted once, under the topic it is mainly about. A topic needs 3 or more papers to get its own line.</p>

    @if ($own->isNotEmpty())
        {{-- The block map: each block's width follows its share of the papers --}}
        <div class="mt-space-md flex h-24 gap-1 overflow-hidden rounded-2xl" aria-hidden="true">
            @foreach ($own as $t)
                <div class="flex min-w-[2.5rem] items-end p-2 font-label-sm text-[11px] font-semibold leading-tight {{ $loop->index < 2 ? 'text-white' : 'text-on-surface' }}" style="flex: {{ $t['papers'] }} 1 0%; background: {{ $tones[min($loop->index, 5)] }}" title="{{ $t['name'] }}: {{ $t['papers'] }}"><span class="line-clamp-2">{{ $t['name'] }}</span></div>
            @endforeach
        </div>
    @endif

    <div class="mt-space-md space-y-space-sm">
        @forelse ($own as $t)
            @php $inTopic = $all->where('topic', $t['name'])->sortByDesc('cited')->values(); @endphp
            <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }" class="cs-rise rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" style="--i: {{ min($loop->index, 6) }}">
                <div class="flex flex-wrap items-center justify-between gap-x-space-md gap-y-1">
                    <h3 class="flex items-center gap-2 font-heading text-[19px] font-medium leading-snug text-on-surface"><span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $tones[min($loop->index, 5)] }}"></span>{{ $t['name'] }}</h3>
                    <div class="flex items-center gap-space-md font-body-sm text-body-sm"><span class="text-secondary">{{ $t['papers'] }} of {{ $found }}</span><button type="button" @click="open = ! open" :aria-expanded="open" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-on-surface underline underline-offset-4"><span x-text="open ? 'Hide papers' : 'Show papers'">Hide papers</span><span class="material-symbols-outlined text-[16px] transition" :class="open && 'rotate-180'">expand_less</span></button></div>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-container"><div class="h-2 rounded-full" style="width: {{ round($t['papers'] / $max * 100) }}%; background: {{ $tones[min($loop->index, 5)] }}"></div></div>

                <div x-show="open" x-cloak class="mt-space-md space-y-space-sm border-l-2 pl-space-md" style="border-color: color-mix(in srgb, var(--color-primary) 55%, transparent)">
                    @foreach ($inTopic->take(5) as $p)
                        <div>
                            <a href="{{ $p['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="font-label-md text-[16px] font-semibold leading-snug text-on-surface hover:underline">{{ $p['title'] }}</a>
                            <p class="font-body-sm text-body-sm text-secondary">{{ collect([$p['year'], $p['authors'], $p['venue'], 'cited '.number_format($p['cited'])])->filter()->implode(' · ') }}</p>
                        </div>
                    @endforeach
                    <a href="{{ route('student.compass.searches.show', ['search' => $search, 'tab' => 'papers', 'topic' => $t['name']]) }}" class="inline-block font-label-md text-label-md font-semibold text-primary underline underline-offset-4">Show all {{ $t['papers'] }} {{ $t['papers'] === 1 ? 'paper' : 'papers' }} on this topic</a>
                </div>
            </div>
        @empty
            <p class="rounded-2xl bg-surface-container-low p-space-lg font-body-md text-body-md text-secondary">No single topic has 3 or more papers.</p>
        @endforelse

        @if ($rest->isNotEmpty())
            <div class="rounded-2xl bg-surface-container-low p-space-md font-body-md text-body-md text-secondary">{{ $rest->sum('papers') }} more {{ $rest->sum('papers') === 1 ? 'paper sits' : 'papers sit' }} alone or in pairs across {{ $rest->count() }} other {{ $rest->count() === 1 ? 'topic' : 'topics' }}. <a href="{{ route('student.compass.searches.show', ['search' => $search, 'tab' => 'papers']) }}" class="font-semibold text-primary underline underline-offset-4">See them under Papers to read</a>.</div>
        @endif
    </div>
</section>
