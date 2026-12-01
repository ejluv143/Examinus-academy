<x-app-layout>
    <x-slot name="title">Form Reviews</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Form Reviews</h1>
        <p class="mt-space-xs max-w-3xl font-body-md text-body-md text-secondary">The test and research forms your teams have shared. Open one, test the system against what the team recorded, score it, then approve it or return it with remarks.</p>

        @if (session('status'))<div role="status" class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        @if ($instruments->isEmpty())
            <p class="mt-space-lg rounded-xl bg-surface-container-low px-space-lg py-space-xl text-center font-body-md text-body-md text-secondary">Nothing to review yet. A form appears here when one of your teams shares it with you.</p>
        @else
            <ul class="mt-space-lg divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
                @foreach ($instruments as $i)
                    @php($r = $i->review)
                    <li>
                        <a href="{{ route('instrument-reviews.show', $i) }}" class="flex flex-col justify-between gap-space-xs p-space-md hover:bg-surface-container-low md:flex-row md:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $i->title }}</span>
                                    <span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm text-secondary">{{ $i->typeLabel() }}</span>
                                </div>
                                <div class="font-body-sm text-body-sm text-secondary">Team {{ $i->team->alias }}@if ($i->team->project?->title) · {{ $i->team->project->title }}@endif · shared {{ $i->finalized_at?->diffForHumans() }}</div>
                            </div>
                            <div class="flex items-center gap-space-sm">
                                @if ($r?->total !== null)<span class="font-label-md text-label-md font-semibold text-on-surface">{{ rtrim(rtrim(number_format($r->total, 2), '0'), '.') }} / 100</span>@endif
                                <span class="rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold {{ $r?->isApproved() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $r ? $r->label() : 'Needs your review' }}</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-app-layout>
