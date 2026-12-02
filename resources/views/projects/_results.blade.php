@php
    $n2 = fn ($v) => $v === null ? '–' : number_format((float) $v, 2);
    $dash = fn ($v, $suffix = '') => ($v === null || $v === '') ? '–' : $v.$suffix;
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $th = 'py-1 pr-2 text-left font-label-md text-label-md font-semibold text-secondary';
    $td = 'py-1 pr-2 font-body-md text-body-md text-on-surface';
@endphp
<?php $allScores = []; ?>
@forelse ($instruments as $i)
            @php($s = $resultScores[$i->id])
            @php($r = $i->review)
            <section class="mt-space-md rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" aria-labelledby="form-{{ $i->id }}">
                <div class="flex flex-wrap items-start justify-between gap-space-sm">
                    <div>
                        <h2 id="form-{{ $i->id }}" class="font-heading text-[18px] font-semibold text-on-surface">{{ $i->typeLabel() }}</h2>
                        <p class="font-body-sm text-body-sm text-secondary">{{ $i->title }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-space-md gap-y-1 font-label-md text-label-md font-semibold">
                        @if ($r?->total !== null)<span class="rounded-full bg-primary-container px-3 py-1 text-on-primary">Adviser's score {{ $fmt($r->total) }} / 100</span>@endif
                        <span class="rounded-full px-2.5 py-0.5 {{ $r?->isApproved() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $r ? $r->label() : 'Not reviewed yet' }}</span>
                        @if ($i->isUpload())
                            <a href="{{ route('instruments.file', $i) }}" class="inline-flex items-center gap-1 text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">download</span>Download the file</a>
                        @else
                            <a href="{{ route('instruments.print', $i) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">print</span>Full form</a>
                        @endif
                    </div>
                </div>

                {{-- One line is enough to read the result; the tables and notes open below. --}}
                <p class="mt-space-sm font-body-md text-body-md text-on-surface">
                    @if ($i->isUpload())
                        Uploaded as a finished file.
                    @elseif ($i->type === 'functional')
                        <strong>{{ $s['total']['passed'] }} of {{ $s['total']['planned'] }}</strong> test cases passed ({{ $s['total']['rate'] }}%) · {{ $s['total']['outcome'] }}
                    @elseif ($i->type === 'usability')
                        Weighted mean <strong>{{ $n2($s['mean']) }}</strong>@if ($s['reading']) · {{ $s['reading'][0] }}@endif · {{ $s['tasks']['completed'] }} of {{ $s['tasks_total'] }} tasks completed
                    @elseif ($i->type === 'research')
                        Software quality <strong>{{ $n2($s['e1']['overall']) }}</strong> · Transparency <strong>{{ $n2($s['e3']['overall']) }}</strong>
                    @endif
                </p>

                <details class="group mt-space-sm">
                    <summary class="inline-flex cursor-pointer list-none items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline [&::-webkit-details-marker]:hidden"><span class="material-symbols-outlined text-[18px] transition group-open:rotate-180">expand_more</span><span class="group-open:hidden">Show details</span><span class="hidden group-open:inline">Hide details</span></summary>
                @if ($i->isUpload())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">The team uploaded this as a finished file ({{ $i->original_name }}).</p>

                @elseif ($i->type === 'functional')
                    <div class="mt-space-sm overflow-x-auto">
                        <table class="w-full min-w-[30rem]"><thead><tr><th class="{{ $th }}">Functional module</th><th class="{{ $th }} text-right">Planned</th><th class="{{ $th }} text-right">Passed</th><th class="{{ $th }} text-right">Pass rate</th><th class="{{ $th }} pl-space-md">Outcome</th></tr></thead>
                            <tbody>
                                @foreach ($s['rows'] as $row)<tr class="border-t border-outline-variant/40"><td class="{{ $td }}">{{ $row['name'] }}</td><td class="{{ $td }} text-right">{{ $row['planned'] }}</td><td class="{{ $td }} text-right">{{ $row['passed'] }}</td><td class="{{ $td }} text-right">{{ $row['rate'] }}%</td><td class="{{ $td }} pl-space-md">{{ $row['outcome'] }}</td></tr>@endforeach
                                <tr class="border-t-2 border-outline-variant font-semibold"><td class="{{ $td }}">Total</td><td class="{{ $td }} text-right">{{ $s['total']['planned'] }}</td><td class="{{ $td }} text-right">{{ $s['total']['passed'] }}</td><td class="{{ $td }} text-right">{{ $s['total']['rate'] }}%</td><td class="{{ $td }} pl-space-md">{{ $s['total']['outcome'] }}</td></tr>
                            </tbody></table>
                    </div>

                @elseif ($i->type === 'usability')
                    <dl class="mt-space-sm grid grid-cols-1 gap-space-md md:grid-cols-2">
                        <div class="rounded-lg bg-surface-container-low p-space-sm"><dt class="font-label-md text-label-md text-secondary">Weighted mean (usability feedback)</dt><dd class="font-heading text-[24px] font-semibold text-on-surface">{{ $n2($s['mean']) }}</dd><dd class="font-body-sm text-body-sm text-secondary">{{ $s['reading'] ? $s['reading'][0].' · '.$s['reading'][1] : 'Not rated yet' }}</dd></div>
                        <div class="rounded-lg bg-surface-container-low p-space-sm"><dt class="font-label-md text-label-md text-secondary">Tasks ({{ $s['tasks_total'] }} recorded)</dt><dd class="font-body-md text-body-md text-on-surface">{{ $s['tasks']['completed'] }} completed ({{ $s['percent']['completed'] }}%) · {{ $s['tasks']['assisted'] }} assisted ({{ $s['percent']['assisted'] }}%) · {{ $s['tasks']['not_completed'] }} not completed ({{ $s['percent']['not_completed'] }}%)</dd></div>
                    </dl>

                @elseif ($i->type === 'research')
                    <div class="mt-space-sm grid grid-cols-1 gap-space-lg lg:grid-cols-2">
                        <div>
                            <h3 class="font-label-md text-label-md font-semibold text-on-surface">E.1 ISO/IEC 25010 software quality <span class="font-normal text-secondary">· overall {{ $n2($s['e1']['overall']) }}@if ($s['e1']['reading']) ({{ $s['e1']['reading'][1] }})@endif</span></h3>
                            <table class="mt-1 w-full"><tbody>@foreach ($s['e1']['groups'] as $g)<tr class="border-t border-outline-variant/40"><td class="{{ $td }}">{{ $g['name'] }}</td><td class="{{ $td }} text-right">{{ $n2($g['mean']) }}</td><td class="{{ $td }} pl-space-sm text-secondary">{{ $g['reading'][1] ?? '–' }}</td></tr>@endforeach</tbody></table>
                        </div>
                        <div>
                            <h3 class="font-label-md text-label-md font-semibold text-on-surface">E.3 Transparency and accountability <span class="font-normal text-secondary">· overall {{ $n2($s['e3']['overall']) }}@if ($s['e3']['reading']) ({{ $s['e3']['reading'][1] }})@endif</span></h3>
                            <table class="mt-1 w-full"><tbody>@foreach ($s['e3']['groups'] as $g)<tr class="border-t border-outline-variant/40"><td class="{{ $td }}">{{ $g['name'] }}</td><td class="{{ $td }} text-right">{{ $n2($g['mean']) }}</td><td class="{{ $td }} pl-space-sm text-secondary">{{ $g['reading'][1] ?? '–' }}</td></tr>@endforeach</tbody></table>
                        </div>
                        <div>
                            <h3 class="font-label-md text-label-md font-semibold text-on-surface">E.2 Operational effectiveness (manual vs system)</h3>
                            <table class="mt-1 w-full"><thead><tr><th class="{{ $th }}">Task</th><th class="{{ $th }} text-right">Manual (s)</th><th class="{{ $th }} text-right">System (s)</th><th class="{{ $th }} text-right">Time saved</th></tr></thead>
                                <tbody>@foreach ($s['e2']['rows'] as $row)<tr class="border-t border-outline-variant/40"><td class="{{ $td }}">{{ $row['code'] }}</td><td class="{{ $td }} text-right">{{ $dash($row['manual']) }}</td><td class="{{ $td }} text-right">{{ $dash($row['system']) }}</td><td class="{{ $td }} text-right">{{ $dash($row['reduction'], '%') }}</td></tr>@endforeach</tbody></table>
                            @if ($s['e2']['accuracy'] !== null)<p class="mt-1 font-body-sm text-body-sm text-secondary">System accuracy rate: {{ $s['e2']['accuracy'] }}%</p>@endif
                        </div>
                        <div>
                            <h3 class="font-label-md text-label-md font-semibold text-on-surface">E.4 Audit trail and access control</h3>
                            <dl class="mt-1 font-body-md text-body-md text-on-surface">
                                <div class="flex justify-between border-t border-outline-variant/40 py-1"><dt>Audit trail completeness</dt><dd>{{ $s['e4']['audit']['of'] ? $s['e4']['audit']['yes'].' of '.$s['e4']['audit']['of'].' = '.$s['e4']['audit']['percent'].'%' : '–' }}</dd></div>
                                <div class="flex justify-between border-t border-outline-variant/40 py-1"><dt>Access control compliance</dt><dd>{{ $s['e4']['access']['of'] ? $s['e4']['access']['yes'].' of '.$s['e4']['access']['of'].' = '.$s['e4']['access']['percent'].'%' : '–' }}</dd></div>
                            </dl>
                        </div>
                    </div>
                @endif

                {{-- Who answered: the respondents the team recorded on the form. --}}
                <?php
                    $d = $i->data ?? [];
                    $respondents = [];
                    if ($i->type === 'usability' && filled($d['participant']['name'] ?? '')) {
                        $p = $d['participant'];
                        $respondents[] = ['part' => 'Usability test', 'score' => $s['mean'] ?? null, 'name' => $p['name'], 'role' => $p['role'] ?? '', 'date' => $p['date'] ?? '', 'extra' => collect([filled($p['device'] ?? '') ? 'Device: '.$p['device'] : null, filled($p['facilitator'] ?? '') ? 'Facilitator: '.$p['facilitator'] : null])->filter()->implode(' · ')];
                    } elseif ($i->type === 'research') {
                        foreach (['e1' => 'E.1 Software quality', 'e2' => 'E.2 Operational effectiveness', 'e3' => 'E.3 Transparency and accountability'] as $k => $label) {
                            if (filled($d[$k]['respondent'] ?? '')) {
                                $respondents[] = ['part' => $label, 'score' => $s[$k]['overall'] ?? null, 'name' => $d[$k]['respondent'], 'role' => $d[$k]['role'] ?? '', 'date' => $d[$k]['date'] ?? '', 'extra' => ''];
                            }
                        }
                    }
                ?>
                <?php foreach ($respondents as $rp) { if ($rp['score'] !== null) { $allScores[] = $rp + ['form' => $i->typeLabel()]; } } ?>
                @if ($respondents)
                    <div class="mt-space-md">
                        <h3 class="font-label-md text-label-md font-semibold text-on-surface">Respondents</h3>
                        <table class="mt-1 w-full"><thead><tr><th class="{{ $th }}">Form part</th><th class="{{ $th }}">Respondent</th><th class="{{ $th }}">Role</th><th class="{{ $th }}">Date</th><th class="{{ $th }} text-right">Score given</th></tr></thead>
                            <tbody>@foreach ($respondents as $rp)<tr class="border-t border-outline-variant/40"><td class="{{ $td }}">{{ $rp['part'] }}</td><td class="{{ $td }}">{{ $rp['name'] }}@if ($rp['extra'])<div class="font-body-sm text-body-sm text-secondary">{{ $rp['extra'] }}</div>@endif</td><td class="{{ $td }}">{{ $rp['role'] ?: '–' }}</td><td class="{{ $td }}">{{ filled($rp['date']) ? \Illuminate\Support\Carbon::parse($rp['date'])->format('M j, Y') : '–' }}</td><td class="{{ $td }} text-right">{{ $n2($rp['score']) }}</td></tr>@endforeach</tbody></table>
                    </div>
                @elseif (in_array($i->type, ['usability', 'research'], true) && ! $i->isUpload())
                    <p class="mt-space-md font-body-sm text-body-sm text-secondary">Respondents: none recorded on the form yet.</p>
                @endif

                @php($verify = \App\Support\InstrumentRubrics::verification($i, $r))
                @if ($verify['total'] > 0 && $verify['checked'] > 0)
                    <p class="mt-space-sm font-body-md text-body-md text-on-surface"><strong>System testing by the adviser:</strong> {{ $verify['checked'] }} of {{ $verify['total'] }} checked, {{ $verify['confirmed'] }} confirmed, {{ $verify['not_confirmed'] }} not confirmed.</p>
                    @php($misses = collect(\App\Support\InstrumentRubrics::items($i))->filter(fn ($it) => ($r->verification[$it['key']]['result'] ?? '') === 'not_confirmed'))
                    @if ($misses->isNotEmpty())
                        <ul class="mt-1 space-y-1 font-body-md text-body-md text-on-surface">@foreach ($misses as $it)<li class="rounded-lg bg-rose-50 px-space-sm py-1 text-rose-900"><strong>Not confirmed:</strong> {{ $it['label'] }} <span class="text-rose-800">(the team recorded {{ $it['recorded'] }})</span>@if (filled($r->verification[$it['key']]['note'] ?? ''))<br><span class="font-body-sm text-body-sm">Adviser: {{ $r->verification[$it['key']]['note'] }}</span>@endif</li>@endforeach</ul>
                    @endif
                @endif

                @if ($r && filled($r->remarks))<p class="mt-space-sm rounded-lg bg-surface-container-low p-space-sm font-body-md text-body-md text-on-surface"><strong>Adviser's remarks:</strong> <span class="whitespace-pre-line">{{ $r->remarks }}</span></p>@endif
                </details>
            </section>
        @empty
            <p class="mt-space-md rounded-xl bg-surface-container-low px-space-lg py-space-xl text-center font-body-md text-body-md text-secondary">The team has not shared any test or research forms yet.</p>
        @endforelse

        {{-- Everyone who rated the system, grouped by who they are (users, non-technical people, staff...). --}}
        @if (count($allScores) > 0)
            <?php $byRole = collect($allScores)->groupBy(fn ($x) => $x['role'] ?: 'No role recorded'); ?>
            <section class="mt-space-md rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" aria-label="All respondents">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">All respondents</h2>
                <p class="font-body-sm text-body-sm text-secondary">Everyone who gave the system a score across the forms above, {{ count($allScores) }} ratings in all, average {{ $n2(collect($allScores)->avg('score')) }}.</p>
                <table class="mt-space-sm w-full"><thead><tr><th class="{{ $th }}">Respondent group</th><th class="{{ $th }} text-right">Ratings</th><th class="{{ $th }} text-right">Average score</th></tr></thead>
                    <tbody>@foreach ($byRole as $role => $rows)<tr class="border-t border-outline-variant/40"><td class="{{ $td }}">{{ $role }}</td><td class="{{ $td }} text-right">{{ $rows->count() }}</td><td class="{{ $td }} text-right">{{ $n2($rows->avg('score')) }}</td></tr>@endforeach</tbody></table>
            </section>
        @endif
