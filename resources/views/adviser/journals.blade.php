<x-app-layout>
    <x-slot name="title">Journals</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Adviser</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>
        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Progress journals</h1>
                <p class="mt-space-xs font-body-md text-body-md text-secondary">Each member's weekly entries (D19). Acknowledging an entry locks it so it can no longer be changed.</p>
            </div>
            <span @class(['self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold', 'bg-amber-100 text-amber-900' => $pendingTotal > 0, 'bg-emerald-100 text-emerald-800' => $pendingTotal === 0])>{{ $pendingTotal > 0 ? $pendingTotal.' to acknowledge' : 'All acknowledged' }}</span>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        <div class="mt-space-lg flex flex-wrap items-center gap-space-md border-b border-outline-variant/40 pb-space-sm">
            <form method="GET" class="flex flex-wrap items-center gap-space-md">
                <select name="team" aria-label="Team" onchange="this.form.submit()" class="cursor-pointer border-0 bg-transparent py-1 pl-0 pr-6 font-label-md text-label-md text-secondary focus:outline-none focus:ring-0">
                    <option value="">All my teams</option>
                    @foreach ($teams as $t)<option value="{{ $t->id }}" @selected($selected?->id === $t->id)>{{ $t->alias }}</option>@endforeach
                </select>
                <label class="flex items-center gap-1.5 font-label-md text-label-md text-secondary"><input type="checkbox" name="pending" value="1" @checked($pending) onchange="this.form.submit()" class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-0">Only to acknowledge</label>
            </form>
        </div>

        @if ($entries->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">{{ $teams->isEmpty() ? 'You are not the adviser of any team yet.' : ($pending ? 'Nothing to acknowledge.' : 'No journal entries yet.') }}</p>
        @else
            <ul class="divide-y divide-outline-variant/40">
                @foreach ($entries as $e)
                    <li class="py-space-md">
                        <div class="flex items-center justify-between gap-space-sm">
                            <div>
                                <span class="font-label-md text-label-md font-semibold text-on-surface">{{ $e->member->user->name }}</span>
                                <span class="font-body-sm text-body-sm text-secondary"> · Team {{ $e->member->team->alias }} · {{ $e->member->role->label() }}</span>
                            </div>
                            <span class="font-data-tabular text-data-tabular text-secondary">Week of {{ $e->week_of->format('M j, Y') }} · {{ rtrim(rtrim(number_format($e->hours, 1), '0'), '.') }} h</span>
                        </div>
                        <div class="rich-text mt-space-xs">{{ \App\Support\Markdown::html($e->body) }}</div>
                        <div class="mt-space-xs">
                            @if ($e->isLocked())
                                <span class="font-label-md text-label-md text-emerald-700">Acknowledged {{ $e->adviser_ack_at->diffForHumans() }}</span>
                            @else
                                <form method="POST" action="{{ route('journals.acknowledge', $e) }}">@csrf<button class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high">Acknowledge</button></form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-app-layout>
