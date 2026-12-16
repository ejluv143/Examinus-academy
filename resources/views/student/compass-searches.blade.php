<x-app-layout>
    <x-slot name="title">Your searches · Research Compass</x-slot>

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center justify-between gap-space-sm">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.18em] text-primary">Research Compass</div>
                <h1 class="font-heading text-[30px] font-semibold tracking-tight text-on-surface">Your searches</h1>
            </div>
            <a href="{{ route('student.assistant.show', 'compass') }}" class="inline-flex items-center gap-1 rounded-full bg-primary px-5 py-2 font-label-md text-label-md font-semibold text-on-primary shadow-md transition hover:opacity-90"><span class="material-symbols-outlined text-[18px]">add</span>New search</a>
        </div>
        @if (session('status'))<div class="mt-space-md rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        <div class="mt-space-lg space-y-space-sm">
            @forelse ($searches as $s)
                <a href="{{ route('student.compass.searches.show', $s) }}" class="flex items-center justify-between gap-space-md rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="min-w-0">
                        <div class="truncate font-label-md text-[16px] font-semibold text-on-surface">{{ $s->query }}</div>
                        <div class="font-body-sm text-body-sm text-secondary">{{ $s->mode === 'claim' ? 'Claim check' : 'Topic search' }} · {{ number_format($s->total) }} {{ $s->mode === 'claim' ? 'papers' : 'match' }} · {{ $s->created_at->timezone(config('academy.timezone'))->format('j M Y') }}</div>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-secondary">chevron_right</span>
                </a>
            @empty
                <div class="rounded-3xl bg-surface-container-low p-space-lg text-center font-body-md text-body-md text-secondary">No searches yet. Your searches are saved here so you can come back to them.</div>
            @endforelse
        </div>
        <div class="mt-space-md">{{ $searches->links() }}</div>
    </div>
</x-app-layout>
