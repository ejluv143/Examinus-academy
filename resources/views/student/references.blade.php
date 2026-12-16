<x-app-layout>
    <x-slot name="title">Reference Watch</x-slot>

    @php
        $kinds = ['retracted' => ['Retracted', 'var(--color-error)', 'gpp_bad', 'The journal or its publisher withdrew this paper. Do not cite it as evidence.'], 'concern' => ['Expression of concern', '#b7791f', 'report', 'The publisher has raised a concern about this paper. Read the notice before you rely on it.'], 'corrected' => ['Corrected', '#b7791f', 'edit_note', 'A correction was published. Check whether it changes what you use from this paper.']];
        $total = $watched->count();
    @endphp
    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute -right-24 -top-24 h-[26rem] w-[26rem] rounded-full" style="background: radial-gradient(closest-side, color-mix(in srgb, var(--color-primary) 16%, transparent), transparent)"></div>
        <div class="relative mx-auto w-full max-w-4xl px-space-lg py-space-xl">
            <div class="flex flex-wrap items-start justify-between gap-space-sm">
                <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-[0.18em]" style="background: color-mix(in srgb, var(--color-primary) 10%, transparent); color: var(--color-primary)"><span class="material-symbols-outlined text-[16px]">visibility</span>Reference Watch</div>
                <form method="POST" action="{{ route('student.references.settings') }}" x-data>@csrf
                    <input type="hidden" name="email" value="0">
                    <label class="flex cursor-pointer items-center gap-2 font-label-md text-label-md text-on-surface"><input type="checkbox" name="email" value="1" @checked(auth()->user()->reference_watch_email) @change="$el.form.submit()" class="peer sr-only"><span class="relative h-6 w-11 rounded-full bg-surface-container-high transition peer-checked:bg-primary after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>Email me when sources change</label>
                </form>
            </div>
            <h1 class="mt-space-sm max-w-3xl font-heading text-[42px] font-semibold leading-[1.08] tracking-tight text-on-surface">Your sources, <span style="background: linear-gradient(90deg, var(--color-primary-container), var(--color-primary)); -webkit-background-clip: text; background-clip: text; color: transparent">re-checked every week.</span></h1>
            <p class="mt-space-sm max-w-2xl font-body-lg text-body-lg text-secondary">If one is retracted, corrected or flagged, you find out here.</p>

            <div class="mt-space-md flex flex-wrap gap-2 font-label-md text-label-md">
                <span class="rounded-full bg-surface-container px-3 py-1 font-semibold text-on-surface">{{ $total }} {{ \Illuminate\Support\Str::plural('paper', $total) }}</span>
                <span class="rounded-full bg-surface-container px-3 py-1 text-secondary">{{ $fromLists }} from your reference lists</span>
                <span class="rounded-full bg-surface-container px-3 py-1 text-secondary">{{ $fromSaved }} saved from searches</span>
                <span class="rounded-full px-3 py-1 font-semibold" style="background: color-mix(in srgb, {{ $counts['active'] ? 'var(--color-error)' : 'var(--color-primary)' }} 12%, transparent); color: {{ $counts['active'] ? 'var(--color-error)' : 'var(--color-primary)' }}">{{ $counts['active'] }} need attention</span>
            </div>

            @if (session('status'))<div class="mt-space-md rounded-xl bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

            <div class="mt-space-lg flex flex-wrap items-center justify-between gap-space-sm border-b border-outline-variant/40">
                <nav class="flex gap-space-md font-label-md text-label-md">
                    @foreach (['active' => 'Active', 'dismissed' => 'Dismissed'] as $k => $l)
                        <a href="{{ route('student.assistant.show', ['tool' => 'references', 'tab' => $k]) }}" @if ($tab === $k) aria-current="page" @endif class="-mb-px border-b-2 px-1 pb-2 transition {{ $tab === $k ? 'border-primary font-semibold text-on-surface' : 'border-transparent text-secondary hover:text-on-surface' }}">{{ $l }}@if ($counts[$k]) <span class="ml-1 rounded-full bg-surface-container px-1.5 text-[11px]">{{ $counts[$k] }}</span>@endif</a>
                    @endforeach
                </nav>
                <form method="POST" action="{{ route('student.references.run') }}" class="pb-2">@csrf
                    <button @disabled(! $canCheck) class="inline-flex items-center gap-1 rounded-full px-4 py-1.5 font-label-md text-label-md font-semibold ring-1 ring-outline-variant/70 transition hover:bg-surface-container disabled:opacity-50"><span class="material-symbols-outlined text-[16px]">refresh</span>Check now</button>
                </form>
            </div>
            <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $checkedAt ? 'Last checked '.$checkedAt->timezone(config('academy.timezone'))->diffForHumans().'.' : 'Not checked yet.' }} It also runs by itself once a week.</p>

            <div class="mt-space-md space-y-space-sm">
                @forelse ($alerts as $a)
                    @php [$label, $color, $icon, $help] = $kinds[$a->kind]; @endphp
                    <article class="rounded-3xl bg-surface-container-lowest p-space-md shadow-sm ring-1 ring-outline-variant/40" style="border-left: 5px solid {{ $color }}">
                        <div class="flex items-start gap-space-sm">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl text-white" style="background: {{ $color }}"><span class="material-symbols-outlined text-[22px]">{{ $icon }}</span></span>
                            <div class="min-w-0 flex-1">
                                <div class="font-label-md text-label-md font-semibold" style="color: {{ $color }}">{{ $label }}</div>
                                <h2 class="font-heading text-[18px] font-medium leading-snug text-on-surface">{{ $a->title }}</h2>
                                <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $a->detail }} {{ $help }}</p>
                                <div class="mt-space-sm flex flex-wrap items-center gap-space-sm">
                                    @if ($a->url)<a href="{{ $a->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary underline underline-offset-4">Open the paper<span class="material-symbols-outlined text-[16px]">open_in_new</span></a>@endif
                                    <form method="POST" action="{{ route('student.references.dismiss', $a) }}">@csrf @method('PATCH')@if ($tab === 'dismissed')<input type="hidden" name="undo" value="1">@endif<button class="font-label-md text-label-md font-semibold text-on-surface underline underline-offset-4">{{ $tab === 'dismissed' ? 'Bring it back' : 'I have dealt with this' }}</button></form>
                                    <span class="font-body-sm text-body-sm text-outline">Found {{ $a->created_at->timezone(config('academy.timezone'))->format('j M Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-3xl p-space-lg" style="background: color-mix(in srgb, var(--color-primary) 6%, transparent)">
                        <div class="flex items-start gap-space-sm"><span class="material-symbols-outlined text-[26px]" style="color: var(--color-primary)">{{ $tab === 'active' ? 'verified_user' : 'inbox' }}</span>
                            <p class="font-body-md text-body-md text-on-surface">
                                @if ($tab === 'dismissed') Nothing dismissed.
                                @elseif ($total === 0) You are not watching any sources yet. Save papers from <a href="{{ route('student.assistant.show', 'compass') }}" class="font-semibold underline underline-offset-4">Research Compass</a> or run a <a href="{{ route('student.assistant.show', 'citations') }}" class="font-semibold underline underline-offset-4">Citation Check</a>; they are watched from then on.
                                @else No alerts right now. Reference Watch checks your sources weekly. When something changes, you will see it here. @endif
                            </p></div>
                    </div>
                @endforelse
            </div>

            @if ($total)
                <details class="mt-space-lg rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                    <summary class="cursor-pointer font-label-md text-label-md font-semibold text-on-surface">The {{ $total }} {{ \Illuminate\Support\Str::plural('paper', $total) }} being watched</summary>
                    <ul class="mt-space-sm divide-y divide-outline-variant/30">
                        @foreach ($watched as $w)<li class="flex items-start justify-between gap-space-sm py-2 font-body-sm text-body-sm"><span class="min-w-0 text-on-surface">{{ $w['title'] }}</span><span class="shrink-0 rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm text-secondary">{{ $w['source'] === 'list' ? 'Reference list' : 'Saved' }}</span></li>@endforeach
                    </ul>
                </details>
            @endif

            <p class="mt-space-lg font-body-sm text-body-sm text-secondary">Retractions come from OpenAlex. Corrections, expressions of concern and retractions with a DOI come from Crossref, which includes Retraction Watch data. A paper without a DOI is checked for retraction only. Only the papers' IDs are sent, never who you are.</p>
        </div>
    </div>
</x-app-layout>
