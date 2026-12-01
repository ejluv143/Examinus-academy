@php
    $review = $instrument->review;
    $criteria = \App\Support\InstrumentRubrics::criteria($instrument->type);
    $verify = \App\Support\InstrumentRubrics::verification($instrument, $review);
    $items = collect(\App\Support\InstrumentRubrics::items($instrument))->filter(fn ($it) => ($review->verification[$it['key']]['result'] ?? '') === 'not_confirmed');
@endphp
@if ($review && $review->reviewed_at)
    <div style="page-break-before: always"></div>
    <h2>Adviser's Review</h2>
    <p>Status: <strong>{{ $review->label() }}</strong> &nbsp;&nbsp; Reviewed by: <strong>{{ $review->reviewer?->name }}</strong> &nbsp;&nbsp; Date: <strong>{{ $review->reviewed_at->format('F j, Y') }}</strong></p>
    <table>
        <tr><th>Criterion</th><th class="c">Score</th><th class="c">Points</th></tr>
        @foreach ($criteria as $c)<tr><td>{{ $c['label'] }}</td><td class="c">{{ isset($review->scores[$c['key']]) ? rtrim(rtrim(number_format($review->scores[$c['key']], 2), '0'), '.') : '–' }}</td><td class="c">{{ $c['max'] }}</td></tr>@endforeach
        <tr><th>Total</th><th class="c">{{ $review->total !== null ? rtrim(rtrim(number_format($review->total, 2), '0'), '.') : '–' }}</th><th class="c">{{ array_sum(array_column($criteria, 'max')) }}</th></tr>
    </table>
    @if ($review->total !== null)<p>Reading: <strong>{{ \App\Support\InstrumentRubrics::reading($review->total) }}</strong></p>@endif
    @if ($verify['total'] > 0)
        <p>System testing by the adviser: <strong>{{ $verify['checked'] }}</strong> of {{ $verify['total'] }} items checked, <strong>{{ $verify['confirmed'] }}</strong> confirmed, <strong>{{ $verify['not_confirmed'] }}</strong> not confirmed{{ $verify['rate'] !== null ? ' ('.$verify['rate'].'% confirmed)' : '' }}.</p>
        @if ($items->isNotEmpty())
            <table>
                <tr><th>Item not confirmed</th><th>Team recorded</th><th>Adviser's note</th></tr>
                @foreach ($items as $it)<tr><td>{{ $it['label'] }}</td><td>{{ $it['recorded'] }}</td><td>{{ $review->verification[$it['key']]['note'] ?? '' }}</td></tr>@endforeach
            </table>
        @endif
    @endif
    @if (filled($review->remarks))<p><strong>Remarks:</strong> {{ $nl($review->remarks) }}</p>@endif
    <table class="sig"><tr><td class="k">Adviser's signature</td><td></td><td class="k">Date</td><td></td></tr></table>
@endif
