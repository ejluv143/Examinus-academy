{{-- A system defense score sheet: laid out like the Capstone Final Defense form, filled with one project rubric (config/project_rubrics.php). --}}
@php
    $students = $team->activeMembers->values();
    $project = $team->project;
    $canEdit = $myParts->isNotEmpty() && ! $issued;
    // A reviewer who picked a panelist reads that panelist's own filled-in sheet; nothing to type.
    $viewing = ! $canEdit && ! empty($panelist);
    $parts = $profile['parts'];
    $combined = $defense->kind === \App\Models\Defense::COMBINED;
    $rows = collect($summary['students'])->keyBy(fn ($r) => $r['member']->id);
    $firstRow = collect($summary['students'])->first();
    // Every part counts for an equal share of the team's 100 points (scale); a rubric's own score is out of 100.
    $rawOf = fn ($part) => isset($firstRow['values'][$part['key']]) ? $firstRow['values'][$part['key']] / ($part['scale'] ?? 1) : null;
    $teamScore = $firstRow['total'] ?? (collect($parts)->every(fn ($p) => isset($firstRow['values'][$p['key']])) ? round(collect($parts)->sum(fn ($p) => $firstRow['values'][$p['key']]), 2) : null);
    $partial = ! $summary['issued'] && ! $summary['ready'];
    $b = 'border border-slate-800';
    $th = $b.' bg-white px-2 py-1.5 text-center text-[13px] font-bold';
    $td = $b.' px-2 py-1 text-[13px]';
    $input = 'w-full min-w-[3.5rem] bg-transparent px-1 py-1 text-center text-[13px] text-slate-900 outline-none focus:bg-amber-50 focus:ring-2 focus:ring-inset focus:ring-sky-500';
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

    <h1 class="mt-4 text-center text-[15px] font-bold">EVALUATION FOR SYSTEM DEFENSE</h1>
    <p class="text-center text-[13px] font-semibold">{{ $combined ? 'All rubrics (combined)' : $parts[0]['label'] }}</p>

    <div class="mt-1 overflow-x-auto">
        <table class="w-full min-w-[36rem] border-collapse">
            <tr>
                <td class="{{ $td }} w-[11%]">CODE:</td><td class="{{ $td }} w-[13%]">{{ $project?->code }}</td>
                <td class="{{ $td }} w-[15%]">DESCRIPTION:</td><td class="{{ $td }}"></td>
                <td class="{{ $td }} w-[7%]">YEAR:</td><td class="{{ $td }} w-[8%]"></td>
                <td class="{{ $td }} w-[7%]">A.Y.:</td><td class="{{ $td }} w-[11%]">{{ $team->term?->school_year }}</td>
            </tr>
            <tr><td class="{{ $td }}" colspan="2">PROJECT TITLE:</td><td class="{{ $td }}" colspan="6">{{ $project?->title }}</td></tr>
            <tr><td class="{{ $td }} text-center" colspan="8">SCHEDULE OF SYSTEM DEFENSE</td></tr>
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

    @if ($canEdit)<form method="POST" action="{{ route('evaluations.save', $defense) }}">@csrf @endif
    @foreach ($parts as $part)
        @php
            $max = 100;
            $raw = $rawOf($part);
            $deliverables = config('project_rubrics.'.($combined ? $part['key'] : substr($defense->kind, strlen(\App\Models\Defense::SYSTEM))).'.deliverables', []);
        @endphp
        <h2 class="mt-7 text-[13px] font-bold uppercase">{{ $part['label'] }} - group grade ({{ $max }}%)</h2>
        <div class="mt-1 overflow-x-auto" x-data="{ total: 0, calc() { let t = 0; this.$root.querySelectorAll('[data-pts]').forEach(i => { t += parseFloat(i.value) || 0; }); this.total = Math.round(t * 100) / 100; } }" x-init="calc()">
            <table class="w-full min-w-[36rem] border-collapse">
                <thead>
                    <tr><th class="{{ $th }}">Criteria</th><th class="{{ $th }} w-24">Weight (%)</th><th class="{{ $th }} w-28">Rating</th></tr>
                </thead>
                <tbody>
                    @foreach ($part['items'] as $i => $item)
                        @php $shown = $values[$part['key'].'|'.$item['key'].'|0'] ?? null; @endphp
                        <tr>
                            <td class="{{ $td }}">{{ $i + 1 }}. {{ $item['label'] }}</td>
                            <td class="{{ $td }} text-center">{{ rtrim(rtrim(number_format($item['max'], 2), '0'), '.') }}</td>
                            <td class="{{ $b }} p-0">
                                @if ($canEdit)
                                    <div class="flex items-center gap-1 px-1" x-data>
                                        <select aria-label="Pick a rating for {{ $item['label'] }}" @change="if ($event.target.value) { const i = $event.target.closest('td').querySelector('input[data-pts]'); i.value = Math.round({{ $item['max'] }} * $event.target.value / 5 * 100) / 100; i.dispatchEvent(new Event('input', { bubbles: true })); $event.target.value = ''; }" class="w-28 shrink-0 rounded border-0 bg-transparent py-1 pl-1 pr-5 text-[12px] text-slate-600 focus:ring-1 focus:ring-primary">
                                            <option value="">Pick…</option>
                                            @foreach ([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}">{{ $n }} · {{ $scale[$n][0] ?? $n }}</option>@endforeach
                                        </select>
                                        <input type="number" data-pts @input="calc()" name="scores[{{ $part['key'] }}][{{ $item['key'] }}]" min="0" max="{{ $item['max'] }}" step="0.25" aria-label="Rating for {{ $item['label'] }}, out of {{ $item['max'] }}" value="{{ old('scores.'.$part['key'].'.'.$item['key'], $shown ?? '') }}" class="{{ $input }}">
                                    </div>
                                @else
                                    <span class="block min-h-8 px-1 py-1.5 text-center text-[13px]">{{ $viewing && $shown !== null ? $fmt($shown) : '' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td class="{{ $td }} text-right font-bold text-red-600" colspan="2">TOTAL SCORE</td>
                        <td class="{{ $td }} text-center font-semibold">@if ($canEdit)<span x-text="total"></span>@else{{ $fmt($raw) }}@endif</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="mt-1 text-[13px] italic">| Total Score | /{{ $max }} |</p>
        <p class="text-[13px] italic">Formula for {{ $max }}% Contribution: (Total Score / {{ $max }}) x {{ $max }}</p>
        @if ($deliverables)
            <h2 class="mt-5 text-[13px] font-bold uppercase">Expected deliverables</h2>
            <ul class="mt-1 list-disc pl-6 text-[13px]">@foreach ($deliverables as $dl)<li>{{ $dl }}</li>@endforeach</ul>
        @endif
    @endforeach
    @if ($canEdit)<button class="mt-6 rounded-md bg-sky-700 px-6 py-2 text-sm font-semibold text-white transition-colors hover:bg-sky-800">Save my scores</button></form>@endif

    <h2 class="mt-8 text-[13px] font-bold uppercase">Total</h2>
    <div class="mt-1 overflow-x-auto">
        <table class="w-full min-w-[30rem] border-collapse">
            <thead><tr><th class="{{ $th }}">Criteria</th><th class="{{ $th }} w-24">Points</th><th class="{{ $th }} w-40">Team score</th></tr></thead>
            <tbody>
                @foreach ($parts as $p)<tr><td class="{{ $td }}">{{ $p['label'] }} (100%)</td><td class="{{ $td }} text-center">100</td><td class="{{ $td }} text-center">{{ $fmt($rawOf($p)) }}</td></tr>@endforeach
                <tr>
                    <td class="{{ $td }} text-right font-bold text-red-600" colspan="2">TOTAL SCORE (FOR THE SYSTEM)</td>
                    <td class="{{ $td }} text-center font-semibold">{{ $fmt($teamScore) }}</td>
                </tr>
                <tr>
                    <td class="{{ $td }} text-right font-bold" colspan="2">VERDICT</td>
                    @php $v = $firstRow['verdict'] ?? null; @endphp
                    <td class="{{ $td }} text-center">@if ($v)<span class="rounded-full px-2 py-0.5 text-[12px] font-semibold {{ $verdictTone($v) }}">{{ $v }}</span>@else <span class="text-[12px] text-slate-500">Waiting for scores</span>@endif</td>
                </tr>
            </tbody>
        </table>
    </div>

    <h2 class="mt-7 text-[13px] font-bold uppercase text-red-600 underline">Grand total</h2>
    <div class="mt-1 overflow-x-auto">
        <table class="w-full min-w-[30rem] border-collapse">
            <thead><tr><th class="{{ $th }}">Criteria</th><th class="{{ $th }} w-24">Points</th><th class="{{ $th }}"></th><th class="{{ $th }} w-40 font-normal">GRAND TOTAL</th></tr></thead>
            <tbody>
                @if ($combined)<tr><td class="{{ $td }}">Average of the {{ count($parts) }} rubrics</td><td class="{{ $td }} text-center">100</td><td class="{{ $td }}"></td><td class="{{ $td }} text-center">{{ $fmt($teamScore) }}</td></tr>@else<tr><td class="{{ $td }}">{{ $parts[0]['label'] }}</td><td class="{{ $td }} text-center">100</td><td class="{{ $td }}"></td><td class="{{ $td }} text-center">{{ $fmt($teamScore) }}</td></tr>@endif
                <tr><td class="{{ $td }} text-right font-bold text-red-600" colspan="3">GRAND TOTAL SCORE</td><td class="{{ $td }} text-center font-semibold">{{ $fmt($teamScore) }}</td></tr>
            </tbody>
        </table>
    </div>
    @if ($partial && ! $viewing && $teamScore !== null)<p class="mt-1 text-[12px] italic text-slate-600">Provisional: worked out from the scores in so far. It is final once every panelist has saved and the chair issues the verdict.</p>@endif

    <h2 class="mt-7 text-[13px] font-bold uppercase text-red-600 underline">Verdicts</h2>
    <p class="mt-1 text-[13px]">The verdict is a unanimous decision among the three members of the System Defense panel. Once issued, it is final and irrevocable.</p>
    <table class="mt-1 w-full border-collapse">
        @php $upper = 100; @endphp
        @foreach ($profile['bands'] as [$min, $label])
            <tr><td class="{{ $td }}"><span class="font-bold">{{ strtoupper($label) }}</span> · {{ $min }}{{ $upper > $min ? ' – '.$upper : '' }}@if ($loop->last) and below @endif</td></tr>
            @php $upper = $min - 1; @endphp
        @endforeach
    </table>
</div>
