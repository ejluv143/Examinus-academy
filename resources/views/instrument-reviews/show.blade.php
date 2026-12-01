@php
    $v = old('verification', $review?->verification ?? []);
    $sc = old('scores', $review?->scores ?? []);
    $maxTotal = array_sum(array_column($criteria, 'max'));
    $in = 'w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary';
    $approved = $review?->isApproved();
@endphp
<x-app-layout>
    <x-slot name="title">Review · {{ $instrument->title }}</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl"
         x-data="{ scores: @js((object) array_map('strval', $sc)), max: @js(array_column($criteria, 'max', 'key')),
                   total() { return Object.keys(this.max).reduce((t, k) => t + Math.max(0, Math.min(this.max[k], parseFloat(this.scores[k]) || 0)), 0); },
                   reading(t) { return t >= 90 ? 'Excellent' : t >= 80 ? 'Very good' : t >= 70 ? 'Good' : t >= 60 ? 'Fair' : 'Needs improvement'; } }">
        <a href="{{ route('instrument-reviews.index') }}" class="flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All form reviews</a>

        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-start">
            <div>
                <h1 class="font-heading text-[26px] font-semibold leading-[1.2] tracking-tight text-on-surface">{{ $instrument->title }}</h1>
                <p class="mt-1 font-body-md text-body-md text-secondary">{{ $instrument->typeLabel() }} · Team {{ $instrument->team->alias }}@if ($instrument->team->project?->title) · {{ $instrument->team->project->title }}@endif</p>
            </div>
            @if ($instrument->isUpload())
                <a href="{{ route('instruments.file', $instrument) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary"><span class="material-symbols-outlined text-[18px]">download</span>Download {{ $instrument->original_name }}</a>
            @else
                <a href="{{ route('instruments.print', $instrument) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary"><span class="material-symbols-outlined text-[18px]">print</span>Open the form</a>
            @endif
        </div>

        @if (session('status'))<div role="status" class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        @if ($approved)<div class="mt-space-lg rounded-lg bg-emerald-50 px-space-md py-space-sm font-body-md text-body-md text-emerald-900 ring-1 ring-emerald-200">Approved {{ $review->reviewed_at?->diffForHumans() }} with {{ rtrim(rtrim(number_format($review->total, 2), '0'), '.') }} / 100. The team can no longer edit it. Return it to the team to reopen it.</div>@endif

        <form method="POST" action="{{ route('instrument-reviews.update', $instrument) }}" class="mt-space-lg">
            @csrf @method('PUT')

            <section class="rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <h2 class="font-heading text-[17px] font-semibold text-on-surface">1. Test the system</h2>
                @if ($items === [])
                    <p class="mt-space-xs font-body-md text-body-md text-secondary">@if ($instrument->isUpload())This team uploaded a finished file, so there is nothing to tick line by line. Read the file, test the system yourself, then score it below.@else There are no items to test on this form yet.@endif</p>
                @else
                    <p class="mt-space-xs font-body-sm text-body-sm text-secondary">Run each item on the system yourself. Choose <strong>Confirmed</strong> if you get the same result the team recorded, or <strong>Not confirmed</strong> if you do not, and say what you saw.</p>
                    <ul class="mt-space-sm divide-y divide-outline-variant/40">
                        @foreach ($items as $it)
                            <li class="py-space-sm">
                                <div class="flex flex-col justify-between gap-space-xs md:flex-row md:items-center">
                                    <div class="min-w-0"><div class="font-body-md text-body-md text-on-surface">{{ $it['label'] }}</div><div class="font-label-sm text-label-sm text-secondary">Team recorded: {{ $it['recorded'] }}</div></div>
                                    <fieldset class="flex shrink-0 items-center gap-space-md font-label-md text-label-md text-on-surface" @disabled($approved)><legend class="sr-only">Your result for {{ $it['label'] }}</legend>
                                        <label class="inline-flex items-center gap-1"><input type="radio" name="verification[{{ $it['key'] }}][result]" value="confirmed" @checked(($v[$it['key']]['result'] ?? '') === 'confirmed') class="text-emerald-600 focus:ring-emerald-500">Confirmed</label>
                                        <label class="inline-flex items-center gap-1"><input type="radio" name="verification[{{ $it['key'] }}][result]" value="not_confirmed" @checked(($v[$it['key']]['result'] ?? '') === 'not_confirmed') class="text-rose-600 focus:ring-rose-500">Not confirmed</label>
                                    </fieldset>
                                </div>
                                <input name="verification[{{ $it['key'] }}][note]" value="{{ $v[$it['key']]['note'] ?? '' }}" maxlength="500" placeholder="What you saw (optional)" aria-label="Note for {{ $it['label'] }}" @disabled($approved) class="{{ $in }} mt-space-xs">
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="mt-space-lg rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <h2 class="font-heading text-[17px] font-semibold text-on-surface">2. Score the form <span class="font-body-sm text-body-sm font-normal text-secondary">(out of {{ $maxTotal }})</span></h2>
                <div class="mt-space-sm divide-y divide-outline-variant/40">
                    @foreach ($criteria as $c)
                        <div class="flex flex-col justify-between gap-space-xs py-space-sm md:flex-row md:items-center">
                            <label for="score-{{ $c['key'] }}" class="min-w-0"><span class="block font-body-md text-body-md font-semibold text-on-surface">{{ $c['label'] }}</span><span class="block font-body-sm text-body-sm text-secondary">{{ $c['hint'] }}</span></label>
                            <div class="flex items-center gap-2"><input id="score-{{ $c['key'] }}" type="number" min="0" max="{{ $c['max'] }}" step="0.5" name="scores[{{ $c['key'] }}]" x-model="scores['{{ $c['key'] }}']" @disabled($approved) class="{{ $in }} w-24 text-right"><span class="font-label-md text-label-md text-secondary">/ {{ $c['max'] }}</span></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-space-xs flex items-center justify-between rounded-lg bg-surface-container-low px-space-md py-space-sm font-body-md text-body-md text-on-surface"><strong>Total</strong><span><strong x-text="total()"></strong> / {{ $maxTotal }} · <span x-text="reading(total())"></span></span></div>
            </section>

            <section class="mt-space-lg rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                <h2 class="font-heading text-[17px] font-semibold text-on-surface">3. Remarks for the team</h2>
                <label class="sr-only" for="remarks">Remarks</label>
                <textarea id="remarks" name="remarks" rows="4" maxlength="3000" class="{{ $in }} mt-space-xs" placeholder="What is good, and what must be fixed. Required when you return the form.">{{ old('remarks', $review?->remarks) }}</textarea>
            </section>

            <div class="mt-space-lg flex flex-wrap items-center gap-space-sm">
                @unless ($approved)
                    <button name="action" value="save" class="rounded-lg bg-surface-container px-space-lg py-space-sm font-label-md text-label-md font-semibold text-on-surface hover:bg-surface-container-high">Save review</button>
                    <button name="action" value="return" class="rounded-lg bg-amber-100 px-space-lg py-space-sm font-label-md text-label-md font-semibold text-amber-900 hover:bg-amber-200">Return for revision</button>
                    <button name="action" value="approve" class="rounded-lg bg-primary px-space-lg py-space-sm font-label-md text-label-md font-semibold text-on-primary">Approve</button>
                @else
                    <button name="action" value="return" class="rounded-lg bg-amber-100 px-space-lg py-space-sm font-label-md text-label-md font-semibold text-amber-900 hover:bg-amber-200">Return to the team to reopen it</button>
                @endunless
            </div>
        </form>
    </div>
</x-app-layout>
