@php
    $sc = $scores;
    $scale = \App\Support\InstrumentTemplates::INTERPRETATION;
@endphp
<h1>APPENDIX E – RESEARCH INSTRUMENTS</h1>
<p class="center"><strong>{{ $data['system'] }}</strong></p>

@foreach ([['e1', 'E.1 ISO/IEC 25010 Software Quality Evaluation Questionnaire', 'Please evaluate the developed system based on the functions you have tested.'], ['e3', 'E.3 Transparency and Accountability Evaluation Tool – Part A: Questionnaire', 'Please check the column that best describes your agreement with each statement about the system.']] as [$key, $heading, $help])
    @if ($key === 'e3')<div style="page-break-before: always"></div>@endif
    @php($q = $data[$key])
    <h2>{{ $heading }}</h2>
    <p>Respondent: <strong>{{ $q['respondent'] }}</strong> &nbsp;&nbsp; Role: <strong>{{ $q['role'] }}</strong> &nbsp;&nbsp; Date: <strong>{{ $date($q['date']) }}</strong></p>
    <p>Instructions: {{ $help }} Check the column that best describes your agreement with each statement. 5 – Strongly Agree, 4 – Agree, 3 – Neutral, 2 – Disagree, 1 – Strongly Disagree.</p>
    <table>
        <tr><th>No.</th><th>Statement</th>@foreach ([5, 4, 3, 2, 1] as $n)<th class="c">{{ $n }}</th>@endforeach</tr>
        @php($no = 0)
        @foreach ($q['groups'] as $gi => $g)
            <tr class="group"><td>{{ chr(65 + ($gi % 26)) }}.</td><td colspan="6">{{ $g['name'] }}</td></tr>
            @foreach ($g['statements'] as $s)
                @php($no++)
                <tr><td>{{ $no }}</td><td>{{ $s['text'] }}</td>@foreach ([5, 4, 3, 2, 1] as $n)<td class="c">{{ $box((int) ($s['rating'] ?? 0) === $n) }}</td>@endforeach</tr>
            @endforeach
        @endforeach
    </table>
    <table>
        <tr><th>@if ($key === 'e1')ISO/IEC 25010 characteristic @else Dimension @endif</th><th class="c">Mean</th><th>Verbal Description</th><th>Interpretation</th></tr>
        @foreach ($sc[$key]['groups'] as $g)<tr><td>{{ $g['name'] }}</td><td class="c">{{ $mean2($g['mean']) }}</td><td>{{ $g['reading'][0] ?? '–' }}</td><td>{{ $g['reading'][1] ?? '–' }}</td></tr>@endforeach
        <tr><th>Overall</th><th class="c">{{ $mean2($sc[$key]['overall']) }}</th><th>{{ $sc[$key]['reading'][0] ?? '–' }}</th><th>{{ $sc[$key]['reading'][1] ?? '–' }}</th></tr>
    </table>
    @if ($key === 'e3' && filled($data['e3']['remarks']))<p><strong>Remarks:</strong> {{ $nl($data['e3']['remarks']) }}</p>@endif
    @if ($key === 'e1')
        <table>
            <tr><th>Scale</th><th>Mean Range</th><th>Verbal Description</th><th>Interpretation</th></tr>
            @foreach ($scale as [$n, $range, $verbal, $interp])<tr><td>{{ $n }}</td><td>{{ $range }}</td><td>{{ $verbal }}</td><td>{{ $interp }}</td></tr>@endforeach
        </table>
        <div class="formula"><strong>Weighted Mean = Σ(f × x) ÷ N</strong> · f = number of responses for each scale; x = scale value; N = total number of responses.</div>
    @endif

    @if ($key === 'e1')
        <div style="page-break-before: always"></div>
        @php($e2 = $data['e2'])
        <h2>E.2 Operational Effectiveness Comparison Sheet</h2>
        <p>Respondent: <strong>{{ $e2['respondent'] }}</strong> &nbsp;&nbsp; Role: <strong>{{ $e2['role'] }}</strong> &nbsp;&nbsp; Date: <strong>{{ $date($e2['date']) }}</strong></p>
        <p>Instructions: Perform each task using the same sample records, first with the previous manual procedure and then with the system. Record the time in seconds from the start to the completion of each trial, and the number of errors found when the output is checked against the verified values.</p>
        <table>
            <tr><th>Code</th><th>Task</th><th>Condition</th><th class="c">Trial 1 (sec)</th><th class="c">Trial 2 (sec)</th><th class="c">Trial 3 (sec)</th><th class="c">Mean (sec)</th><th class="c">No. of Errors</th></tr>
            @foreach ($e2['tasks'] as $ti => $t)
                @foreach (['manual' => 'Manual', 'system' => 'System'] as $c => $cl)
                    <tr><td>{{ $t['code'] }}</td><td>{{ $t['task'] }}</td><td>{{ $cl }}</td>
                        @foreach ([0, 1, 2] as $n)<td class="c">{{ $t[$c]['t'][$n] ?? '' }}</td>@endforeach
                        <td class="c">{{ $dash($sc['e2']['rows'][$ti][$c]) }}</td><td class="c">{{ $t[$c]['errors'] }}</td></tr>
                @endforeach
            @endforeach
        </table>
        <table>
            <tr><th>Code</th><th class="c">Mean, manual (sec)</th><th class="c">Mean, system (sec)</th><th class="c">Reduction in time (%)</th></tr>
            @foreach ($sc['e2']['rows'] as $r)<tr><td>{{ $r['code'] }}</td><td class="c">{{ $dash($r['manual']) }}</td><td class="c">{{ $dash($r['system']) }}</td><td class="c">{{ $dash($r['reduction']) }}</td></tr>@endforeach
        </table>
        @if ($sc['e2']['accuracy'] !== null)<p>Accuracy rate (system): <strong>{{ $sc['e2']['accuracy'] }}%</strong></p>@endif
        <p>Recorded by: <strong>{{ $e2['recorded_by'] }}</strong> &nbsp;&nbsp; Verified by: <strong>{{ $e2['verified_by'] }}</strong></p>
        <div class="formula">Computation:<br>Mean task time = (Trial 1 + Trial 2 + Trial 3) ÷ 3<br>Percentage reduction in time = [(Mean time, manual − Mean time, system) ÷ Mean time, manual] × 100<br>Accuracy rate = (Number of correct outputs ÷ Total number of outputs checked) × 100</div>
        <div style="page-break-before: always"></div>
    @endif
@endforeach

@php($e4 = $data['e4'])
<h2>E.4 Transparency and Accountability Evaluation Tool – Part B: Audit Trail and Access Control Verification Checklist</h2>
<p>Instructions: Perform each transaction or attempt in the system, then check the audit log. For transactions expected to be "Logged", mark Yes if a log entry was created with the correct user, action, and date and time. For attempts expected to be "Blocked", mark Yes if the system blocked the attempt.</p>
<table>
    <tr><th>No.</th><th>Transaction / Attempt</th><th>Performed By</th><th>Expected Result</th><th>Result (Yes/No)</th><th>Remarks</th></tr>
    @foreach ($e4['rows'] as $i => $r)
        <tr><td>{{ $i + 1 }}</td><td>{{ $r['transaction'] }}</td><td>{{ $r['by'] }}</td><td>{{ $r['expected'] }}</td><td>{{ $box(($r['result'] ?? '') === 'yes') }} Yes {{ $box(($r['result'] ?? '') === 'no') }} No</td><td>{{ $r['remarks'] }}</td></tr>
    @endforeach
</table>
@php($a = $sc['e4']['audit'])
@php($x = $sc['e4']['access'])
<p>Audit trail completeness = (No. of "Yes" among the "Logged" items ÷ No. of "Logged" items) × 100 = <strong>{{ $a['of'] ? $a['yes'].' ÷ '.$a['of'].' = '.$a['percent'].'%' : '–' }}</strong></p>
<p>Access control compliance = (No. of "Yes" among the "Blocked" items ÷ No. of "Blocked" items) × 100 = <strong>{{ $x['of'] ? $x['yes'].' ÷ '.$x['of'].' = '.$x['percent'].'%' : '–' }}</strong></p>
<p>Checked by: <strong>{{ $e4['checked_by'] }}</strong> &nbsp;&nbsp; Verified by: <strong>{{ $e4['verified_by'] }}</strong></p>
