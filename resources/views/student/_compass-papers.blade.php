{{-- Papers to read: every paper found as a card with a citation gauge; sort and filter above, each card opens to show why it matters. --}}
@php $maxCited = max(1, collect($data['papers'] ?? [])->max('cited') ?? 1); @endphp
<p class="font-body-md text-body-md text-secondary">Every paper found for your search, most cited first. Open one to read it or save it.</p>
@if (session('status'))<div class="mt-space-sm rounded-xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

@php $field = 'cs-select min-w-0 cursor-pointer truncate bg-transparent py-0 pl-1 pr-7 font-label-md text-label-md font-semibold text-on-surface'; @endphp
<form method="GET" action="{{ route('student.compass.searches.show', $search) }}" x-data x-on:change="$el.submit()" class="mt-space-md flex flex-wrap items-center gap-space-sm rounded-2xl bg-surface-container-low p-space-sm ring-1 ring-outline-variant/40">
    <input type="hidden" name="tab" value="papers">
    <span class="mr-auto inline-flex items-center gap-2 pl-2 font-label-md text-label-md font-semibold text-on-surface"><span class="rounded-full bg-primary px-2.5 py-0.5 text-on-primary">{{ number_format($papers->total()) }}</span>{{ \Illuminate\Support\Str::plural('paper', $papers->total()) }}</span>
    @if ($filters['author'] !== '')<input type="hidden" name="author" value="{{ $filters['author'] }}"><a href="{{ route('student.compass.searches.show', ['search' => $search, 'tab' => 'papers']) }}" class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-3 py-1 font-label-md text-label-md font-semibold text-primary">By {{ $filters['author'] }}<span class="material-symbols-outlined text-[16px]">close</span></a>@endif
    <label class="relative flex items-center gap-1 rounded-full bg-surface-container-lowest py-1.5 pl-4 pr-2 font-label-md text-label-md text-secondary ring-1 ring-outline-variant/60">Sort
        <select name="sort" class="{{ $field }}">@foreach ($filters['sorts'] as $k => $label)<option value="{{ $k }}" @selected($filters['sort'] === $k)>{{ $label }}</option>@endforeach</select>
        <span class="material-symbols-outlined pointer-events-none absolute right-2 text-[18px] text-secondary">expand_more</span>
    </label>
    <label class="relative flex max-w-[17rem] items-center gap-1 rounded-full bg-surface-container-lowest py-1.5 pl-4 pr-2 font-label-md text-label-md text-secondary ring-1 ring-outline-variant/60">Topic
        <select name="topic" class="{{ $field }}"><option value="">All</option>@foreach ($data['topics'] as $t)<option value="{{ $t['name'] }}" @selected($filters['topic'] === $t['name'])>{{ $t['name'] }} ({{ $t['papers'] }})</option>@endforeach</select>
        <span class="material-symbols-outlined pointer-events-none absolute right-2 text-[18px] text-secondary">expand_more</span>
    </label>
    <label class="flex cursor-pointer items-center gap-2 pr-2 font-label-md text-label-md text-on-surface"><input type="checkbox" name="free" value="1" @checked($filters['free']) class="peer sr-only"><span class="relative h-6 w-11 rounded-full bg-surface-container-high transition peer-checked:bg-primary after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>Free to read only</label>
    <noscript><button class="rounded-lg px-3 py-1 ring-1 ring-outline-variant">Apply</button></noscript>
</form>

<div class="mt-space-md space-y-space-xs">
    @forelse ($papers as $p)
        @php $n = $papers->firstItem() + $loop->index; $savedId = isset($p['id']) ? ($saved[$p['id']] ?? null) : null; $target = $filters['open'] !== null && $filters['open'] === $p['_i']; @endphp
        <article id="paper-{{ $p['_i'] }}" x-data="{ open: {{ ($target || ($filters['open'] === null && $loop->first)) ? 'true' : 'false' }} }" @if ($target) x-init="$nextTick(() => $el.scrollIntoView({ block: 'center' }))" @endif
                 class="cs-rise overflow-hidden rounded-2xl bg-surface-container-lowest ring-1 transition {{ $target ? 'ring-2 ring-primary' : 'ring-outline-variant/40 hover:ring-outline-variant' }}" style="--i: {{ min($loop->index, 8) }}">
            <button type="button" @click="open = ! open" :aria-expanded="open" class="flex w-full items-start gap-space-md px-space-md py-space-sm text-left">
                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-surface-container font-label-md text-label-md font-semibold text-secondary">{{ $n }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block font-heading text-[17px] font-medium leading-snug text-on-surface">{{ $p['title'] }}</span>
                    <span class="mt-0.5 block font-body-sm text-body-sm text-secondary">{{ collect([$p['year'], $p['authors'], $p['venue']])->filter()->implode(' · ') }}</span>
                </span>
                <span class="flex w-28 shrink-0 flex-col items-end gap-1.5">
                    <span class="flex items-center gap-1 font-label-md text-label-md font-semibold text-on-surface">Cited {{ number_format($p['cited']) }}<span class="material-symbols-outlined text-[18px] text-secondary transition" :class="open && 'rotate-180'">expand_more</span></span>
                    <span class="h-1 w-full overflow-hidden rounded-full bg-surface-container" aria-hidden="true"><span class="block h-full rounded-full" style="width: {{ max(3, round($p['cited'] / $maxCited * 100)) }}%; background: linear-gradient(90deg, var(--color-primary), var(--color-primary-container))"></span></span>
                    @if ($savedId)<span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold" style="background: color-mix(in srgb, var(--color-primary) 14%, transparent); color: var(--color-primary)"><span class="material-symbols-outlined text-[13px]" style="font-variation-settings: 'FILL' 1">bookmark</span>In your library</span>@endif
                </span>
            </button>
            <div x-show="open" x-cloak x-transition.opacity class="space-y-space-sm border-t border-outline-variant/30 bg-surface-container-low/60 px-space-md py-space-md pl-[4.25rem]">
                <p class="font-body-md text-body-md text-on-surface">Cited {{ number_format($p['cited']) }} {{ $p['cited'] === 1 ? 'time' : 'times' }}@if (($p['fwci'] ?? 0) > 0), {{ $p['fwci'] }} times the average for its field and year, per OpenAlex{{ '' }}@endif.@if (($p['in_set'] ?? 0) > 0) {{ $p['in_set'] }} of the {{ $data['found'] }} papers found here cite it.@endif</p>
                @if ($p['abstract'])<p class="font-body-sm text-body-sm leading-relaxed text-secondary">{{ $p['abstract'] }}</p>@endif
                <div class="flex flex-wrap items-center gap-2">
                    @if (! empty($p['type']))<span class="rounded-full bg-surface-container-lowest px-3 py-0.5 font-label-sm text-label-sm text-secondary ring-1 ring-outline-variant/60">{{ $p['type'] }}</span>@endif
                    @if (! empty($p['oa']))<span class="rounded-full px-3 py-0.5 font-label-sm text-label-sm font-semibold text-emerald-800 ring-1 ring-emerald-300">Free to read</span>@endif
                </div>
                <div class="flex flex-wrap items-center gap-space-sm pt-1">
                    @if ($p['url'])<a href="{{ $p['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-full bg-primary px-4 py-1.5 font-label-md text-label-md font-semibold text-on-primary shadow-sm hover:opacity-90"><span class="material-symbols-outlined text-[16px]">open_in_new</span>Open the paper</a>@endif
                    @if ($savedId)
                        <form method="POST" action="{{ route('student.compass.unsave', $savedId) }}">@csrf @method('DELETE')<button class="inline-flex items-center gap-1 rounded-full bg-surface-container-lowest px-4 py-1.5 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant/70 hover:bg-surface-container"><span class="material-symbols-outlined text-[16px]" style="font-variation-settings: 'FILL' 1">bookmark</span>Remove from library</button></form>
                    @elseif (! empty($p['id']))
                        <form method="POST" action="{{ route('student.compass.save', $search) }}">@csrf<input type="hidden" name="paper" value="{{ $p['id'] }}"><button class="inline-flex items-center gap-1 rounded-full bg-surface-container-lowest px-4 py-1.5 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant/70 hover:bg-surface-container"><span class="material-symbols-outlined text-[16px]">bookmark_add</span>Save to library</button></form>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <p class="rounded-2xl bg-surface-container-low px-space-md py-space-lg text-center font-body-md text-body-md text-secondary">No papers match these filters.</p>
    @endforelse
</div>
<div class="mt-space-md">{{ $papers->links() }}</div>
