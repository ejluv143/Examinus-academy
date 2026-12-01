@php
    $p = $data['participant'];
    $sc = $scores;
    $scale = \App\Support\InstrumentTemplates::INTERPRETATION;
@endphp
<h1>USABILITY TEST</h1>
<p class="center"><strong>{{ $data['system'] }}</strong></p>
<p class="center">Institution: {{ $data['institution'] }}</p>
<p>Participant Name/Code: <strong>{{ $p['name'] }}</strong> &nbsp;&nbsp; Date: <strong>{{ $date($p['date']) }}</strong></p>
<p>Participant Role: @foreach ($data['roles'] as $r){{ $box(($p['role'] ?? '') === $r['name']) }} {{ $r['name'] }} &nbsp;@endforeach</p>
<p>Device/Browser Used: <strong>{{ $p['device'] }}</strong> &nbsp;&nbsp; Facilitator/Observer: <strong>{{ $p['facilitator'] }}</strong></p>

<h2>1. Purpose</h2>
<p>{{ $data['purpose'] }}</p>

<h2>2. Instructions to the Participant</h2>
<ol>
    <li>You will be asked to perform tasks relevant to your assigned role.</li>
    <li>Please perform each task as you normally would. The facilitator may repeat a task instruction but should not guide you through the steps unless assistance is necessary.</li>
    <li>Use only the sample/test records prepared for the evaluation. Do not enter real confidential information.</li>
    <li>The observer will record the task result and any difficulty encountered.</li>
    <li>After the tasks, answer the usability feedback statements based on your experience.</li>
</ol>

<h2>3. Task-Based Usability Test</h2>
<p>Facilitator: Present the task scenario without explaining the navigation steps. Observer: Record the participant's result and any issue. Administer only the tasks applicable to the participant's role.</p>
@foreach ($data['roles'] as $ri => $role)
    <h3>{{ chr(65 + ($ri % 26)) }}. {{ $role['name'] }} Tasks</h3>
    <table>
        <tr><th>Task ID</th><th>Task Scenario</th><th>Expected Outcome</th></tr>
        @foreach ($role['tasks'] as $t)<tr><td>{{ $t['id'] }}</td><td>{{ $t['scenario'] }}</td><td>{{ $t['expected'] }}</td></tr>@endforeach
    </table>
@endforeach

<h2>4. Observer's Task Record</h2>
<p>Mark Completed if the expected outcome is reached without assistance; Assisted if help is needed; and Not Completed if the expected outcome is not reached.</p>
<table>
    <tr><th>Task ID</th><th>Task Result</th><th>Navigation Difficulty?</th><th>Observed Difficulty / Comments</th></tr>
    @foreach ($data['roles'] as $role)@foreach ($role['tasks'] as $t)
        <tr><td>{{ $t['id'] }}</td>
            <td>{{ $box(($t['result'] ?? '') === 'completed') }} Completed &nbsp; {{ $box(($t['result'] ?? '') === 'assisted') }} Assisted &nbsp; {{ $box(($t['result'] ?? '') === 'not_completed') }} Not Completed</td>
            <td>{{ $box(($t['difficulty'] ?? '') === 'yes') }} Yes &nbsp; {{ $box(($t['difficulty'] ?? '') === 'no') }} No</td>
            <td>{{ $t['comments'] }}</td></tr>
    @endforeach @endforeach
</table>

<h2>5. Post-Test Usability Feedback</h2>
<p>Instructions: After completing the assigned tasks, check one response for each statement.</p>
<p>5 – Strongly Agree | 4 – Agree | 3 – Neutral | 2 – Disagree | 1 – Strongly Disagree</p>
<table>
    <tr><th>No.</th><th>Usability Statement</th>@foreach ([5, 4, 3, 2, 1] as $n)<th class="c">{{ $n }}</th>@endforeach</tr>
    @foreach ($data['statements'] as $i => $s)<tr><td>{{ $i + 1 }}</td><td>{{ $s['text'] }}</td>@foreach ([5, 4, 3, 2, 1] as $n)<td class="c">{{ $box((int) ($s['rating'] ?? 0) === $n) }}</td>@endforeach</tr>@endforeach
</table>

<h2>6. Participant Comments and Suggestions</h2>
<p><strong>Which part of the system was easiest for you to use?</strong><br>{{ $nl($data['comments']['easiest']) }}</p>
<p><strong>Which part was difficult or confusing?</strong><br>{{ $nl($data['comments']['difficult']) }}</p>
<p><strong>What changes or improvements would you suggest?</strong><br>{{ $nl($data['comments']['improve']) }}</p>
<p><strong>Other comments:</strong><br>{{ $nl($data['comments']['other']) }}</p>

<h2>7. Scoring and Interpretation</h2>
<p>Compute the weighted mean for each feedback statement and the overall usability result using the scoring guide adopted in the study.</p>
<table>
    <tr><th>Scale</th><th>Mean Range</th><th>Verbal Description</th><th>Interpretation</th></tr>
    @foreach ($scale as [$n, $range, $verbal, $interp])<tr><td>{{ $n }}</td><td>{{ $range }}</td><td>{{ $verbal }}</td><td>{{ $interp }}</td></tr>@endforeach
</table>
<div class="formula"><strong>Weighted Mean = Σ(f × x) ÷ N</strong><br>Where: f = number of responses for each scale; x = scale value; N = total number of responses.</div>
<table>
    <tr><th>Result</th><th>Value</th></tr>
    <tr><td>Overall weighted mean</td><td>{{ $mean2($sc['mean']) }}@if ($sc['reading']) — {{ $sc['reading'][0] }} ({{ $sc['reading'][1] }})@endif</td></tr>
    <tr><td>Tasks completed</td><td>{{ $sc['tasks']['completed'] }} of {{ $sc['tasks_total'] }} ({{ $sc['percent']['completed'] }}%)</td></tr>
    <tr><td>Tasks completed with assistance</td><td>{{ $sc['tasks']['assisted'] }} of {{ $sc['tasks_total'] }} ({{ $sc['percent']['assisted'] }}%)</td></tr>
    <tr><td>Tasks not completed</td><td>{{ $sc['tasks']['not_completed'] }} of {{ $sc['tasks_total'] }} ({{ $sc['percent']['not_completed'] }}%)</td></tr>
</table>

<h2>8. Facilitator / Observer Notes</h2>
<p>{{ $nl($data['notes']) }}</p>
<table class="sig">
    <tr><td class="k">Facilitator/Observer</td><td>{{ $data['signoff']['facilitator'] }}</td><td class="k">Date</td><td>{{ $date($data['signoff']['facilitator_date']) }}</td></tr>
    <tr><td class="k">Participant</td><td>{{ $data['signoff']['participant'] }}</td><td class="k">Date</td><td>{{ $date($data['signoff']['participant_date']) }}</td></tr>
</table>
