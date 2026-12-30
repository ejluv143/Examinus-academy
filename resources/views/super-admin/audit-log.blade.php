<x-app-layout>
    <x-slot name="title">Audit log</x-slot>

    @php
        $timezone = config('academy.timezone');
        $areas = ['user' => 'Accounts', 'journal' => 'Adviser journal', 'peer' => 'Peer evaluation', 'system' => 'System checks'];
        $areaLabel = fn (string $area) => $areas[$area] ?? Str::headline(Str::plural($area));
        $value = fn ($v) => match (true) {
            is_bool($v) => $v ? 'yes' : 'no',
            $v === null || $v === '' || $v === [] => 'nothing',
            is_array($v) => array_is_list($v) && ! collect($v)->contains(fn ($x) => is_array($x)) ? implode(', ', $v) : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $v,
        };
        $select = 'w-full rounded-lg border-0 bg-board-seat py-2 pl-space-md pr-10 font-body-md text-body-md text-white focus:outline-none focus:ring-2 focus:ring-white';
        $days = $events->getCollection()->groupBy(fn ($e) => $e->created_at->timezone($timezone)->toDateString());
    @endphp

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Audit log</h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Every recorded change on the system. Nobody can edit or remove an entry.</p>

        <form method="GET" class="mt-space-lg flex flex-col gap-space-sm rounded-2xl bg-board p-space-md text-on-board sm:flex-row sm:items-center">
            <p class="flex-1 font-body-md text-body-md"><span class="font-heading text-[22px] font-semibold tabular-nums text-white">{{ number_format($events->total()) }}</span> {{ Str::plural('entry', $events->total()) }}</p>
            <label class="sm:w-52"><span class="sr-only">Area</span>
                <select name="type" class="{{ $select }}"><option value="">Every area</option>@foreach ($types as $t)<option value="{{ $t }}" @selected($type === $t)>{{ $areaLabel($t) }}</option>@endforeach</select>
            </label>
            <label class="sm:w-52"><span class="sr-only">Person</span>
                <select name="actor" class="{{ $select }}"><option value="">Anyone</option>@foreach ($actors as $a)<option value="{{ $a->id }}" @selected((string) $actor === (string) $a->id)>{{ $a->name }}</option>@endforeach</select>
            </label>
            <button class="rounded-lg bg-on-board px-space-lg py-2 font-label-md text-label-md font-medium text-board hover:opacity-90">Filter</button>
            @if ($type !== '' || $actor)<a href="{{ route('super-admin.audit.index') }}" class="rounded px-space-sm py-2 text-center font-label-md text-label-md hover:underline">Clear</a>@endif
        </form>

        {{-- The log scrolls inside its own box, so the filters and the page links stay in view. --}}
        <div tabindex="0" role="region" aria-label="Audit log entries" class="relative mt-space-md max-h-[62vh] overflow-y-auto overscroll-contain pr-2 [scrollbar-width:thin] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            @forelse ($days as $date => $entries)
                <section>
                    <h2 class="sticky top-0 z-10 bg-surface py-space-sm font-title-md text-[15px] font-semibold text-on-surface">{{ \Illuminate\Support\Carbon::parse($date)->format('l, F j, Y') }}</h2>
                    <ol class="divide-y divide-outline-variant/40">
                        @foreach ($entries as $e)
                            @php($fields = collect($e->before)->merge($e->after)->keys()->reject(fn ($f) => str_ends_with($f, '_id'))->all())
                            <li class="flex gap-space-md py-space-sm">
                                <time datetime="{{ $e->created_at->toIso8601String() }}" class="w-16 shrink-0 pt-px text-right font-body-sm text-body-sm tabular-nums text-secondary">{{ $e->created_at->timezone($timezone)->format('g:i A') }}</time>
                                <div class="min-w-0 flex-1">
                                    <p class="font-body-md text-body-md text-on-surface"><strong class="font-semibold">{{ $e->actor?->name ?? 'System' }}</strong> {{ \App\Support\EventLabels::for($e) }}@if ($e->impersonator) <span class="rounded bg-amber-100 px-2 py-0.5 font-body-sm text-body-sm font-medium text-amber-900">seen by {{ $e->impersonator->name }}, who was viewing as them</span>@endif</p>
                                    @if ($fields)
                                        <dl class="mt-0.5 flex flex-wrap gap-x-space-md font-body-sm text-body-sm text-secondary">
                                            @foreach ($fields as $f)
                                                @php([$had, $has] = [array_key_exists($f, $e->before ?? []), array_key_exists($f, $e->after ?? [])])
                                                <div class="min-w-0 break-words"><dt class="inline">{{ Str::ucfirst(str_replace(['_', '.'], ' ', $f)) }}:</dt> <dd class="inline text-on-surface">@if ($had && $has && $e->before[$f] !== $e->after[$f]){{ $value($e->before[$f]) }} to {{ $value($e->after[$f]) }}@elseif ($has){{ $value($e->after[$f]) }}@else{{ 'was '.$value($e->before[$f]) }}@endif</dd></div>
                                            @endforeach
                                        </dl>
                                    @endif
                                </div>
                                <span class="hidden shrink-0 text-right font-body-sm text-body-sm text-secondary md:block" title="{{ $e->type }}">{{ Str::headline(class_basename($e->subject_type)) }} #{{ $e->subject_id }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @empty
                <p class="py-space-xl text-center font-body-md text-body-md text-secondary">No entries match. Try another area or person.</p>
            @endforelse
        </div>

        <div class="mt-space-lg">{{ $events->links() }}</div>
    </div>
</x-app-layout>
