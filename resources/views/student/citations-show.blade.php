<x-app-layout>
    <x-slot name="title">Citation Check · {{ $check->label }}</x-slot>

    @php
        $refs = $data['refs'] ?? [];
        $c = $data['counts'] ?? [];
        $tone = ['found' => ['Found, details match', 'var(--color-primary)', 'verified'], 'check' => ['Found, but check the details', '#b7791f', 'rule'], 'missing' => ['Not found', 'var(--color-error)', 'search_off'], 'unknown' => ['Could not check', 'var(--color-outline)', 'help']];
    @endphp
    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-lg" x-data="{ f: 'all', only: false, async copy(t, i) { await navigator.clipboard.writeText(t); this.done = i; setTimeout(() => this.done = null, 1800); }, done: null }">
        <header class="relative overflow-hidden rounded-[28px] px-space-lg pb-space-lg pt-space-md text-on-primary" style="background: linear-gradient(135deg, var(--color-primary), var(--color-primary-container))">
            <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-space-sm">
                <a href="{{ route('student.assistant.show', 'citations') }}" class="inline-flex items-center gap-1 rounded-full bg-white/15 py-1 pl-2 pr-3 font-label-sm text-label-sm font-semibold transition hover:bg-white/25"><span class="material-symbols-outlined text-[16px]">arrow_back</span>Citation Check</a>
                <form method="POST" action="{{ route('student.citations.destroy', $check) }}" onsubmit="return confirm('Remove this result?')">@csrf @method('DELETE')<button class="rounded-full bg-white/15 px-4 py-1.5 font-label-md text-label-md font-semibold transition hover:bg-white/25">Remove</button></form>
            </div>
            <div class="relative mt-space-md font-label-sm text-label-sm uppercase tracking-[0.2em] text-on-primary/70">Citation Check</div>
            <h1 class="relative mt-1 font-heading text-[32px] font-semibold leading-[1.1] tracking-tight">{{ count($refs) }} {{ \Illuminate\Support\Str::plural('reference', count($refs)) }} checked</h1>
            <p class="relative mt-1 font-body-md text-body-md text-on-primary/85">{{ $check->label }} · {{ $check->created_at->timezone(config('academy.timezone'))->format('j M Y') }}</p>
        </header>

        <div class="mt-space-md flex flex-wrap items-center gap-space-sm rounded-2xl bg-surface-container-low p-space-sm ring-1 ring-outline-variant/40">
            <span class="mr-auto inline-flex items-center gap-2 pl-2 font-label-md text-label-md font-semibold text-on-surface"><span class="material-symbols-outlined text-[20px]" style="color: var(--color-primary)">download</span>Download this result</span>
            <label class="flex cursor-pointer items-center gap-2 font-label-md text-label-md text-on-surface"><input type="checkbox" x-model="only" class="peer sr-only"><span class="relative h-6 w-11 rounded-full bg-surface-container-high transition peer-checked:bg-primary after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>Only the ones to fix</label>
            <a :href="'{{ route('student.citations.download', [$check, 'pdf']) }}' + (only ? '?only=1' : '')" class="inline-flex items-center gap-1 rounded-full bg-primary px-4 py-1.5 font-label-md text-label-md font-semibold text-on-primary shadow-sm hover:opacity-90"><span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>PDF</a>
            <a :href="'{{ route('student.citations.download', [$check, 'docx']) }}' + (only ? '?only=1' : '')" class="inline-flex items-center gap-1 rounded-full bg-surface-container-lowest px-4 py-1.5 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant/70 hover:bg-surface-container"><span class="material-symbols-outlined text-[16px]">description</span>Word</a>
        </div>

        <div class="mt-space-md grid grid-cols-2 gap-space-sm md:grid-cols-4">
            @foreach (['found', 'check', 'missing', 'unknown'] as $k)
                @continue($k === 'unknown' && empty($c['unknown']))
                <button type="button" @click="f = f === '{{ $k }}' ? 'all' : '{{ $k }}'" :class="f === '{{ $k }}' ? 'ring-2' : 'ring-1'" class="cs-rise rounded-2xl bg-surface-container-lowest p-space-md text-left ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md" style="--i: {{ $loop->index }}; {{ '' }}--tw-ring-color: {{ $tone[$k][1] }}">
                    <span class="material-symbols-outlined text-[22px]" style="color: {{ $tone[$k][1] }}">{{ $tone[$k][2] }}</span>
                    <div class="mt-1 font-heading text-[30px] font-semibold leading-none text-on-surface">{{ $c[$k] ?? 0 }}</div>
                    <div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $tone[$k][0] }}</div>
                </button>
            @endforeach
        </div>
        <p class="mt-space-xs font-body-sm text-body-sm text-secondary">Tap a count to show only those references.</p>

        <div class="mt-space-md space-y-space-sm">
            @foreach ($refs as $r)
                @php [$label, $color, $icon] = $tone[$r['status']]; @endphp
                <article x-show="f === 'all' || f === '{{ $r['status'] }}'" class="rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" style="border-left: 5px solid {{ $color }}">
                    <div class="flex items-start gap-space-sm">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-surface-container font-label-md text-label-md font-semibold text-secondary">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-body-md text-body-md leading-relaxed text-on-surface">{{ $r['text'] }}</p>
                            <p class="mt-space-xs inline-flex items-center gap-1 font-label-md text-label-md font-semibold" style="color: {{ $color }}"><span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $label }}</p>
                            @foreach ($r['notes'] ?? [] as $n)<p class="font-body-sm text-body-sm text-secondary">{{ $n }}</p>@endforeach
                            @if ($r['match'])
                                <div class="mt-space-sm rounded-2xl bg-surface-container-low p-space-sm">
                                    <div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">What the record says</div>
                                    <div class="font-heading text-[16px] font-medium text-on-surface">{{ $r['match']['title'] }}</div>
                                    <div class="font-body-sm text-body-sm text-secondary">{{ collect([$r['match']['year'], $r['match']['authors'], $r['match']['venue'], 'cited '.number_format($r['match']['cited'])])->filter()->implode(' · ') }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-space-sm">
                                        @if ($r['match']['url'])<a href="{{ $r['match']['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary underline underline-offset-4">Open the paper<span class="material-symbols-outlined text-[16px]">open_in_new</span></a>@endif
                                        @php $fixed = collect([$r['match']['authors'] ?: null, $r['match']['year'] ? '('.$r['match']['year'].')' : null, $r['match']['title'], $r['match']['venue'], $r['match']['url']])->filter()->implode('. '); @endphp
                                        <button type="button" @click="copy(@js($fixed), {{ $loop->index }})" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-on-surface underline underline-offset-4"><span class="material-symbols-outlined text-[16px]" x-text="done === {{ $loop->index }} ? 'check' : 'content_copy'">content_copy</span><span x-text="done === {{ $loop->index }} ? 'Copied' : 'Copy the record\'s details'">Copy the record's details</span></button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="mt-space-xl rounded-3xl p-space-md font-body-sm text-body-sm text-secondary" style="background: color-mix(in srgb, var(--color-primary) 6%, transparent)">
            <p class="font-semibold text-on-surface">How to read this</p>
            <p class="mt-1">Each reference is looked up in OpenAlex by its title (or DOI) and its details are compared: title wording, first author and year. No AI reads it. “Not found” does not prove a reference is fake: books, theses, websites and very new papers are often missing. “Found” shows the paper exists, not that it supports your claim. Always open the paper.</p>
        </section>
    </div>
</x-app-layout>
