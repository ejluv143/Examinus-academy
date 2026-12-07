<x-app-layout>
    <x-slot name="title">Evaluation criteria</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Evaluation</span><span class="h-px w-6 bg-outline-variant"></span><span>Criteria</span></div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Evaluation <span class="text-primary">criteria</span></h1>
        <p class="mt-space-xs max-w-3xl font-body-md text-body-md text-secondary">Each part of a defense evaluation can be split into criteria. Panelists rate every criterion from 1 to 5, and a rating counts as (rating ÷ 5) × weight, so the weights of a part add up to 100%. The part itself keeps the weight the guidelines give it. A part without complete criteria stays a single score.</p>

        <details class="mt-space-md max-w-3xl rounded-xl bg-surface-container-low p-space-md">
            <summary class="cursor-pointer font-label-md text-label-md font-semibold text-primary">Rating scale and notes from the review guide</summary>
            <ul class="mt-space-sm space-y-0.5 font-body-sm text-body-sm text-on-surface">@foreach ($scale as $n => [$name, $std])<li><span class="font-semibold">{{ $n }} · {{ $name }}</span> — {{ $std }}</li>@endforeach</ul>
            <p class="mt-space-sm font-body-sm text-body-sm text-secondary">The ISO/IEC 25010 characteristics measure the quality of the software product. They are not a complete academic capstone rubric: research methodology, literature review, documentation and presentation are assessed separately. The weights in the guide are proposed, and institutions may revise them. Critical security, privacy, data integrity or safety defects may require rejection or re-evaluation whatever the total, so a critical finding blocks the verdict until it is verified.</p>
        </details>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @foreach ($kinds as $kind)
            <section class="mt-space-xl">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">{{ $kind['label'] }} <span class="font-body-md text-body-md font-normal text-secondary">· {{ $kind['form'] }}</span></h2>

                @foreach ($kind['parts'] as $part)
                    @php $left = round(100 - $part['total'], 2); @endphp
                    <div class="mt-space-md border-t border-outline-variant/40 pt-space-md" x-data="{ adding: false, weights: false }">
                        <div class="flex flex-wrap items-center justify-between gap-space-sm">
                            <div>
                                <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $part['label'] }}</div>
                                <div class="font-body-sm text-body-sm text-secondary">Worth {{ $part['max'] }} points · {{ $part['shared'] ? 'one score for the team' : 'one score per student' }} · entered by {{ ['panel' => 'the panel', 'adviser' => 'the adviser'][$part['by']] }}</div>
                                @if ($part['key'] === 'peer')<div class="font-body-sm text-body-sm text-secondary">Students rate themselves and each teammate on these criteria, on their Peer Evaluation page. Until the weights reach 100% they give one overall rating.</div>@endif
                            </div>
                            <span class="inline-flex items-center gap-1.5 font-label-md text-label-md {{ $part['usable'] ? 'text-emerald-700' : ($part['criteria']->isEmpty() ? 'text-secondary' : 'text-amber-800') }}"><span class="h-2 w-2 rounded-full {{ $part['usable'] ? 'bg-emerald-500' : ($part['criteria']->isEmpty() ? 'bg-outline' : 'bg-amber-500') }}"></span>{{ $part['usable'] ? 'In use · 100%' : ($part['criteria']->isEmpty() ? 'Single score' : rtrim(rtrim(number_format($part['total'], 2), '0'), '.').'% of 100% · '.rtrim(rtrim(number_format($left, 2), '0'), '.').'% to go') }}</span>
                        </div>

                        @if ($part['criteria']->isNotEmpty())
                            <ul class="mt-space-sm divide-y divide-outline-variant/40">
                                @foreach ($part['criteria'] as $c)
                                    <li x-data="{ edit: false }" class="py-space-sm">
                                        <div class="flex items-center justify-between gap-space-sm">
                                            <div class="min-w-0"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $c->label }}</span> <span class="font-data-tabular text-data-tabular text-secondary">· {{ rtrim(rtrim(number_format($c->weight, 2), '0'), '.') }}%</span>@if ($c->checklist)<span class="font-body-sm text-body-sm text-outline"> · {{ count($c->checklist) }} checklist {{ str('item')->plural(count($c->checklist)) }}</span>@endif</div>
                                            <div class="flex shrink-0 items-center gap-space-xs">
                                                @foreach (['up' => 'arrow_upward', 'down' => 'arrow_downward'] as $dir => $icon)<form method="POST" action="{{ route('criteria.move', $c) }}">@csrf<input type="hidden" name="direction" value="{{ $dir }}"><button class="rounded p-1 text-outline hover:bg-surface-container hover:text-on-surface" aria-label="Move {{ $dir }}"><span class="material-symbols-outlined text-[18px]">{{ $icon }}</span></button></form>@endforeach
                                                <button type="button" @click="edit = ! edit" class="font-label-md text-label-md font-medium text-primary hover:underline" x-text="edit ? 'Close' : 'Edit'">Edit</button>
                                                <form method="POST" action="{{ route('criteria.destroy', $c) }}">@csrf @method('DELETE')<button class="font-label-md text-label-md font-medium text-error hover:underline">Remove</button></form>
                                            </div>
                                        </div>
                                        @if ($c->description)<p class="font-body-sm text-body-sm text-secondary">{{ $c->description }}</p>@endif
                                        <form x-show="edit" x-cloak method="POST" action="{{ route('criteria.update', $c) }}" class="mt-space-sm grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-md md:grid-cols-12">
                                            @csrf @method('PUT')
                                            <div class="md:col-span-9"><label class="font-label-md text-[13px] font-medium text-on-surface">Name<input name="label" required maxlength="160" value="{{ $c->label }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                                            <div class="md:col-span-3"><label class="font-label-md text-[13px] font-medium text-on-surface">Weight (%)<input name="weight" type="number" step="0.5" min="0.5" max="100" required value="{{ $c->weight }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                                            <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">What it means<input name="description" maxlength="500" value="{{ $c->description }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                                            <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">Checklist, one question per line<textarea name="checklist" rows="5" maxlength="4000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ implode("\n", $c->checklist ?? []) }}</textarea></label></div>
                                            <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">Suggested evidence<input name="evidence" maxlength="500" value="{{ $c->evidence }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                                            <div class="md:col-span-12"><button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save criterion</button></div>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mt-space-sm flex flex-wrap items-center gap-space-md">
                            @if ($left > 0)<button type="button" @click="adding = ! adding" class="font-label-md text-label-md font-semibold text-primary hover:underline" x-text="adding ? 'Cancel' : 'Add a criterion'">Add a criterion</button>@endif
                            @if ($part['criteria']->isNotEmpty())<button type="button" @click="weights = ! weights" class="font-label-md text-label-md font-semibold text-primary hover:underline" x-text="weights ? 'Cancel' : 'Edit names and weights'">Edit names and weights</button>@endif
                            @if ($part['criteria']->isEmpty())
                                <form method="POST" action="{{ route('criteria.defaults') }}">@csrf<input type="hidden" name="kind" value="{{ $kind['key'] }}"><input type="hidden" name="part" value="{{ $part['key'] }}"><button class="font-label-md text-label-md font-semibold text-primary hover:underline">{{ $part['key'] === 'peer' ? 'Start from the peer evaluation criteria' : 'Start from the ISO/IEC 25010 characteristics' }}</button></form>
                            @endif
                        </div>
                        <form x-show="adding" x-cloak method="POST" action="{{ route('criteria.store') }}" class="mt-space-sm grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-md md:grid-cols-12">
                            @csrf
                            <input type="hidden" name="kind" value="{{ $kind['key'] }}"><input type="hidden" name="part" value="{{ $part['key'] }}">
                            <div class="md:col-span-9"><label class="font-label-md text-[13px] font-medium text-on-surface">Name<input name="label" required maxlength="160" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                            <div class="md:col-span-3"><label class="font-label-md text-[13px] font-medium text-on-surface">Weight (%, up to {{ rtrim(rtrim(number_format($left, 2), '0'), '.') }})<input name="weight" type="number" step="0.5" min="0.5" max="{{ $left }}" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                            <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">What it means (optional)<input name="description" maxlength="500" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                            <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">Checklist, one question per line (optional)<textarea name="checklist" rows="3" maxlength="4000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea></label></div>
                            <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">Suggested evidence (optional)<input name="evidence" maxlength="500" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                            <div class="md:col-span-12"><button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Add criterion</button></div>
                        </form>
                        @if ($part['criteria']->isNotEmpty())
                            {{-- All names and weights of the part in one save, so weight can move between criteria while the total stays at 100% --}}
                            <form x-show="weights" x-cloak method="POST" action="{{ route('criteria.part', [$kind['key'], $part['key']]) }}" class="mt-space-sm rounded-xl bg-surface-container-low p-space-md"
                                x-data="{ w: @js($part['criteria']->pluck('weight', 'id')), get total() { return Math.round(Object.values(this.w).reduce((sum, n) => sum + (Number(n) || 0), 0) * 100) / 100 } }">
                                @csrf @method('PUT')
                                <p class="font-body-sm text-body-sm text-secondary">Rename the criteria and move weight from one to another, then save them together. The part is in use when the weights add up to 100%.</p>
                                <div class="mt-space-sm space-y-space-xs">
                                    @foreach ($part['criteria'] as $c)
                                        <div class="grid grid-cols-12 gap-space-sm">
                                            <input name="criteria[{{ $c->id }}][label]" required maxlength="160" value="{{ $c->label }}" aria-label="Name of {{ $c->label }}" class="col-span-8 rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary md:col-span-9">
                                            <input name="criteria[{{ $c->id }}][weight]" type="number" step="0.5" min="0.5" max="100" required x-model="w[{{ $c->id }}]" aria-label="Weight of {{ $c->label }} in percent" class="col-span-4 rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary md:col-span-3">
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-space-sm flex flex-wrap items-center gap-space-md">
                                    <button :disabled="total > 100" class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary disabled:opacity-50">Save names and weights</button>
                                    <span class="font-data-tabular text-data-tabular" :class="total === 100 ? 'text-emerald-700' : (total > 100 ? 'text-error' : 'text-amber-800')" x-text="'Total ' + total + '%' + (total > 100 ? ' · ' + Math.round((total - 100) * 100) / 100 + '% too much' : (total < 100 ? ' · ' + Math.round((100 - total) * 100) / 100 + '% to go' : ''))"></span>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</x-app-layout>
