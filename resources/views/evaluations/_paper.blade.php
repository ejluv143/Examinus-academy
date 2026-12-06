{{-- The official Capstone Final Defense Evaluation Form (SIC), laid out like the paper copy. --}}
@php
    $students = $team->activeMembers->values();
    $project = $team->project;
    $canEdit = $myParts->isNotEmpty() && ! $issued;
    $mineKeys = $myParts->pluck('key')->all();
    $b = 'border border-slate-800';
    $th = $b.' bg-white px-2 py-1.5 text-center text-[13px] font-bold';
    $td = $b.' px-2 py-1 text-[13px]';
    $titles = ['output' => 'Capstone project output - group grade (60%)', 'oral' => 'Individual oral examination grade - 20%', 'skills' => 'Skills test 20%'];
    $totalLabels = ['output' => 'Capstone Project Output (60%)', 'oral' => 'Individual Rating (20%)', 'skills' => 'Skills Test (20%)'];
    $input = 'w-full min-w-[3.5rem] bg-transparent px-1 py-1 text-center text-[13px] text-slate-900 outline-none focus:bg-amber-50 focus:ring-2 focus:ring-inset focus:ring-sky-500';
    $rows = collect($summary['students'])->keyBy(fn ($r) => $r['member']->id);
    $count = max($students->count(), 1);
    $partKeys = collect($profile['parts'])->pluck('key');
    // A student's total from the scores in so far: it is provisional until every panelist has finished.
    $provisional = fn ($r) => $r['total'] ?? ($partKeys->every(fn ($k) => ($r['values'][$k] ?? null) !== null) ? round($partKeys->sum(fn ($k) => $r['values'][$k]), 2) : null);
    $avg = fn ($key) => round(collect($summary['students'])->sum(fn ($r) => $r['values'][$key] ?? 0) / $count, 2);
    $haveAll = collect($summary['students'])->isNotEmpty() && collect($summary['students'])->every(fn ($r) => $provisional($r) !== null);
    $grand = $haveAll ? round($avg('output') + $avg('oral') + $avg('skills'), 2) : null;
    $partial = ! $summary['issued'] && ! $summary['ready'];
@endphp
<div class="mt-space-md rounded-lg bg-white p-4 text-slate-900 shadow-sm ring-1 ring-black/10 md:p-8">
    <div class="flex items-center justify-between gap-4">
        <img src="{{ asset('images/sic-logo.png') }}" alt="San Isidro College seal" class="h-16 w-16 object-contain">
        <div class="text-center leading-snug">
            <div class="text-lg font-bold tracking-wide">SAN ISIDRO COLLEGE</div>
            <div class="text-sm">CITY OF MALAYBALAY</div>
            <div class="text-sm">SCHOOL OF INFORMATION TECHNOLOGY</div>
        </div>
        <img src="{{ asset('images/bsit-logo.png') }}" alt="School of Information Technology seal" class="h-16 w-16 object-contain">
    </div>

    <h1 class="mt-4 text-center text-[15px] font-bold">EVALUATION FOR CAPSTONE FINAL DEFENSE</h1>

    <div class="mt-1 overflow-x-auto">
        <table class="w-full min-w-[36rem] border-collapse">
            <tr>
                <td class="{{ $td }} w-[11%]">CODE:</td><td class="{{ $td }} w-[13%]">{{ $project?->code }}</td>
                <td class="{{ $td }} w-[15%]">DESCRIPTION:</td><td class="{{ $td }}"></td>
                <td class="{{ $td }} w-[7%]">YEAR:</td><td class="{{ $td }} w-[8%]"></td>
                <td class="{{ $td }} w-[7%]">A.Y.:</td><td class="{{ $td }} w-[11%]">{{ $team->term?->school_year }}</td>
            </tr>
            <tr><td class="{{ $td }}" colspan="2">CAPSTONE TITLE:</td><td class="{{ $td }}" colspan="6">{{ $project?->title }}</td></tr>
            <tr><td class="{{ $td }} text-center" colspan="8">SCHEDULE OF ORAL DEFENSE</td></tr>
            <tr>
                <td class="{{ $td }} text-right">DATE:</td><td class="{{ $td }}" colspan="2">{{ $defense->scheduled_at->format('F j, Y') }}</td>
                <td class="{{ $td }} text-right">TIME:</td><td class="{{ $td }}" colspan="2">{{ $defense->scheduled_at->format('g:i A') }}</td>
                <td class="{{ $td }} text-right">VENUE:</td><td class="{{ $td }}">{{ $defense->venue }}</td>
            </tr>
        </table>
        <table class="w-full min-w-[36rem] border-collapse">
            <tr><td class="{{ $td }} w-[62%] text-center">NAME OF STUDENTS</td><td class="{{ $td }} text-center">STUDENT NO.</td></tr>
            @foreach (range(0, 4) as $i)
                <tr><td class="{{ $td }} h-8">{{ $i + 1 }}. {{ $students[$i]->user->name ?? '' }}</td><td class="{{ $td }}">{{ $students[$i]->user->student_no ?? '' }}</td></tr>
            @endforeach
        </table>
    </div>

    @if ($canEdit)
        <form method="POST" action="{{ route('evaluations.save', $defense) }}">
            @csrf
            @foreach ($profile['parts'] as $part)
                @continue(! in_array($part['key'], $mineKeys, true) || empty($part['items']))
                @php $cols = $part['shared'] ? [['id' => 0, 'name' => 'Rating']] : $students->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name])->all(); @endphp
                <h2 class="mt-7 text-[13px] font-bold uppercase">{{ $titles[$part['key']] ?? $part['label'] }}</h2>
                <div class="mt-1 overflow-x-auto" x-data="{ totals: {}, calc() { const t = {}; this.$root.querySelectorAll('input[data-col]').forEach(i => { t[i.dataset.col] = (t[i.dataset.col] || 0) + (parseFloat(i.value) || 0); }); this.totals = t; } }" x-init="calc()">
                    <table class="w-full min-w-[36rem] border-collapse">
                        <thead>
                            <tr>
                                <th class="{{ $th }}">Criteria</th>
                                <th class="{{ $th }} w-24">{{ $part['shared'] ? 'Weight (%)' : 'Points' }}</th>
                                @foreach ($cols as $col)
                                    <th class="{{ $th }} {{ $part['shared'] ? 'w-28' : 'min-w-[6rem]' }} font-normal">@if ($part['shared']) <span class="font-bold">Rating</span> @else <span class="block border-b-2 border-slate-900 pb-0.5 text-[11px] font-semibold leading-tight">{{ $col['name'] }}</span><span class="text-[12px]">Name</span> @endif</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($part['items'] as $item)
                                <tr>
                                    <td class="{{ $td }}">{{ $item['label'] }}</td>
                                    <td class="{{ $td }} text-center">{{ $part['shared'] ? '' : '/' }}{{ $item['max'] }}</td>
                                    @foreach ($cols as $col)
                                        <td class="{{ $b }} p-0">
                                            <input type="number" data-col="{{ $col['id'] }}" @input="calc()" name="scores[{{ $part['key'] }}][{{ $item['key'] }}]{{ $part['shared'] ? '' : '['.$col['id'].']' }}" min="0" max="{{ $item['max'] }}" step="0.25" aria-label="{{ $item['label'] }}{{ $part['shared'] ? '' : ' for '.$col['name'] }}"
                                                value="{{ old('scores.'.$part['key'].'.'.$item['key'].($part['shared'] ? '' : '.'.$col['id']), $values[$part['key'].'|'.$item['key'].'|'.$col['id']] ?? '') }}" class="{{ $input }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <td class="{{ $td }} text-right font-bold text-red-600" colspan="2">TOTAL SCORE</td>
                                @foreach ($cols as $col)<td class="{{ $td }} text-center font-semibold" x-text="(totals['{{ $col['id'] }}'] ?? 0)"></td>@endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-1 text-[13px] italic">| Total Score | /{{ $part['max'] }} |</p>
                <p class="text-[13px] italic">Formula for {{ $part['max'] }}% Contribution: (Total Score / {{ $part['max'] }}) x {{ $part['max'] }}</p>
            @endforeach
            <button class="mt-6 rounded-md bg-sky-700 px-6 py-2 text-sm font-semibold text-white transition-colors hover:bg-sky-800">Save my scores</button>
        </form>
    @endif

    <h2 class="mt-8 text-[13px] font-bold uppercase">Total</h2>
    <div class="mt-1 overflow-x-auto">
        <table class="w-full min-w-[36rem] border-collapse">
            <thead>
                <tr>
                    <th class="{{ $th }}">Criteria</th><th class="{{ $th }} w-24">Points</th>
                    @foreach ($students as $m)<th class="{{ $th }} min-w-[6rem] font-normal"><span class="block border-b-2 border-slate-900 pb-0.5 text-[11px] font-semibold leading-tight">{{ $m->user->name }}</span><span class="text-[12px]">Name</span></th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($profile['parts'] as $part)
                    <tr>
                        <td class="{{ $td }}">{{ $totalLabels[$part['key']] ?? $part['label'] }}</td><td class="{{ $td }} text-center">{{ $part['max'] }}</td>
                        @foreach ($students as $m)<td class="{{ $td }} text-center">{{ $fmt($rows[$m->id]['values'][$part['key']] ?? null) }}</td>@endforeach
                    </tr>
                @endforeach
                <tr>
                    <td class="{{ $td }} text-right font-bold text-red-600" colspan="2">TOTAL SCORE (FOR INDIVIDUAL GRADE)</td>
                    @foreach ($students as $m)<td class="{{ $td }} text-center font-semibold">{{ $fmt($provisional($rows[$m->id])) }}</td>@endforeach
                </tr>
                <tr>
                    <td class="{{ $td }} text-right font-bold" colspan="2">VERDICT</td>
                    @foreach ($students as $m)
                        @php $v = $rows[$m->id]['verdict'] ?? null; @endphp
                        <td class="{{ $td }} text-center">@if ($v)<span class="rounded-full px-2 py-0.5 text-[12px] font-semibold {{ $verdictTone($v) }}">{{ $v }}</span>@else <span class="text-[12px] text-slate-500">Waiting for scores</span>@endif</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>

    <h2 class="mt-7 text-[13px] font-bold uppercase text-red-600 underline">Grand total</h2>
    <div class="mt-1 overflow-x-auto">
        <table class="w-full min-w-[30rem] border-collapse">
            <thead><tr><th class="{{ $th }}">Criteria</th><th class="{{ $th }} w-24">Points</th><th class="{{ $th }}"></th><th class="{{ $th }} w-40 font-normal">GRAND TOTAL</th></tr></thead>
            <tbody>
                <tr><td class="{{ $td }}">Capstone project output</td><td class="{{ $td }} text-center">60</td><td class="{{ $td }}"></td><td class="{{ $td }} text-center">{{ $fmt($haveAll ? $avg('output') : null) }}</td></tr>
                <tr><td class="{{ $td }}">Average for Individual Rating</td><td class="{{ $td }} text-center">20</td><td class="{{ $td }} text-[12px]">Score / (total member count)</td><td class="{{ $td }} text-center">{{ $fmt($haveAll ? $avg('oral') : null) }}</td></tr>
                <tr><td class="{{ $td }}">Average for Skills Test</td><td class="{{ $td }} text-center">20</td><td class="{{ $td }} text-[12px]">Score / (total member count)</td><td class="{{ $td }} text-center">{{ $fmt($haveAll ? $avg('skills') : null) }}</td></tr>
                <tr><td class="{{ $td }} text-right font-bold text-red-600" colspan="3">GRAND TOTAL SCORE</td><td class="{{ $td }} text-center font-semibold">{{ $fmt($grand) }}</td></tr>
            </tbody>
        </table>
    </div>

    @if ($partial && ($grand !== null || $haveAll))<p class="mt-1 text-[12px] italic text-slate-600">Provisional: worked out from the scores in so far. It is final once every panelist has saved and the chair issues the verdict.</p>@endif

    <h2 class="mt-7 text-[13px] font-bold uppercase text-red-600 underline">Verdicts</h2>
    <p class="mt-1 text-[13px]">The verdict is a unanimous decision among the three members of the Capstone Project Oral Defense panel. Once issued, it is final and irrevocable.</p>
    <table class="mt-1 w-full border-collapse">
        @php $upper = 100; @endphp
        @foreach ($profile['bands'] as [$min, $label])
            <tr><td class="{{ $td }}"><span class="font-bold">{{ strtoupper($label) }}</span> · {{ $min }}{{ $upper > $min ? ' – '.$upper : '' }}@if ($loop->last) and below @endif</td></tr>
            @php $upper = $min - 1; @endphp
        @endforeach
    </table>
</div>
