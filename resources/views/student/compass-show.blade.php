<x-app-layout>
    <x-slot name="title">{{ $search->query }} · Research Compass</x-slot>

    @php
        $claim = $search->mode === 'claim';
        $found = $data['found'] ?? count($data['papers'] ?? []);
        $link = fn ($t) => route('student.compass.searches.show', ['search' => $search, 'tab' => $t]);
        $count = ['papers' => $found, 'topics' => count($data['topics'] ?? []), 'future' => collect($data['papers'] ?? [])->filter(fn ($p) => ! empty($p['future_quotes']))->count()];
        $icons = ['summary' => 'explore', 'papers' => 'menu_book', 'topics' => 'account_tree', 'future' => 'edit_note', 'graph' => 'hub', 'authors' => 'groups', 'years' => 'bar_chart', 'keywords' => 'sell'];
        $newest = collect($data['papers'] ?? [])->max('year');
    @endphp
    <style>
        .cs-rise { opacity: 0; transform: translateY(10px); animation: cs-rise .5s cubic-bezier(.2, .7, .2, 1) forwards; animation-delay: calc(var(--i, 0) * 70ms); }
        @keyframes cs-rise { to { opacity: 1; transform: none; } }
        .cs-select { appearance: none; -webkit-appearance: none; background-image: none !important; border: 0 !important; box-shadow: none !important; outline: none !important; }
        .cs-select:focus { box-shadow: none !important; }
        @media (prefers-reduced-motion: reduce) { .cs-rise { animation: none; opacity: 1; transform: none; } }
    </style>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-lg">
        {{-- Header: the search as a banner, its numbers as pills --}}
        <header class="relative overflow-hidden rounded-[28px] px-space-lg pb-space-lg pt-space-md text-on-primary" style="background: linear-gradient(135deg, var(--color-primary), var(--color-primary-container))">
            <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/4 h-48 w-48 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-space-sm">
                <a href="{{ route('student.compass.searches.index') }}" class="inline-flex items-center gap-1 rounded-full bg-white/15 py-1 pl-2 pr-3 font-label-sm text-label-sm font-semibold transition hover:bg-white/25"><span class="material-symbols-outlined text-[16px]">arrow_back</span>Your searches</a>
                <div class="flex items-center gap-space-xs">
                    <form method="POST" action="{{ route('student.compass.searches.destroy', $search) }}" onsubmit="return confirm('Remove this search?')">@csrf @method('DELETE')<button class="rounded-full bg-white/15 px-4 py-1.5 font-label-md text-label-md font-semibold transition hover:bg-white/25">Remove</button></form>
                    <a href="{{ route('student.assistant.show', 'compass') }}" class="inline-flex items-center gap-1 rounded-full bg-white px-4 py-1.5 font-label-md text-label-md font-semibold shadow-md transition hover:brightness-95" style="color: var(--color-primary)"><span class="material-symbols-outlined text-[18px]">add</span>New search</a>
                </div>
            </div>
            <div class="relative mt-space-md font-label-sm text-label-sm uppercase tracking-[0.2em] text-on-primary/70">{{ $claim ? 'Claim check' : 'Topic search' }}</div>
            <h1 class="relative mt-1 max-w-4xl font-heading text-[36px] font-semibold leading-[1.1] tracking-tight">{{ $search->query }}</h1>
            <div class="relative mt-space-md flex flex-wrap gap-2 font-label-md text-label-md">
                <span class="rounded-full bg-white/15 px-3 py-1 font-semibold">{{ number_format($search->total) }} {{ $claim ? 'papers discuss this' : 'match this search' }}</span>
                @if (! $claim)
                    <span class="rounded-full bg-white/15 px-3 py-1">{{ $found }} found</span>
                    <span class="rounded-full bg-white/15 px-3 py-1">{{ $count['topics'] }} {{ \Illuminate\Support\Str::plural('topic', $count['topics']) }}</span>
                @endif
                <span class="rounded-full bg-white/15 px-3 py-1">{{ $search->created_at->timezone(config('academy.timezone'))->format('j M Y') }}</span>
            </div>
        </header>

        @if ($claim)
            <p class="mt-space-lg font-body-md text-body-md text-secondary">These are papers to read. They do not say whether the claim is true; read them and decide.</p>
            <div class="mt-space-md grid grid-cols-1 gap-space-sm md:grid-cols-2">
                @forelse ($data['papers'] ?? [] as $p)
                    <div class="cs-rise" style="--i: {{ $loop->index }}">@include('student._compass-paper', ['p' => $p, 'why' => null])</div>
                @empty
                    <p class="font-body-md text-body-md text-secondary">No papers came back. Try fewer or more common words.</p>
                @endforelse
            </div>
        @elseif (! $data)
            <p class="mt-space-lg font-body-md text-body-md text-secondary">This search was removed.</p>
        @else
            {{-- Tabs: a floating pill bar that stays in view while you read --}}
            <nav aria-label="Results" class="sticky top-2 z-20 mt-space-md overflow-x-auto rounded-full bg-surface-container-lowest/90 p-1.5 shadow-md ring-1 ring-outline-variant/40 backdrop-blur [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <div class="flex flex-nowrap gap-1">
                    @foreach ($tabs as $key => $label)
                        <a href="{{ $link($key) }}" @if ($tab === $key) aria-current="page" @endif class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 font-label-md text-label-md transition {{ $tab === $key ? 'bg-primary font-semibold text-on-primary shadow' : 'text-secondary hover:bg-surface-container hover:text-on-surface' }}"><span class="material-symbols-outlined text-[18px]" @if ($tab === $key) style="font-variation-settings: 'FILL' 1" @endif>{{ $icons[$key] }}</span>{{ $label }}@isset($count[$key])<span class="rounded-full px-1.5 font-label-sm text-[11px] {{ $tab === $key ? 'bg-white/25' : 'bg-surface-container' }}">{{ $count[$key] }}</span>@endisset</a>
                    @endforeach
                </div>
            </nav>

            <div class="mt-space-lg">
                @switch($tab)
                    @case('summary') @include('student._compass-summary') @break
                    @case('papers') @include('student._compass-papers') @break
                    @case('topics') @include('student._compass-topics') @break
                    @case('future') @include('student._compass-future') @break
                    @case('graph') @include('student._compass-graph') @break
                    @case('authors') @include('student._compass-authors') @break
                    @case('years') @include('student._compass-years') @break
                    @case('keywords') @include('student._compass-keywords') @break
                @endswitch
            </div>
        @endif

        <p class="mt-space-xl font-body-sm text-body-sm text-outline">Papers come from OpenAlex. Only the text you typed was sent there.</p>
    </div>
</x-app-layout>
