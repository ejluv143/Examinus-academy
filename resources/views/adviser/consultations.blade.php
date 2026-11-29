<x-app-layout>
    <x-slot name="title">Consultations</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Adviser</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $month->format('F Y') }}</span>
        </div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Consultations</h1>
        <p class="mt-space-xs font-body-md text-body-md text-secondary">Log each meeting with a team. The guidelines ask for at least {{ $required }} a month.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @if ($teams->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">You are not the adviser of any team yet.</p>
        @endif

        <div class="mt-space-lg divide-y divide-outline-variant/40 border-y border-outline-variant/40">
            @foreach ($teams as $t)
                @php $n = $counts[$t->id]; $p = $t->project; @endphp
                <section x-data="{ open: {{ $focus === $t->id ? 'true' : 'false' }} }" class="py-space-md">
                    <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-center">
                        <div>
                            <div class="font-title-md text-[15px] font-semibold text-on-surface">Team {{ $t->alias }}</div>
                            <div class="font-body-sm text-body-sm text-secondary">{{ $p->title ?: 'Untitled proposal' }} · {{ $t->activeMembers->count() }} members</div>
                        </div>
                        <div class="flex items-center gap-space-md">
                            <div class="flex items-center gap-1.5" title="{{ $n }} of {{ $required }} this month">
                                @for ($i = 1; $i <= max($required, $n); $i++)<span @class(['h-2.5 w-2.5 rounded-full', 'bg-emerald-500' => $i <= $n, 'bg-outline-variant' => $i > $n])></span>@endfor
                                <span class="ml-1 font-label-md text-label-md {{ $n >= $required ? 'text-emerald-700' : 'text-on-surface' }}">{{ $n }} of {{ $required }} this month</span>
                            </div>
                            <button type="button" @click="open = ! open" class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface" x-text="open ? 'Close' : 'Log consultation'">Log consultation</button>
                            <a href="{{ route('consultations.export', [$t, 'csv']) }}" data-no-loader class="font-label-md text-label-md font-semibold text-primary hover:underline">CSV</a>
                            <a href="{{ route('consultations.export', [$t, 'pdf']) }}" data-no-loader class="font-label-md text-label-md font-semibold text-primary hover:underline">PDF</a>
                        </div>
                    </div>

                    <form x-show="open" x-cloak method="POST" action="{{ route('consultations.store', $t) }}" class="mt-space-md space-y-space-sm rounded-xl bg-surface-container-low p-space-md">
                        @csrf
                        <div class="grid grid-cols-1 gap-space-md md:grid-cols-3">
                            <div>
                                <label for="held-{{ $t->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Date</label>
                                <input id="held-{{ $t->id }}" type="date" name="held_on" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <fieldset class="md:col-span-2">
                                <legend class="font-label-md text-[13px] font-medium text-on-surface">Who came</legend>
                                <div class="mt-1 flex flex-wrap gap-x-space-md gap-y-1">
                                    @foreach ($t->activeMembers as $m)<label class="flex items-center gap-1.5 font-body-md text-body-md text-on-surface"><input type="checkbox" name="attendees[]" value="{{ $m->id }}" checked class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-0">{{ $m->user->name }}</label>@endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div>
                            <label for="notes-{{ $t->id }}" class="font-label-md text-[13px] font-medium text-on-surface">Notes</label>
                            <textarea id="notes-{{ $t->id }}" name="notes" rows="3" required maxlength="3000" placeholder="What was discussed and agreed?" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                        </div>
                        <button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save consultation</button>
                    </form>

                    @if ($live[$t->id])
                        <p class="mt-space-sm flex items-center gap-space-xs font-body-md text-body-md font-semibold text-emerald-700"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>In progress now: started {{ $live[$t->id]->started_at->timezone(config('academy.timezone'))->format('g:i A') }}{{ $live[$t->id]->topic ? ' · '.$live[$t->id]->topic : '' }} · {{ $live[$t->id]->attendances->count() }} present so far</p>
                    @endif

                    <div x-data="{ details: {{ $focus === $t->id ? 'true' : 'false' }} }" class="mt-space-sm">
                        <button type="button" @click="details = ! details" class="font-label-md text-label-md font-semibold text-primary hover:underline" x-text="details ? 'Hide attendance and consultations' : 'Show attendance and consultations ({{ $logs[$t->id]->sessions()->count() }})'">Show attendance and consultations</button>
                        <div x-show="details" x-cloak x-transition.duration.200ms class="mt-space-sm">
                            @include('partials.consultation-log', ['log' => $logs[$t->id], 'live' => null])
                        </div>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
