@php
    // The official "Evaluation for Capstone Final Defense" form. Details we know are filled in; scores stay blank for the panelist to write.
    $names = fn () => collect(range(0, 4))->map(fn ($i) => $students[$i]->user->name ?? null);
    $label = fn ($n) => $n ?? 'Name';
    $outputCriteria = [
        ['The output should be consistent with the objectives as defined during the proposal stage', 25],
        ['All major modules and features of the system’s output as defined after the proposal stage are delivered. The credit shall be based on the percentage of delivered items.', 25],
        ['Group Debugging: The team shall display competence in resolving planted bugs.', 10],
    ];
    $oralCriteria = [['Comprehensiveness of the Answer/Ideas', 10], ['Contribution/Support to the Team', 5], ['Delivery/Manner of Speaking', 5]];

    // Scores shown on the page: the viewer's own item scores, the panel's averaged part scores and the totals worked out from them.
    $parts = collect($profile['parts'])->keyBy('key');
    $fmt = fn ($n) => $n === null ? '' : rtrim(rtrim(number_format($n, 2), '0'), '.');
    $member = fn ($col) => $students[$col - 1] ?? null;
    $item = fn ($part, $i, $col) => $values[$part.'|'.($parts[$part]['items'][$i]['key'] ?? '').'|'.$col] ?? null;
    $own = function ($part, $col) use ($parts, $values) {
        $got = collect($parts[$part]['items'] ?? [])->map(fn ($it) => $values[$part.'|'.$it['key'].'|'.$col] ?? null)->filter(fn ($v) => $v !== null);

        return $got->isEmpty() ? null : $got->sum();
    };
    $rows = collect($summary['students'])->keyBy(fn ($r) => $r['member']->id);
    $partKeys = $parts->keys();
    $cell = fn ($col, $part) => ($m = $member($col)) ? ($rows[$m->id]['values'][$part] ?? null) : null;
    $total = function ($col) use ($member, $rows, $partKeys) {
        $r = ($m = $member($col)) ? ($rows[$m->id] ?? null) : null;

        return $r === null ? null : ($r['total'] ?? ($partKeys->every(fn ($k) => ($r['values'][$k] ?? null) !== null) ? round($partKeys->sum(fn ($k) => $r['values'][$k]), 2) : null));
    };
    $count = max($students->count(), 1);
    $avg = fn ($key) => round(collect($summary['students'])->sum(fn ($r) => $r['values'][$key] ?? 0) / $count, 2);
    $haveAll = collect($summary['students'])->isNotEmpty() && $students->keys()->every(fn ($i) => $total($i + 1) !== null);
    $grand = $haveAll ? round($avg('output') + $avg('oral') + $avg('skills'), 2) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Evaluation for Capstone {{ $defense->kind === 'proposal' ? 'Proposal' : 'Final' }} Defense · Team {{ $team->alias }}</title>
    <style>
        @page { size: A4; margin: 14mm 14mm 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; color: #000; font: 10pt/1.25 Arial, Helvetica, sans-serif; }
        .bar { position: sticky; top: 0; z-index: 5; display: flex; gap: 12px; align-items: center; padding: 10px 16px; background: #1f2937; color: #fff; font: 14px/1 system-ui, sans-serif; }
        .bar a, .bar button { color: #fff; background: #2563eb; border: 0; border-radius: 8px; padding: 8px 14px; font: 600 14px system-ui, sans-serif; text-decoration: none; cursor: pointer; }
        .bar a.plain { background: transparent; padding-left: 0; font-weight: 500; }
        .bar span { margin-left: auto; opacity: .75; }
        .sheet { width: 210mm; margin: 16px auto; padding: 14mm; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.2); }
        .head { display: flex; align-items: center; justify-content: center; gap: 14px; text-align: center; }
        .head img { width: 62px; height: 62px; object-fit: contain; }
        .head .school { font-size: 13pt; font-weight: bold; }
        .head .line { font-size: 10.5pt; }
        h1 { margin: 10pt 0 2pt; text-align: center; font-size: 10.5pt; font-weight: bold; }
        h2 { margin: 14pt 0 3pt; font-size: 9.5pt; font-weight: bold; text-transform: uppercase; }
        h2.red { color: #e00; text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; margin: 0 0 3pt; }
        th, td { border: 1px solid #000; padding: 3pt 5pt; vertical-align: middle; text-align: left; font-size: 9.5pt; }
        th { text-align: center; font-weight: bold; }
        td.c, th.c { text-align: center; }
        td.r { text-align: right; }
        .total td { color: #e00; font-weight: bold; text-align: right; }
        .total td.blank { color: #000; }
        .hdr { border: 2px solid #000; }
        .hdr td, .hdr th { height: 22pt; }
        .nm { width: 11.6%; overflow: hidden; word-break: break-word; height: 28pt; vertical-align: bottom; text-align: center; font-size: 8.5pt; font-weight: normal; border-top: 0; }
        .nm .u { border-top: 2px solid #000; margin: 0 4pt; padding-top: 1pt; }
        .nm.filled { font-size: 8pt; }
        .formula { margin: 2pt 0 0; font-style: italic; font-size: 9.5pt; }
        .verdicts td { padding: 4pt 6pt; }
        .score { height: 17pt; }
        .keep { page-break-inside: avoid; }
        .break { page-break-before: always; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <a class="plain" href="{{ $back ?? route('evaluations.show', $defense) }}">← Back</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <span>Choose “Save as PDF” as the printer to download a copy. A4, margins set for you.</span>
    </div>

    <main class="sheet">
        <div class="head">
            <img src="{{ asset('images/sic-logo.png') }}" alt="San Isidro College seal">
            <div>
                <div class="school">SAN ISIDRO COLLEGE</div>
                <div class="line">CITY OF MALAYBALAY</div>
                <div class="line">SCHOOL OF INFORMATION TECHNOLOGY</div>
            </div>
            <img src="{{ asset('images/bsit-logo.png') }}" alt="School of Information Technology seal">
        </div>

        <h1>EVALUATION FOR CAPSTONE {{ $defense->kind === 'proposal' ? 'PROPOSAL' : 'FINAL' }} DEFENSE</h1>

        <table class="hdr">
            <tr>
                <td style="width:12%">CODE:</td><td style="width:13%">{{ $project?->code }}</td>
                <td style="width:15%">DESCRIPTION:</td><td></td>
                <td style="width:7%">YEAR:</td><td style="width:9%"></td>
                <td style="width:7%">A.Y.:</td><td style="width:10%">{{ $team->term?->school_year }}</td>
            </tr>
            <tr><td colspan="2">CAPSTONE TITLE:</td><td colspan="6">{{ $project?->title }}</td></tr>
            <tr><td colspan="8" class="c">SCHEDULE OF ORAL DEFENSE</td></tr>
            <tr>
                <td class="r">DATE:</td><td colspan="2">{{ $defense->scheduled_at->format('F j, Y') }}</td>
                <td class="r">TIME:</td><td colspan="2">{{ $defense->scheduled_at->format('g:i A') }}</td>
                <td class="r">VENUE:</td><td>{{ $defense->venue }}</td>
            </tr>
        </table>
        <table class="hdr" style="margin-top:-3pt">
            <tr><td class="c" style="width:62%">NAME OF STUDENTS</td><td class="c">STUDENT NO.</td></tr>
            @foreach (range(0, 4) as $i)
                <tr><td>{{ $i + 1 }}. {{ $students[$i]->user->name ?? '' }}</td><td>{{ $students[$i]->user->student_no ?? '' }}</td></tr>
            @endforeach
        </table>

        <h2 style="margin-top:20pt">Capstone project output - group grade (60%)</h2>
        <table class="keep">
            <tr><th>Criteria</th><th style="width:11%">Weight (%)</th><th style="width:12%">Rating</th></tr>
            @foreach ($outputCriteria as [$text, $weight])
                <tr><td>{{ $text }}</td><td class="c">{{ $weight }}</td><td class="c">{{ $fmt($item('output', $loop->index, 0)) }}</td></tr>
            @endforeach
            <tr class="total"><td colspan="2">TOTAL SCORE</td><td class="blank">{{ $fmt($own('output', 0)) }}</td></tr>
        </table>
        <div class="formula">| Total Score | /60 |</div>
        <div class="formula">Formula for 60% Contribution: (Total Score / 60) x 60</div>

        <h2 style="margin-top:16pt">Individual oral examination grade - 20%</h2>
        <table class="keep">
            <tr><th style="width:34%">Criteria</th><th style="width:8%">Points</th>@foreach ($names() as $n)<th class="nm {{ $n ? 'filled' : '' }}"><div class="u">{{ $label($n) }}</div></th>@endforeach</tr>
            @foreach ($oralCriteria as [$text, $points])
                <tr><td>{{ $text }}</td><td class="c">/{{ $points }}</td>@foreach (range(1, 5) as $col)<td class="score c">{{ $member($col) ? $fmt($item('oral', $loop->parent->index, $member($col)->id)) : '' }}</td>@endforeach</tr>
            @endforeach
            <tr class="total"><td colspan="2">TOTAL SCORE</td>@foreach (range(1, 5) as $col)<td class="blank">{{ $member($col) ? $fmt($own('oral', $member($col)->id)) : '' }}</td>@endforeach</tr>
        </table>
        <div class="formula">| Total Score | /20 |</div>
        <div class="formula">Formula for 20% Contribution: (Total Score / 20) x 20</div>

        <h2 style="margin-top:16pt">Skills test 20%</h2>
        <table class="keep">
            <tr><th style="width:34%">Criteria</th><th style="width:8%">Points</th>@foreach ($names() as $n)<th class="nm {{ $n ? 'filled' : '' }}"><div class="u">{{ $label($n) }}</div></th>@endforeach</tr>
            <tr><td>Skills Demonstrated</td><td class="c">/20</td>@foreach (range(1, 5) as $col)<td class="score c">{{ $member($col) ? $fmt($item('skills', 0, $member($col)->id)) : '' }}</td>@endforeach</tr>
            <tr class="total"><td colspan="2">TOTAL SCORE</td>@foreach (range(1, 5) as $col)<td class="blank">{{ $member($col) ? $fmt($own('skills', $member($col)->id)) : '' }}</td>@endforeach</tr>
        </table>
        <div class="formula">| Total Score | /20 |</div>
        <div class="formula">Formula for 20% Contribution: (Total Score / 20) x 20</div>

        <div class="break"></div>

        <h2>Total</h2>
        <table class="keep">
            <tr><th style="width:34%">Criteria</th><th style="width:8%">Points</th>@foreach ($names() as $n)<th class="nm {{ $n ? 'filled' : '' }}"><div class="u">{{ $label($n) }}</div></th>@endforeach</tr>
            @foreach ([['output', 'Capstone Project Output (60%)', 60], ['oral', 'Individual Rating (20%)', 20], ['skills', 'Skills Test (20%)', 20]] as [$key, $text, $points])
                <tr><td>{{ $text }}</td><td class="c">{{ $points }}</td>@foreach (range(1, 5) as $col)<td class="score c">{{ $fmt($cell($col, $key)) }}</td>@endforeach</tr>
            @endforeach
            <tr class="total"><td colspan="2">TOTAL SCORE (FOR INDIVIDUAL GRADE)</td>@foreach (range(1, 5) as $col)<td class="blank">{{ $fmt($total($col)) }}</td>@endforeach</tr>
            <tr><td colspan="2" class="r"><strong>VERDICT</strong></td>@foreach (range(1, 5) as $col)<td class="c" style="font-size:8pt">{{ ($m = $member($col)) ? ($rows[$m->id]['verdict'] ?? '') : '' }}</td>@endforeach</tr>
        </table>

        <h2 class="red" style="margin-top:18pt">Grand total</h2>
        <table class="keep">
            <tr><th style="width:34%">Criteria</th><th style="width:8%">Points</th><th></th><th style="width:30%;font-weight:normal">GRAND TOTAL</th></tr>
            <tr><td>Manuscript</td><td class="c">60</td><td></td><td class="score c">{{ $fmt($haveAll ? $avg('output') : null) }}</td></tr>
            <tr><td>Average for Individual Rating</td><td class="c">20</td><td>Score / (total member count)</td><td class="score c">{{ $fmt($haveAll ? $avg('oral') : null) }}</td></tr>
            <tr><td>Average for Skills Test</td><td class="c">20</td><td>Score / (total member count)</td><td class="score c">{{ $fmt($haveAll ? $avg('skills') : null) }}</td></tr>
            <tr class="total"><td colspan="3">GRAND TOTAL SCORE</td><td class="blank">{{ $fmt($grand) }}</td></tr>
        </table>

        <h2 class="red" style="margin-top:20pt">Verdicts</h2>
        <p style="margin:0 0 3pt">The verdict is a unanimous decision among the members of the Capstone Project Oral Defense panel. Once issued, it is final and irrevocable.</p>
        <table class="verdicts keep">
            @foreach ($bands as $i => [$min, $name])
                @php($max = $i === 0 ? 100 : $bands[$i - 1][0] - 1)
                <tr><td><strong>{{ strtoupper($name) }}</strong>. {{ $min === 0 ? 'Below '.($bands[$i - 1][0]) : $min.' – '.$max }}</td></tr>
            @endforeach
        </table>
    </main>

    @if (request()->boolean('autoprint'))<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
