@php($sum = $scores)
<h1>Functional Test Case Form</h1>
<p class="center"><strong>{{ $data['system'] }}</strong></p>
@if (filled($data['basis']))<p class="muted">Basis: {{ $data['basis'] }}</p>@endif

<h2>Test Session Details</h2>
<table>
    <tr><th>Item</th><th>Entry</th></tr>
    <tr><td class="k">Test date</td><td>{{ $date($data['session']['test_date']) }}</td></tr>
    <tr><td class="k">Tester/s</td><td>{{ $data['session']['testers'] }}</td></tr>
    <tr><td class="k">System version / build</td><td>{{ $data['session']['version'] }}</td></tr>
    <tr><td class="k">System URL</td><td>{{ $data['session']['url'] }}</td></tr>
    <tr><td class="k">Browser and device</td><td>{{ $data['session']['browser'] }}</td></tr>
    <tr><td class="k">Network condition</td><td>@foreach (['School network (wired)', 'School Wi-Fi', 'Outside internet (e.g., mobile data)'] as $n){{ $box(in_array($n, $data['session']['network'] ?? [], true)) }} {{ $n }} &nbsp; @endforeach</td></tr>
    <tr><td class="k">Test data source</td><td>{{ $data['session']['test_data'] }}</td></tr>
</table>

<h2>How to Use This Form</h2>
<ol>
    <li>Fill in the Test Session Details above.</li>
    <li>Check the Preconditions, then follow the Test Steps in order for each test case.</li>
    <li>Write what the system actually did under Actual Output.</li>
    <li>Tick PASS if the actual output matches the expected output. Otherwise tick FAIL.</li>
    <li>For a FAIL, describe the problem under Notes/Fix (add the screenshot file name). After the fix, retest and record the result in the Unit Testing Log (Table 2).</li>
    <li>When all cases are done, fill in the Summary of Functional Testing (Table 1).</li>
</ol>

<h2>Actual Test Setup</h2>
<table>
    <tr><th>Component</th><th>Setup</th></tr>
    @foreach ($data['setup'] as $row)<tr><td class="k">{{ $row['component'] }}</td><td>{{ $nl($row['setup']) }}</td></tr>@endforeach
</table>

<h2>Summary of Functional Testing</h2>
<table>
    <tr><th>Functional Module</th><th class="c">Test Scenarios Planned</th><th class="c">Passed</th><th class="c">Pass Rate (%)</th><th>Validation Outcome</th></tr>
    @foreach ($sum['rows'] as $r)<tr><td>{{ $r['name'] }}</td><td class="c">{{ $r['planned'] }}</td><td class="c">{{ $r['passed'] }}</td><td class="c">{{ $r['rate'] }}</td><td>{{ $r['outcome'] }}</td></tr>@endforeach
    <tr><th>{{ $sum['total']['name'] }}</th><th class="c">{{ $sum['total']['planned'] }}</th><th class="c">{{ $sum['total']['passed'] }}</th><th class="c">{{ $sum['total']['rate'] }}</th><th>{{ $sum['total']['outcome'] }}</th></tr>
</table>
<p class="caption">Table 1. Summary of Functional Requirement Testing (N = {{ $sum['total']['planned'] }} scenarios)</p>

<h2>Test Cases</h2>
@foreach ($data['modules'] as $mi => $module)
    <h3>{{ chr(65 + ($mi % 26)) }}. {{ $module['name'] }}</h3>
    @foreach ($module['cases'] as $case)
        <table class="case">
            <tr><td class="k">Test Case ID</td><td>{{ $case['id'] }}</td></tr>
            <tr><td class="k">Module</td><td>{{ $case['module'] }}</td></tr>
            <tr><td class="k">Preconditions</td><td>{{ $nl($case['preconditions']) }}</td></tr>
            <tr><td class="k">Test Steps</td><td>{{ $nl($case['steps']) }}</td></tr>
            <tr><td class="k">Expected Output</td><td>{{ $nl($case['expected']) }}</td></tr>
            <tr><td class="k">Actual Output</td><td>{{ $nl($case['actual']) }}</td></tr>
            <tr><td class="k">Status (PASS/FAIL)</td><td>{{ $box(($case['status'] ?? '') === 'pass') }} PASS &nbsp;&nbsp; {{ $box(($case['status'] ?? '') === 'fail') }} FAIL</td></tr>
            <tr><td class="k">Notes/Fix</td><td>{{ $nl($case['notes']) }}</td></tr>
        </table>
    @endforeach
@endforeach

<h2>Unit Testing Log by Development Iteration</h2>
<p>Write PASS or FAIL for each iteration. Use the notes column for the problem found and the fix applied.</p>
<table>
    <tr><th>Component / Function</th><th class="c">Iteration 1 (Prototype)</th><th class="c">Iteration 2 (Refinement)</th><th class="c">Iteration 3 (Final)</th><th>Notes / Fixes Applied</th></tr>
    @foreach ($data['log'] as $r)<tr><td>{{ $r['component'] }}</td><td class="c">{{ $r['i1'] }}</td><td class="c">{{ $r['i2'] }}</td><td class="c">{{ $r['i3'] }}</td><td>{{ $r['notes'] }}</td></tr>@endforeach
</table>
<p class="caption">Table 2. Unit Testing Result by Development Iteration</p>

<h2>Sign-Off</h2>
<table class="sig">
    <tr><th>Role</th><th>Name</th><th>Signature</th><th>Date</th></tr>
    @foreach ($data['signoff'] as $s)<tr><td>{{ $s['role'] }}</td><td>{{ $s['name'] }}</td><td></td><td>{{ $date($s['date']) }}</td></tr>@endforeach
</table>
