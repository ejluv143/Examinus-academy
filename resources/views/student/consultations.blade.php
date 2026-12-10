@php
    $fmt = fn ($t) => $t?->timezone($tz)->format('g:i A');
    $canStart = $adviser !== null && ! $live;
@endphp
<x-app-layout>
    <x-slot name="title">Consultations</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Consultations</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Meet your adviser as a group, press Start when the meeting begins and End when it finishes. The times are recorded by the server, so nobody types them in. Everyone who was there is counted present.</p>
            </div>
            <div class="flex flex-wrap gap-space-xs">
                <a href="{{ route('student.consultations.export', 'csv') }}" data-no-loader class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant hover:bg-surface-container">Export CSV</a>
                <a href="{{ route('student.consultations.export', 'pdf') }}" data-no-loader class="rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface hover:bg-on-surface">Export PDF</a>
            </div>
        </div>

        <p class="mt-space-sm font-body-sm text-body-sm text-secondary">
            Team {{ $team->alias }} · Adviser: {{ $adviser?->name ?? 'not assigned yet' }} ·
            <span class="{{ $month >= $required ? 'text-emerald-700' : '' }}">{{ $month }} of {{ $required }} this month</span> · Times shown in {{ str_replace('_', ' ', $tz) }}
        </p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @if (! $adviser)
            <div class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">Your team has no adviser yet. A coordinator assigns one, and then you can record consultations.</div>
        @endif

        @if ($live)
            {{-- A session is running --}}
            <section class="mt-space-lg rounded-2xl bg-surface-container-low p-space-lg ring-1 ring-outline-variant/40"
                     x-data="{ start: Date.parse('{{ $live->started_at->toIso8601String() }}'), skew: Date.parse('{{ now()->toIso8601String() }}') - Date.now(), now: Date.now(), confirmCancel: false,
                               get elapsed() { const s = Math.max(0, Math.floor((this.now + this.skew - this.start) / 1000)); return [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map(n => String(n).padStart(2, '0')).join(':'); } }"
                     x-init="setInterval(() => now = Date.now(), 1000)">
                <div class="flex flex-wrap items-center justify-between gap-space-md">
                    <div>
                        <div class="flex items-center gap-space-xs font-label-md text-label-md font-semibold text-emerald-700"><span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-600"></span></span>In progress</div>
                        <div class="mt-1 font-body-sm text-body-sm text-secondary">Started {{ $fmt($live->started_at) }}{{ $live->topic ? ' · '.$live->topic : '' }}</div>
                    </div>
                    <div class="font-heading text-[40px] font-extrabold tabular-nums tracking-tight text-on-surface" x-text="elapsed" aria-label="Time elapsed">00:00:00</div>
                </div>

                <h2 class="mt-space-lg font-heading text-[16px] font-semibold text-on-surface">Who is here</h2>
                <ul class="mt-space-xs divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @foreach ($team->activeMembers as $m)
                        @php $here = in_array($m->id, $presentIds, true); $checked = $live->attendances->firstWhere('team_member_id', $m->id); @endphp
                        <li class="flex items-center justify-between gap-space-sm py-space-sm">
                            <div><span class="font-body-md text-body-md font-medium text-on-surface">{{ $m->user->name }}{{ $m->id === $me?->id ? ' (you)' : '' }}</span> <span class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</span></div>
                            @if ($here)
                                <div class="flex items-center gap-space-sm">
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-emerald-800">Present {{ $fmt($checked->checked_in_at) }}</span>
                                    @if ($m->user_id !== $live->started_by)
                                        <form method="POST" action="{{ route('student.consultations.absent', $live) }}">@csrf @method('DELETE')<input type="hidden" name="member" value="{{ $m->id }}"><button class="font-label-md text-label-md font-semibold text-rose-700 hover:underline">Undo</button></form>
                                    @endif
                                </div>
                            @else
                                <form method="POST" action="{{ route('student.consultations.present', $live) }}">@csrf<input type="hidden" name="member" value="{{ $m->id }}"><button class="rounded-full px-space-md py-1 font-label-md text-label-md font-semibold text-primary ring-1 ring-primary hover:bg-primary-fixed/40">Mark present</button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('student.consultations.end', $live) }}" class="mt-space-lg space-y-space-sm">
                    @csrf
                    <label for="notes" class="font-label-md text-[13px] font-medium text-on-surface">Notes <span class="text-outline">(optional: what was discussed and agreed)</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="3000" class="w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:outline-none focus:ring-2 focus:ring-primary">{{ old('notes') }}</textarea>
                    <div class="flex flex-wrap items-center gap-space-sm">
                        <button class="rounded-full bg-primary px-space-lg py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">End consultation</button>
                        <button type="button" x-show="! confirmCancel" @click="confirmCancel = true" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-rose-700 hover:bg-surface-container">Started by mistake</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('student.consultations.cancel', $live) }}" x-show="confirmCancel" x-cloak x-transition class="mt-space-sm flex flex-wrap items-center gap-space-sm rounded-lg bg-rose-50 p-space-sm text-rose-900">
                    @csrf @method('DELETE')
                    <span class="font-body-md text-body-md">Discard this consultation? It will not be counted or exported.</span>
                    <button class="rounded-full bg-rose-700 px-space-md py-1 font-label-md text-label-md font-semibold text-white">Discard</button>
                    <button type="button" @click="confirmCancel = false" class="font-label-md text-label-md font-semibold">Keep it</button>
                </form>
            </section>
        @else
            {{-- Nothing running: start one --}}
            <form method="POST" action="{{ route('student.consultations.start') }}" class="mt-space-lg rounded-2xl bg-surface-container-low p-space-lg ring-1 ring-outline-variant/40">
                @csrf
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Start a consultation</h2>
                <p class="mt-1 font-body-sm text-body-sm text-secondary">The clock starts the moment you press the button.</p>

                <div class="mt-space-md">
                    <label for="topic" class="font-label-md text-[13px] font-medium text-on-surface">Topic <span class="text-outline">(optional)</span></label>
                    <input id="topic" name="topic" value="{{ old('topic') }}" maxlength="160" placeholder="For example: Chapter 3 methodology" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:outline-none focus:ring-2 focus:ring-primary">
                </div>

                <fieldset class="mt-space-md">
                    <legend class="font-label-md text-[13px] font-medium text-on-surface">Who is here</legend>
                    <div class="mt-1 flex flex-wrap gap-x-space-lg gap-y-1">
                        @foreach ($team->activeMembers as $m)
                            <label class="flex items-center gap-1.5 font-body-md text-body-md text-on-surface">
                                @if ($m->id === $me?->id)<input type="checkbox" checked disabled class="h-4 w-4 rounded border-outline-variant text-primary">You
                                @else<input type="checkbox" name="present[]" value="{{ $m->id }}" @checked(in_array($m->id, (array) old('present', []))) class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-0">{{ $m->user->name }}@endif
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 font-body-sm text-body-sm text-outline">You can mark the others present while the meeting runs.</p>
                </fieldset>

                <button @disabled(! $canStart) class="mt-space-lg rounded-full bg-primary px-space-lg py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90 disabled:opacity-50">Start consultation</button>
            </form>
        @endif

        <h2 class="mt-space-xl font-heading text-[18px] font-semibold text-on-surface">Attendance</h2>
        <div class="mt-space-xs overflow-x-auto">
            <table class="w-full min-w-[520px] border-y border-outline-variant/40 font-body-md text-body-md">
                <thead><tr class="text-left font-label-md text-label-md text-secondary"><th class="py-space-xs">Student</th><th class="py-space-xs text-right">Attended</th><th class="py-space-xs text-right">Rate</th><th class="py-space-xs text-right">Time in consultation</th></tr></thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @foreach ($summary as $row)
                        <tr><td class="py-space-xs text-on-surface">{{ $row['name'] }} <span class="text-secondary">{{ $row['role'] }}</span></td>
                            <td class="py-space-xs text-right font-data-tabular text-data-tabular">{{ $row['attended'] }} of {{ $row['total'] }}</td>
                            <td class="py-space-xs text-right font-data-tabular text-data-tabular {{ $row['total'] > 0 && $row['percent'] < 60 ? 'text-rose-700' : '' }}">{{ $row['total'] ? $row['percent'].'%' : '—' }}</td>
                            <td class="py-space-xs text-right font-data-tabular text-data-tabular">{{ $row['minutes'] ? \App\Models\Consultation::formatMinutes($row['minutes']) : '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="mt-space-xl font-heading text-[18px] font-semibold text-on-surface">Past consultations <span class="font-body-md text-body-md font-normal text-secondary">{{ $sessions->count() }} · {{ \App\Models\Consultation::formatMinutes($totalMinutes) ?: '0 min' }} in total</span></h2>
        <ul class="mt-space-xs divide-y divide-outline-variant/40 border-y border-outline-variant/40">
            @forelse ($sessions as $s)
                <li class="py-space-md">
                    <div class="flex flex-wrap items-baseline justify-between gap-space-xs">
                        <div class="font-title-md text-[15px] font-semibold text-on-surface">{{ $s['date'] }}{{ $s['topic'] ? ' · '.$s['topic'] : '' }}</div>
                        <div class="font-data-tabular text-data-tabular text-secondary">{{ $s['start'] ? $s['start'].' to '.$s['end'].' · '.$s['duration'] : $s['mode'] }}</div>
                    </div>
                    <div class="mt-1 font-body-sm text-body-sm text-secondary">Present: {{ implode(', ', $s['present']) ?: 'nobody recorded' }}@if ($s['absent']) · Absent: {{ implode(', ', $s['absent']) }}@endif</div>
                    @if ($s['notes'])<p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $s['notes'] }}</p>@endif
                </li>
            @empty
                <li class="py-space-md font-body-md text-body-md text-secondary">No consultations recorded yet. Start one when you next meet your adviser.</li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
