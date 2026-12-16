{{-- Future research: sentences copied word for word from the abstracts, where the authors say what work is still needed. --}}
@php
    $withQuotes = collect($data['papers'] ?? [])->filter(fn ($p) => ! empty($p['future_quotes']));
    $groups = $withQuotes->groupBy(fn ($p) => $p['topic'] ?: 'Other')
        ->map(fn ($ps, $topic) => ['topic' => $topic, 'items' => $ps->flatMap(fn ($p) => collect($p['future_quotes'])->map(fn ($q) => ['quote' => $q, 'paper' => $p]))->values()])
        ->sortByDesc(fn ($g) => $g['items']->count())->values();
    $old = collect($data['papers'] ?? [])->contains(fn ($p) => ($p['future'] ?? false) && ! array_key_exists('future_quotes', $p));
@endphp
<h2 class="font-heading text-[28px] font-semibold tracking-tight text-on-surface">Future research the authors suggest</h2>
<p class="mt-1 max-w-3xl font-body-md text-body-md text-secondary">Sentences copied word for word from the papers found for this search, where the authors say what work is still needed: their suggestions, not ours.</p>
@if (session('status'))<div class="mt-space-sm rounded-xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

@forelse ($groups as $g)
    <section class="mt-space-lg">
        <div class="flex flex-wrap items-baseline justify-between gap-2"><h3 class="font-label-sm text-label-sm font-semibold uppercase tracking-[0.16em] text-primary">{{ $g['topic'] }}</h3><span class="rounded-full bg-primary/10 px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-primary">{{ $g['items']->count() }} {{ $g['items']->count() === 1 ? 'suggestion' : 'suggestions' }}</span></div>
        <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2">
            @foreach ($g['items'] as $it)
                @php $p = $it['paper']; $savedId = isset($p['id']) ? ($saved[$p['id']] ?? null) : null; @endphp
                <figure class="cs-rise relative flex flex-col rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" style="--i: {{ min($loop->index, 6) }}">
                    <span class="font-heading text-[56px] font-bold leading-[.6] opacity-25" style="color: var(--color-primary)" aria-hidden="true">“</span>
                    <blockquote class="-mt-1 font-heading text-[18px] leading-snug text-on-surface">“{{ $it['quote'] }}”</blockquote>
                    <figcaption class="mt-space-sm font-body-sm text-body-sm text-secondary">{{ $p['title'] }} · {{ $p['year'] }}</figcaption>
                    <div class="mt-auto flex flex-wrap items-center gap-space-sm pt-space-sm">
                        @if ($p['url'])<a href="{{ $p['url'] }}" target="_blank" rel="noopener noreferrer" class="font-label-md text-label-md font-semibold text-primary underline underline-offset-4">Read the paper</a>@endif
                        @if ($savedId)
                            <form method="POST" action="{{ route('student.compass.unsave', $savedId) }}">@csrf @method('DELETE')<button class="font-label-md text-label-md font-semibold text-on-surface underline underline-offset-4">In your library · remove</button></form>
                        @elseif (! empty($p['id']))
                            <form method="POST" action="{{ route('student.compass.save', $search) }}">@csrf<input type="hidden" name="paper" value="{{ $p['id'] }}"><button class="font-label-md text-label-md font-semibold text-on-surface underline underline-offset-4">Save the paper to my library</button></form>
                        @endif
                    </div>
                </figure>
            @endforeach
        </div>
    </section>
@empty
    <p class="mt-space-lg rounded-3xl bg-surface-container-low p-space-lg text-center font-body-md text-body-md text-secondary">@if ($old) This search was saved before this tab existed. Run it again to see the authors' suggestions. @else None of these abstracts say what work is still needed. @endif</p>
@endforelse
