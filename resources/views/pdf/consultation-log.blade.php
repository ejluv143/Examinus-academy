<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Consultation log, Team {{ $team->alias }}</title>
    <style>
        @page { margin: 40px 44px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #111; }
        h1 { font-size: 17pt; margin: 0 0 4px; } h2 { font-size: 12pt; margin: 18px 0 6px; }
        .meta { color: #555; font-size: 9pt; margin-bottom: 10px; }
        table { border-collapse: collapse; width: 100%; } th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; } th { background: #eee; }
        .right { text-align: right; } .small { font-size: 8.5pt; color: #555; }
    </style>
</head>
<body>
    <h1>Consultation log</h1>
    <div class="meta">Team {{ $team->alias }} · {{ $project->title ?: 'Untitled proposal' }} · Adviser: {{ $adviser?->name ?? 'not assigned' }}<br>
        {{ $sessions->count() }} {{ \Illuminate\Support\Str::plural('consultation', $sessions->count()) }} · {{ \App\Models\Consultation::formatMinutes($totalMinutes) ?: '0 min' }} in total · Times in {{ str_replace('_', ' ', $tz) }} · Exported {{ now()->timezone($tz)->format('M j, Y g:i A') }}</div>

    <table>
        <thead><tr><th>Date</th><th>Start</th><th>End</th><th>Duration</th><th>Topic</th><th>Present</th><th>Absent</th><th>Notes</th></tr></thead>
        <tbody>
            @forelse ($sessions as $s)
                <tr>
                    <td>{{ $s['date'] }}</td><td>{{ $s['start'] ?? '—' }}</td><td>{{ $s['end'] ?? '—' }}</td><td>{{ $s['duration'] ?: '—' }}</td>
                    <td>{{ $s['topic'] ?: '—' }}<div class="small">{{ $s['mode'] }}</div></td>
                    <td>{{ implode(', ', $s['present']) ?: '—' }}</td><td>{{ implode(', ', $s['absent']) ?: '—' }}</td><td>{{ $s['notes'] ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No consultations recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Attendance summary</h2>
    <table>
        <thead><tr><th>Student</th><th>Role</th><th class="right">Attended</th><th class="right">Rate</th><th class="right">Time in consultation</th></tr></thead>
        <tbody>
            @foreach ($summary as $m)
                <tr><td>{{ $m['name'] }}</td><td>{{ $m['role'] }}</td><td class="right">{{ $m['attended'] }} of {{ $m['total'] }}</td><td class="right">{{ $m['total'] ? $m['percent'].'%' : '—' }}</td><td class="right">{{ $m['minutes'] ? \App\Models\Consultation::formatMinutes($m['minutes']) : '—' }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
