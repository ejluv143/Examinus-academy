<x-app-layout>
    <x-slot name="title">Scope Check · {{ $check->filename }}</x-slot>

    @php
        $aims = $data['aims'] ?? [];
        $c = $data['counts'] ?? ['planned' => 0, 'partly' => 0, 'apart' => 0];
        $tone = ['planned' => ['Planned', 'var(--color-primary)', 'check_circle'], 'partly' => ['Partly in the plan', '#b7791f', 'contrast'], 'apart' => ['Not in the plan', 'var(--color-error)', 'link_off']];
        $ok = ($data['aims_found'] ?? false) && ($data['plan_found'] ?? false) && $aims;
    @endphp
    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-lg">
        <header class="relative overflow-hidden rounded-[28px] px-space-lg pb-space-lg pt-space-md text-on-primary" style="background: linear-gradient(135deg, var(--color-primary), var(--color-primary-container))">
            <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-space-sm">
                <a href="{{ route('student.assistant.show', 'scope') }}" class="inline-flex items-center gap-1 rounded-full bg-white/15 py-1 pl-2 pr-3 font-label-sm text-label-sm font-semibold transition hover:bg-white/25"><span class="material-symbols-outlined text-[16px]">arrow_back</span>Scope Check</a>
                <form method="POST" action="{{ route('student.scope.destroy', $check) }}" onsubmit="return confirm('Remove this result?')">@csrf @method('DELETE')<button class="rounded-full bg-white/15 px-4 py-1.5 font-label-md text-label-md font-semibold transition hover:bg-white/25">Remove</button></form>
            </div>
            <div class="relative mt-space-md font-label-sm text-label-sm uppercase tracking-[0.2em] text-on-primary/70">Scope Check</div>
            <h1 class="relative mt-1 max-w-3xl font-heading text-[32px] font-semibold leading-[1.1] tracking-tight">Where your aims and plan sit apart</h1>
            <p class="relative mt-1 font-body-md text-body-md text-on-primary/85">{{ $check->filename }} · about {{ $data['pages'] ?? '?' }} {{ ($data['pages'] ?? 0) === 1 ? 'page' : 'pages' }} · {{ $check->created_at->timezone(config('academy.timezone'))->format('j M Y') }}</p>
        </header>

        @if (! ($data['aims_found'] ?? false) || ! ($data['plan_found'] ?? false) || ! $aims)
            <section class="mt-space-lg rounded-3xl bg-surface-container-low p-space-lg ring-1 ring-outline-variant/40">
                <h2 class="font-heading text-[22px] font-semibold text-on-surface">Scope Check could not find both parts</h2>
                <ul class="mt-space-sm list-disc space-y-1 pl-5 font-body-md text-body-md text-on-surface">
                    @unless ($data['aims_found'] ?? false)<li>No heading for your aims. It looks for “Statement of the Problem”, “Research Questions”, “Objectives” or “Aims”.</li>@endunless
                    @if (($data['aims_found'] ?? false) && ! $aims)<li>It found the aims section but could not tell the separate aims apart. Number them (1, 2, 3) or start each with “To …”.</li>@endif
                    @unless ($data['plan_found'] ?? false)<li>No heading for your plan. It looks for “Methodology”, “Research Design”, “Scope and Limitations” or “Procedure”.</li>@endunless
                </ul>
                <p class="mt-space-sm font-body-sm text-body-sm text-secondary">Check that those headings are on their own lines, then upload it again.</p>
            </section>
        @else
            <div class="mt-space-md grid grid-cols-2 gap-space-sm md:grid-cols-4">
                @foreach ([['n' => count($aims), 'l' => 'aims found', 'i' => 'flag', 'c' => 'var(--color-primary)'], ['n' => $c['planned'], 'l' => 'planned', 'i' => 'check_circle', 'c' => 'var(--color-primary)'], ['n' => $c['partly'], 'l' => 'partly in the plan', 'i' => 'contrast', 'c' => '#b7791f'], ['n' => $c['apart'], 'l' => 'not in the plan', 'i' => 'link_off', 'c' => 'var(--color-error)']] as $t)
                    <div class="cs-rise rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" style="--i: {{ $loop->index }}"><span class="material-symbols-outlined text-[22px]" style="color: {{ $t['c'] }}">{{ $t['i'] }}</span><div class="mt-1 font-heading text-[30px] font-semibold leading-none text-on-surface">{{ $t['n'] }}</div><div class="mt-1 font-body-sm text-body-sm text-secondary">{{ $t['l'] }}</div></div>
                @endforeach
            </div>

            <h2 class="mt-space-xl font-heading text-[24px] font-semibold tracking-tight text-on-surface">Each aim, against your plan</h2>
            <p class="font-body-sm text-body-sm text-secondary">How much of what each aim talks about your methodology and scope ever mention.</p>
            <div class="mt-space-md space-y-space-sm">
                @foreach ($aims as $a)
                    @php [$label, $color, $icon] = $tone[$a['status']]; @endphp
                    <article class="cs-rise rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" style="--i: {{ min($loop->index, 8) }}">
                        <div class="flex items-start gap-space-sm">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-heading text-[16px] font-semibold text-white" style="background: {{ $color }}">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-body-md text-body-md leading-relaxed text-on-surface">{{ $a['text'] }}</p>
                                <div class="mt-space-sm flex items-center gap-3">
                                    <span class="inline-flex shrink-0 items-center gap-1 font-label-md text-label-md font-semibold" style="color: {{ $color }}"><span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $label }}</span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-surface-container"><span class="block h-full rounded-full" style="width: {{ max(3, $a['coverage']) }}%; background: {{ $color }}"></span></span>
                                    <span class="w-10 shrink-0 text-right font-mono text-[12px] text-secondary">{{ $a['coverage'] }}%</span>
                                </div>
                                @if ($a['status'] !== 'planned' && $a['missing'])
                                    <p class="mt-space-sm font-body-sm text-body-sm text-secondary">Words in this aim your plan never uses:</p>
                                    <div class="mt-1 flex flex-wrap gap-1.5">@foreach ($a['missing'] as $w)<span class="rounded-full bg-surface-container px-2.5 py-0.5 font-label-sm text-label-sm text-on-surface">{{ $w }}</span>@endforeach</div>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <h2 class="mt-space-xl font-heading text-[24px] font-semibold tracking-tight text-on-surface">Parts of your plan no aim mentions</h2>
            <p class="font-body-sm text-body-sm text-secondary">Sentences in your methodology or scope whose key words appear in none of your aims. Either an aim is missing, or this belongs elsewhere.</p>
            <div class="mt-space-md space-y-space-xs">
                @forelse ($data['apart'] ?? [] as $s)
                    <blockquote class="rounded-2xl bg-surface-container-low px-space-md py-space-sm font-body-md text-body-md text-on-surface" style="border-left: 4px solid #b7791f">{{ $s }}</blockquote>
                @empty
                    <p class="rounded-2xl bg-surface-container-low p-space-md font-body-md text-body-md text-secondary">Nothing stands out: every part of the plan we looked at shares words with at least one aim.</p>
                @endforelse
            </div>
        @endif

        <section class="mt-space-xl rounded-3xl p-space-md font-body-sm text-body-sm text-secondary" style="background: color-mix(in srgb, var(--color-primary) 6%, transparent)">
            <p class="font-semibold text-on-surface">How to read this</p>
            <p class="mt-1">Scope Check matches words, not meaning: no AI reads your proposal. An aim can be planned under different words and still show as “Not in the plan”, and the other way round. Use it to know where to look, then judge for yourself, and ask your adviser.</p>
            @if (! empty($data['headings']['aims']) || ! empty($data['headings']['plan']))
                <p class="mt-1">Aims read from: {{ implode(', ', $data['headings']['aims'] ?? []) ?: 'nothing found' }}. Plan read from: {{ implode(', ', $data['headings']['plan'] ?? []) ?: 'nothing found' }}.</p>
            @endif
        </section>
    </div>
</x-app-layout>
