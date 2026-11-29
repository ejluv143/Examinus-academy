@props(['log', 'live' => null, 'tz' => null])
@php
    $tz ??= config('academy.timezone');
    $summary = $log->summary();
    $sessions = $log->sessions()->reverse()->values();
@endphp

{{-- A team's consultations as the adviser and coordinator see them: who came, when it started and ended, and the notes. --}}
<div>
    @if ($live)
        <div class="flex items-center gap-space-xs rounded-lg bg-emerald-50 px-space-md py-space-sm font-body-md text-body-md font-semibold text-emerald-800 ring-1 ring-emerald-200">
            <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-600"></span></span>
            Consultation in progress since {{ $live->started_at->timezone($tz)->format('g:i A') }}{{ $live->topic ? ' · '.$live->topic : '' }}
            <span class="font-normal text-emerald-700">({{ $live->attendances->count() }} present so far)</span>
        </div>
    @endif

    <h3 class="mt-space-md font-heading text-[15px] font-semibold text-on-surface">Attendance</h3>
    <div class="mt-space-xs overflow-x-auto">
        <table class="w-full min-w-[480px] border-y border-outline-variant/40 font-body-md text-body-md">
            <thead><tr class="text-left font-label-md text-label-md text-secondary"><th class="py-space-xs">Student</th><th class="py-space-xs text-right">Attended</th><th class="py-space-xs text-right">Rate</th><th class="py-space-xs text-right">Time in consultation</th></tr></thead>
            <tbody class="divide-y divide-outline-variant/40">
                @foreach ($summary as $row)
                    <tr>
                        <td class="py-space-xs text-on-surface">{{ $row['name'] }} <span class="text-secondary">{{ $row['role'] }}</span></td>
                        <td class="py-space-xs text-right font-data-tabular text-data-tabular">{{ $row['attended'] }} of {{ $row['total'] }}</td>
                        <td class="py-space-xs text-right font-data-tabular text-data-tabular {{ $row['total'] > 0 && $row['percent'] < 60 ? 'font-semibold text-rose-700' : '' }}">{{ $row['total'] ? $row['percent'].'%' : '—' }}</td>
                        <td class="py-space-xs text-right font-data-tabular text-data-tabular">{{ $row['minutes'] ? \App\Models\Consultation::formatMinutes($row['minutes']) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h3 class="mt-space-lg font-heading text-[15px] font-semibold text-on-surface">Consultations <span class="font-body-md text-body-md font-normal text-secondary">{{ $sessions->count() }} · {{ \App\Models\Consultation::formatMinutes($log->totalMinutes()) ?: '0 min' }} in total</span></h3>
    <ul class="mt-space-xs divide-y divide-outline-variant/40 border-y border-outline-variant/40">
        @forelse ($sessions as $s)
            <li class="py-space-sm">
                <div class="flex flex-wrap items-baseline justify-between gap-space-xs">
                    <div class="font-body-md text-body-md font-semibold text-on-surface">{{ $s['date'] }}{{ $s['topic'] ? ' · '.$s['topic'] : '' }}</div>
                    <div class="font-data-tabular text-data-tabular text-secondary">{{ $s['start'] ? $s['start'].' to '.$s['end'].' · '.$s['duration'] : $s['mode'] }} · {{ count($s['present_ids']) }} of {{ $summary->count() }} present</div>
                </div>
                <div class="mt-0.5 font-body-sm text-body-sm text-secondary">Present: {{ implode(', ', $s['present']) ?: 'nobody recorded' }}@if ($s['absent']) · <span class="text-rose-700">Absent: {{ implode(', ', $s['absent']) }}</span>@endif</div>
                @if ($s['start'])<div class="font-body-sm text-body-sm text-outline">Recorded by the team, times stamped by the server</div>@endif
                @if ($s['notes'])<p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $s['notes'] }}</p>@endif
            </li>
        @empty
            <li class="py-space-sm font-body-md text-body-md text-secondary">No consultations recorded yet.</li>
        @endforelse
    </ul>
</div>
