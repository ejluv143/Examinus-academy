{{-- What the adviser said about a form: shown to the team (compact in the list, in full in the editor). --}}
@if ($review && ($review->reviewed_at || $review->total !== null))
    @php
        $compact = $compact ?? false;
        $tone = $review->isApproved() ? 'bg-emerald-50 text-emerald-900 ring-emerald-200' : ($review->isReturned() ? 'bg-amber-50 text-amber-900 ring-amber-200' : 'bg-surface-container-low text-on-surface ring-outline-variant/40');
        $score = $review->total !== null ? rtrim(rtrim(number_format($review->total, 2), '0'), '.').' / 100' : null;
    @endphp
    <div class="{{ $compact ? 'mt-space-xs' : 'mt-space-lg' }} rounded-lg px-space-md py-space-sm font-body-sm text-body-sm ring-1 {{ $tone }}" role="status">
        <div class="font-label-md text-label-md font-semibold">
            Adviser's review: {{ $review->label() }}{{ $score ? ' · '.$score.(\App\Support\InstrumentRubrics::reading($review->total) ? ' ('.\App\Support\InstrumentRubrics::reading($review->total).')' : '') : '' }}
            <span class="font-normal">{{ $review->reviewer ? '· '.$review->reviewer->name : '' }}</span>
        </div>
        @if (filled($review->remarks))<p class="mt-1 whitespace-pre-line">{{ $compact ? \Illuminate\Support\Str::limit($review->remarks, 220) : $review->remarks }}</p>@endif
        @if (! $compact && $review->isApproved())<p class="mt-1 font-label-sm text-label-sm">This form is approved and locked. Ask your adviser to return it if it needs a change.</p>@endif
    </div>
@endif
