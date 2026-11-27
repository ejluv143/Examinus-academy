<x-app-layout>
    <x-slot name="title">Document Reviews</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl"
        x-data="{ code: 'all', q: '', open: false, visible: {{ $rows->count() }},
            count() { this.$nextTick(() => { this.visible = [...this.$root.querySelectorAll('li[data-row]')].filter(r => r.style.display !== 'none').length }) } }"
        x-effect="code; q; open; count()">

        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Review</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Document <span class="text-primary">Reviews</span></h1>
                <p class="mt-space-xs font-body-md text-body-md text-secondary">{{ auth()->user()->hasRole(\App\Enums\UserRole::Faculty) ? 'The latest file of each deliverable from the teams you advise or sit on the panel of.' : 'The latest file of each deliverable from every team.' }} Open one to read it and comment.</p>
            </div>
            <dl class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Documents</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $rows->count() }}</dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Open comments</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $openComments->sum() }}</dd></div>
            </dl>
        </div>

        @if (! $term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No files to review yet. They appear here as teams upload their deliverables.</p>
        @else
            <div class="mt-space-xl flex flex-col gap-space-sm border-b border-outline-variant/40 pb-space-sm sm:flex-row sm:items-end sm:justify-between">
                <div class="flex flex-wrap items-center gap-space-md">
                    <select x-model="code" aria-label="Deliverable" class="cursor-pointer border-0 bg-transparent py-1 pl-0 pr-6 font-label-md text-label-md text-secondary focus:outline-none focus:ring-0">
                        <option value="all">All deliverables</option>
                        @foreach ($deliverables as $d)<option value="{{ $d->value }}">{{ $d->value }} · {{ \Illuminate\Support\Str::limit($d->title(), 40) }}</option>@endforeach
                    </select>
                    <label class="flex items-center gap-1.5 font-label-md text-label-md text-secondary"><input type="checkbox" x-model="open" class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-0">Only with open comments</label>
                </div>
                <label class="flex items-center gap-1.5 text-outline focus-within:text-primary">
                    <span class="material-symbols-outlined text-[18px]">search</span>
                    <input type="search" x-model="q" placeholder="Search team or file" aria-label="Search documents" class="w-56 border-0 border-b border-transparent bg-transparent px-0 py-1 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:border-primary focus:outline-none focus:ring-0">
                </label>
            </div>

            <ul class="divide-y divide-outline-variant/40">
                @foreach ($rows as $r)
                    @php
                        $d = $r['document']; $v = $r['latest']; $n = $openComments[$d->id] ?? 0;
                        $haystack = strtolower($r['team']->alias.' '.$v->original_name.' '.$d->deliverable->value.' '.$d->deliverable->title());
                    @endphp
                    <li data-row data-text="{{ $haystack }}" data-open="{{ $n > 0 ? 1 : 0 }}"
                        x-show="(code === 'all' || code === '{{ $d->deliverable->value }}') && (! open || $el.dataset.open === '1') && $el.dataset.text.includes(q.trim().toLowerCase())">
                        <a href="{{ route('reviews.show', $v) }}" class="group grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md transition-colors hover:bg-surface-container-low/60 md:grid-cols-12">
                            <div class="md:col-span-5">
                                <div class="font-data-tabular text-data-tabular text-outline">{{ $d->deliverable->value }} · {{ $d->deliverable->stage() }}</div>
                                <div class="mt-0.5 font-title-md text-[15px] font-semibold leading-snug text-on-surface transition-colors group-hover:text-primary">{{ $d->deliverable->title() }}</div>
                            </div>
                            <div class="md:col-span-3">
                                <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $r['team']->alias }}</div>
                                <div class="truncate font-body-sm text-body-sm text-secondary">{{ $v->original_name }}</div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="font-label-md text-label-md text-on-surface">v{{ $v->number }} <span class="text-secondary">of {{ $d->versions->count() }}</span></div>
                                <div class="font-body-sm text-body-sm text-secondary">{{ $v->uploader->name }} · {{ $v->created_at->diffForHumans() }}</div>
                            </div>
                            <div class="flex items-center justify-between md:col-span-2 md:justify-end md:gap-space-sm">
                                @if ($n > 0)
                                    <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full bg-error"></span>{{ $n }} open</span>
                                @else
                                    <span class="font-label-md text-label-md text-secondary">No open comments</span>
                                @endif
                                <span class="material-symbols-outlined text-[18px] text-outline opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p x-show="visible === 0" x-cloak class="py-space-xl text-center font-body-md text-body-md text-secondary">No document matches these filters.</p>
            <p class="mt-space-md font-label-sm text-label-sm text-outline" x-show="visible > 0"><span x-text="visible"></span> of {{ $rows->count() }} documents from {{ $teamCount }} {{ str('team')->plural($teamCount) }}</p>
        @endif
    </div>
</x-app-layout>
