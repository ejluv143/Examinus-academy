<x-app-layout>
    <x-slot name="title">Audit log</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Audit <span class="text-primary">log</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Every recorded change on the system. Entries can be read but never edited or removed.</p>

        <form method="GET" class="mt-space-lg flex flex-wrap items-end gap-space-sm">
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Area
                <select name="type" class="rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="">All</option>
                    @foreach ($types as $t)<option value="{{ $t }}" @selected($type === $t)>{{ $t }}</option>@endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Person
                <select name="actor" class="rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="">Anyone</option>
                    @foreach ($actors as $a)<option value="{{ $a->id }}" @selected((string) $actor === (string) $a->id)>{{ $a->name }}</option>@endforeach
                </select>
            </label>
            <button class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface hover:bg-on-surface">Filter</button>
        </form>

        {{-- The log scrolls inside its own box, so the filters and the page links stay in view. --}}
        <ul tabindex="0" role="region" aria-label="Audit log entries" class="mt-space-lg max-h-[62vh] divide-y divide-outline-variant/40 overflow-y-auto overscroll-contain border-y border-outline-variant/40 pr-2 [scrollbar-width:thin] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            @forelse ($events as $e)
                <li class="py-space-sm">
                    <div class="font-body-md text-body-md text-on-surface"><strong>{{ $e->actor?->name ?? 'System' }}</strong> {{ \App\Support\EventLabels::for($e) }}@if ($e->impersonator) <span class="rounded-full bg-amber-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-amber-900">seen by {{ $e->impersonator->name }}, who was viewing as them</span>@endif</div>
                    <div class="font-body-sm text-body-sm text-secondary">{{ $e->created_at->format('M j, Y g:i A') }} · <span class="font-data-tabular text-data-tabular">{{ $e->type }}</span> · {{ class_basename($e->subject_type) }} #{{ $e->subject_id }}</div>
                    @if ($e->before || $e->after)
                        <div class="mt-1 font-data-tabular text-data-tabular text-secondary">{{ $e->before ? json_encode($e->before) : '' }}{{ $e->before && $e->after ? ' → ' : '' }}{{ $e->after ? json_encode($e->after) : '' }}</div>
                    @endif
                </li>
            @empty
                <li class="py-space-md font-body-md text-body-md text-secondary">No entries match.</li>
            @endforelse
        </ul>

        <div class="mt-space-lg">{{ $events->links() }}</div>
    </div>
</x-app-layout>
