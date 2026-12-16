<x-app-layout>
    <x-slot name="title">Research Compass</x-slot>

    {{-- Colors that matter (the button, the glow) are inline styles so they show whether or not the CSS was rebuilt. --}}
    <style>
        .cp-needle { transform-origin: 100px 100px; animation: cp-sway 6s ease-in-out infinite; }
        .cp-busy .cp-needle { animation: cp-spin 1.1s linear infinite; }
        @keyframes cp-sway { 0%, 100% { transform: rotate(38deg); } 50% { transform: rotate(52deg); } }
        @keyframes cp-spin { to { transform: rotate(398deg); } }
        .cp-rise { opacity: 0; transform: translateY(10px); animation: cp-rise .5s ease forwards; animation-delay: calc(var(--i, 0) * 90ms); }
        @keyframes cp-rise { to { opacity: 1; transform: none; } }
        .cp-way::before { content: ''; position: absolute; left: 19px; top: 40px; bottom: -14px; border-left: 2px dashed color-mix(in srgb, var(--color-primary) 35%, transparent); }
        .cp-way:last-child::before { display: none; }
        @media (prefers-reduced-motion: reduce) { .cp-needle, .cp-busy .cp-needle, .cp-rise { animation: none; opacity: 1; transform: none; } .cp-needle { transform: rotate(45deg); } }
    </style>

    @php
        $mode = old('mode', request()->query('mode') === 'claim' ? 'claim' : 'topic');
        $examples = ['leadership and team performance in remote work', 'social media usage and student academic performance', 'effects of sleep on exam results'];
        $accent = 'var(--color-primary)'; $accent2 = 'var(--color-primary-container)';
    @endphp
    <div class="relative overflow-hidden" x-data="{ mode: '{{ $mode }}', q: @js(old('q', '')), busy: false }" :class="busy && 'cp-busy'">
        <div class="pointer-events-none absolute -right-24 -top-24 h-[28rem] w-[28rem] rounded-full" style="background: radial-gradient(closest-side, color-mix(in srgb, var(--color-primary) 18%, transparent), transparent)"></div>
        <div class="pointer-events-none absolute -left-32 top-64 h-[26rem] w-[26rem] rounded-full" style="background: radial-gradient(closest-side, color-mix(in srgb, var(--color-primary-container) 16%, transparent), transparent)"></div>

        <div class="relative mx-auto w-full max-w-5xl px-space-lg py-space-xl">
            {{-- Hero: the question on the left, a compass whose needle searches while you wait --}}
            <div class="flex flex-col-reverse items-start justify-between gap-space-lg md:flex-row md:items-center">
                <div class="max-w-xl">
                    <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-[0.18em]" style="background: color-mix(in srgb, var(--color-primary) 10%, transparent); color: {{ $accent }}"><span class="h-1.5 w-1.5 rounded-full" style="background: {{ $accent }}"></span>Research Compass</div>
                    <h1 class="mt-space-sm font-heading text-[42px] font-semibold leading-[1.08] tracking-tight text-on-surface">Find your <span style="background: linear-gradient(90deg, {{ $accent2 }}, {{ $accent }}); -webkit-background-clip: text; background-clip: text; color: transparent">bearings</span> before you write a word</h1>
                    <p class="mt-space-sm font-body-lg text-body-lg text-secondary">Type a topic. One search maps what the papers are mainly about, up to three to read first, and questions to think about.</p>
                </div>
                <svg viewBox="0 0 200 200" class="h-40 w-40 shrink-0 md:h-52 md:w-52" aria-hidden="true">
                    <defs><linearGradient id="cpg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" style="stop-color: {{ $accent2 }}"/><stop offset="1" style="stop-color: {{ $accent }}"/></linearGradient></defs>
                    <circle cx="100" cy="100" r="92" fill="none" stroke="url(#cpg)" stroke-width="2"/>
                    <circle cx="100" cy="100" r="76" fill="none" stroke="currentColor" stroke-opacity=".15" stroke-dasharray="2 6"/>
                    @foreach (range(0, 11) as $i)<line x1="100" y1="12" x2="100" y2="{{ $i % 3 === 0 ? 24 : 18 }}" stroke="currentColor" stroke-opacity="{{ $i % 3 === 0 ? .6 : .25 }}" stroke-width="2" transform="rotate({{ $i * 30 }} 100 100)"/>@endforeach
                    <g class="cp-needle"><polygon points="100,28 111,100 100,92 89,100" style="fill: {{ $accent }}"/><polygon points="100,172 111,100 100,108 89,100" fill="currentColor" fill-opacity=".3"/></g>
                    <circle cx="100" cy="100" r="6" fill="url(#cpg)"/>
                </svg>
            </div>

            <form method="POST" action="{{ route('student.compass.search') }}" @submit="busy = true" class="mt-space-lg rounded-[28px] p-[2px]" style="background: linear-gradient(135deg, color-mix(in srgb, var(--color-primary-container) 55%, transparent), color-mix(in srgb, var(--color-primary) 55%, transparent))">
                @csrf
                <input type="hidden" name="mode" :value="mode">
                <div class="rounded-[26px] bg-surface-container-lowest p-space-lg">
                    {{-- A sliding switch between the two ways to ask --}}
                    <div class="relative inline-grid grid-cols-2 rounded-full bg-surface-container p-1" role="tablist">
                        <span class="absolute inset-y-1 w-1/2 rounded-full bg-surface-container-lowest shadow transition-transform duration-300" :class="mode === 'claim' && 'translate-x-full'" style="left: .25rem; width: calc(50% - .25rem)"></span>
                        <button type="button" role="tab" @click="mode = 'topic'" :aria-selected="mode === 'topic'" :class="mode === 'topic' ? 'text-on-surface' : 'text-secondary'" class="relative inline-flex items-center justify-center gap-2 rounded-full px-5 py-2 font-label-md text-label-md font-semibold transition"><span class="material-symbols-outlined text-[18px]">explore</span>Explore a topic</button>
                        <button type="button" role="tab" @click="mode = 'claim'" :aria-selected="mode === 'claim'" :class="mode === 'claim' ? 'text-on-surface' : 'text-secondary'" class="relative inline-flex items-center justify-center gap-2 rounded-full px-5 py-2 font-label-md text-label-md font-semibold transition"><span class="material-symbols-outlined text-[18px]">my_location</span>Check a claim</button>
                    </div>
                    <textarea name="q" x-model="q" rows="3" maxlength="300" required :placeholder="mode === 'topic' ? 'For example: social media use and student grades' : 'For example: students who sleep less get lower grades'" class="mt-space-md w-full resize-none border-0 bg-transparent p-0 font-heading text-[20px] leading-snug text-on-surface placeholder:text-outline focus:ring-0"></textarea>
                    @error('q')<p role="alert" class="mt-space-xs font-body-sm text-body-sm text-error">{{ $message }}</p>@enderror
                    <div class="mt-space-md flex flex-wrap items-center justify-between gap-space-sm">
                        {{-- How much of today's free searches is used, as a percentage (never the count) --}}
                        @foreach (['topic' => 'topic searches', 'claim' => 'claim checks'] as $m => $name)
                            <div x-show="mode === '{{ $m }}'" @if ($m !== 'topic') x-cloak @endif class="min-w-[14rem]" role="group" aria-label="Free {{ $name }} used today">
                                <div class="flex items-baseline justify-between gap-3 font-body-sm text-body-sm"><span class="text-secondary">Free {{ $name }} today</span><span class="font-semibold {{ $used[$m] >= 100 ? 'text-error' : 'text-on-surface' }}">{{ $used[$m] }}% used</span></div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-surface-container" role="progressbar" aria-valuenow="{{ $used[$m] }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full transition-all" style="width: {{ $used[$m] }}%; background: {{ $used[$m] >= 100 ? 'var(--color-error)' : $accent }}"></div></div>
                                <p class="mt-1 font-body-sm text-[12px] text-outline">{{ $used[$m] >= 100 ? 'All used. Resets at midnight.' : 'Resets at midnight.' }}</p>
                            </div>
                        @endforeach
                        <button :disabled="busy || q.trim().length < 5" class="inline-flex items-center gap-2 rounded-full px-6 py-3 font-label-md text-label-md font-semibold shadow-lg transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50" style="background: linear-gradient(135deg, {{ $accent }}, {{ $accent2 }}); color: #fff">
                            <span x-text="busy ? 'Searching the papers…' : 'Show me the research'">Show me the research</span><span class="material-symbols-outlined text-[18px]" x-show="! busy">arrow_forward</span>
                        </button>
                    </div>
                </div>
            </form>

            @if ($recent->isNotEmpty())
                <div class="mt-space-lg">
                    <div class="flex items-baseline justify-between"><p class="font-label-md text-label-md font-semibold text-on-surface">Your recent searches</p><a href="{{ route('student.compass.searches.index') }}" class="font-label-md text-label-md font-semibold text-primary">See all →</a></div>
                    <div class="mt-space-xs flex flex-wrap gap-space-xs">
                        @foreach ($recent as $r)<a href="{{ route('student.compass.searches.show', $r) }}" class="inline-flex max-w-full items-center gap-1.5 truncate rounded-full bg-surface-container-lowest px-4 py-2 font-label-md text-label-md text-on-surface ring-1 ring-outline-variant/60 transition hover:-translate-y-0.5 hover:shadow-md"><span class="material-symbols-outlined text-[16px] text-secondary">history</span><span class="truncate">{{ $r->query }}</span></a>@endforeach
                    </div>
                </div>
            @endif

            <div class="mt-space-lg">
                <p class="font-label-md text-label-md font-semibold text-on-surface">Not sure what to type? Try one</p>
                <div class="mt-space-xs flex flex-wrap gap-space-xs">
                    @foreach ($examples as $ex)
                        <button type="button" @click="mode = 'topic'; q = @js($ex)" class="group inline-flex items-center gap-1.5 rounded-full bg-surface-container-lowest px-4 py-2 font-label-md text-label-md text-on-surface ring-1 ring-outline-variant/60 transition hover:-translate-y-0.5 hover:shadow-md">{{ $ex }}<span class="material-symbols-outlined text-[16px] opacity-50 transition group-hover:opacity-100" style="color: {{ $accent }}">north_east</span></button>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
