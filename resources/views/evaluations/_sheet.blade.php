@php
    $issued = $summary['issued'];
    $verdictTone = fn ($v) => match ($v) {
        'Approved', 'Accepted' => 'bg-emerald-100 text-emerald-800',
        'Approved with Revisions', 'Re-defense' => 'bg-amber-100 text-amber-900',
        default => 'bg-error-container text-on-error-container',
    };
    $fmt = fn ($n) => $n === null ? '—' : rtrim(rtrim(number_format($n, 2), '0'), '.');
    // Proposal and final defenses are laid out like the official form whether its parts use the form's items or the coordinator's criteria.
    $usePaper = in_array($defense->kind, ['proposal', 'final'], true) && collect($profile['parts'])->contains('key', 'output');
@endphp
    <div class="mx-auto w-full {{ ($studentView ?? false) ? 'max-w-6xl' : 'max-w-5xl' }} px-space-lg py-space-xl">
        @unless (($embed ?? false) || ($studentView ?? false))
        <a href="{{ route('evaluations.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All evaluations</a>
        @endunless

        @if ($usePaper)
        @php $formUrl = ($studentView ?? false) ? route('student.defense.form', $defense) : route('evaluations.form', array_filter(['defense' => $defense, 'panelist' => $panelist->user_id ?? null])); @endphp
        @if (($studentView ?? false) && ! empty($myResult))
            {{-- The outcome first, so the student does not scroll through the form to find it --}}
            <div class="mt-space-md grid grid-cols-2 gap-space-sm rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 md:grid-cols-4">
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Verdict</div><div class="mt-1"><span class="rounded-full px-3 py-1 font-label-md text-label-md font-semibold {{ $verdictTone($myResult['verdict']) }}">{{ $myResult['verdict'] }}</span></div></div>
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Your total</div><div class="font-heading text-[24px] font-semibold leading-tight text-on-surface">{{ $fmt($myResult['total']) }}<span class="text-[14px] font-normal text-secondary"> / 100</span></div></div>
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Defense</div><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $defense->scheduled_at->format('M j, Y') }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $defense->venue }}</div></div>
                <div><div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Revision comments</div><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $myResult['comments'] }} {{ \Illuminate\Support\Str::plural('comment', $myResult['comments']) }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $myResult['open'] }} still open</div></div>
            </div>
        @endif
        <div class="mt-space-md flex flex-wrap items-center justify-between gap-space-sm">
            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 font-label-md text-label-md font-semibold ring-1 ring-outline-variant/60"><span class="h-2 w-2 rounded-full {{ $issued ? 'bg-emerald-500' : ($summary['ready'] ? 'bg-blue-500' : 'bg-amber-500') }}"></span>{{ $issued ? 'Verdict issued' : ($summary['ready'] ? 'Ready to issue' : 'In progress') }}</span>
            <div class="flex flex-wrap items-center gap-space-xs">
                @if ($studentView ?? false)
                    <a href="{{ route('student.panel-comments') }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-primary ring-1 ring-outline-variant/60 hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">forum</span>Panel comments</a>
                @elseif ($review ?? false)
                    <a href="{{ route('evaluations.panel-comments', $defense) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-primary ring-1 ring-outline-variant/60 hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">forum</span>Panel comments</a>
                    <a href="{{ route('evaluations.panel-comments', ['defense' => $defense, 'download' => 1]) }}" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-primary ring-1 ring-outline-variant/60 hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">download</span>Comments (PDF)</a>
                @endif
                <a href="{{ $formUrl }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary hover:opacity-90"><span class="material-symbols-outlined text-[18px]">download</span>Download form (PDF)</a>
            </div>
        </div>

        @else
        <div class="mt-space-md flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $profile['form'] }}</div>
                <h1 class="mt-0.5 font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Team {{ $team->alias }}</h1>
                <p class="font-body-md text-body-md text-secondary">{{ $defense->kindLabel() }} · {{ $defense->scheduled_at->format('M j, Y · g:i A') }} · {{ $defense->venue }}</p>
            </div>
            @if ($usePaper)<a href="{{ (($studentView ?? false) ? route('student.defense.form', $defense) : route('evaluations.form', array_filter(['defense' => $defense, 'panelist' => $panelist->user_id ?? null]))) }}" target="_blank" class="inline-flex items-center gap-1 self-start rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface ring-1 ring-outline-variant/60 transition-colors hover:bg-surface-container md:self-end"><span class="material-symbols-outlined text-[18px]">download</span>Download form (PDF)</a>@endif
            @if (($review ?? false) && ! ($studentView ?? false))
                <div class="flex flex-wrap items-center gap-space-xs self-start md:self-end">
                    <a href="{{ route('evaluations.panel-comments', $defense) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-primary ring-1 ring-outline-variant/60 hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">forum</span>Panel comments</a>
                    <a href="{{ route('evaluations.panel-comments', ['defense' => $defense, 'download' => 1]) }}" class="inline-flex items-center gap-1 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary hover:opacity-90"><span class="material-symbols-outlined text-[18px]">download</span>Comments (PDF)</a>
                </div>
            @endif
            <span class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold ring-1 ring-outline-variant/60 md:self-end"><span class="h-2 w-2 rounded-full {{ $issued ? 'bg-emerald-500' : ($summary['ready'] ? 'bg-blue-500' : 'bg-amber-500') }}"></span>{{ $issued ? 'Verdict issued' : ($summary['ready'] ? 'Ready to issue' : 'In progress') }}</span>
        </div>

        @endif

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        {{-- A coordinator reviews: the panel's total, or each panelist's own filled-in form. Nothing here can be changed. --}}
        @if ($review ?? false)
            @php
                $tab = fn ($id) => ($studentView ?? false) ? route('student.evaluation.show', array_filter(['defense' => $defense, 'panelist' => $id])) : route('evaluations.show', array_filter(['defense' => $defense, 'panelist' => $id, 'embed' => request()->boolean('embed') ? 1 : null]));
                $chip = fn ($on) => 'inline-flex items-center gap-2 rounded-full px-3 py-1.5 font-label-md text-label-md font-semibold transition-colors '.($on ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface hover:bg-surface-container');
                $allFinished = $scorers->isNotEmpty() && $scorers->every(fn ($s) => ($progress[$s->user_id]['of'] ?? 0) > 0 && $progress[$s->user_id]['done'] === $progress[$s->user_id]['of']);
            @endphp
            <nav aria-label="Panel evaluations" class="mt-space-lg">
                <div class="inline-flex max-w-full flex-wrap items-center gap-1 rounded-full bg-surface-container-low p-1 ring-1 ring-outline-variant/40">
                    <a href="{{ $tab(null) }}" class="{{ $chip(empty($panelist)) }}" @if (empty($panelist)) aria-current="page" @endif>Panel total</a>
                    @foreach ($scorers as $s)
                        @php $p = $progress[$s->user_id] ?? ['done' => 0, 'of' => 0]; $finished = $p['of'] > 0 && $p['done'] === $p['of']; @endphp
                        <a href="{{ $tab($s->user_id) }}" class="{{ $chip(($panelist->user_id ?? null) === $s->user_id) }}" @if (($panelist->user_id ?? null) === $s->user_id) aria-current="page" @endif>
                            {{ $s->user->name }}
                            <span class="font-normal opacity-80">({{ $s->roleLabel() }})</span>
                            @if ($finished)<span class="material-symbols-outlined text-[16px] {{ ($panelist->user_id ?? null) === $s->user_id ? '' : 'text-emerald-600' }}" title="Finished" aria-label="Finished" style="font-variation-settings: 'FILL' 1">check_circle</span>@else<span class="rounded-full bg-amber-100 px-1.5 text-[11px] text-amber-900">{{ $p['done'] }}/{{ $p['of'] }}</span>@endif
                        </a>
                    @endforeach
                </div>
                <p class="mt-space-xs font-body-sm text-body-sm text-outline">
                    @if ($panelist ?? null) {{ $panelist->user->name }}'s own evaluation, as they entered it. Read-only. @else The panel's combined total. Pick a panelist to read their own form. Read-only.@if ($allFinished) All {{ $scorers->count() }} panelists finished.@endif @endif
                </p>
            </nav>
        @endif

        @if ($usePaper)
            @include('evaluations._paper')
        @elseif ($defense->isSystem())
            @include('evaluations._system')
        @endif

        {{-- My scores --}}
        @if ($myParts->isNotEmpty() && ! $issued)
            @unless ($usePaper || $defense->isSystem())
            <form method="POST" action="{{ route('evaluations.save', $defense) }}" class="mt-space-xl space-y-space-lg">
                @csrf
                <div class="flex flex-wrap items-baseline justify-between gap-space-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Your scores</h2>
                    @if (collect($rubric)->isNotEmpty())
                        <details class="font-body-sm text-body-sm text-secondary"><summary class="cursor-pointer font-label-md text-label-md text-primary">Rating scale</summary>
                            <ul class="mt-1 space-y-0.5">@foreach ($scale as $n => [$name, $std])<li><span class="font-semibold text-on-surface">{{ $n }} · {{ $name }}</span> — {{ $std }}</li>@endforeach</ul>
                        </details>
                    @endif
                </div>

                @foreach ($myParts as $part)
                    @php $criteria = $rubric[$part['key']] ?? []; @endphp
                    <fieldset class="rounded-xl bg-surface-container-low p-space-md">
                        <legend class="sr-only">{{ $part['label'] }}</legend>
                        <div class="flex items-baseline justify-between gap-space-sm"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $part['label'] }}</div><div class="font-data-tabular text-data-tabular text-secondary">{{ $criteria ? 'worth '.$part['max'].' points · rate each criterion 1 to 5' : 'out of '.$part['max'] }}{{ $part['shared'] ? ' · one score for the whole team' : ' · one per student' }}</div></div>

                        @if ($criteria)
                            <div class="mt-space-sm space-y-space-sm">
                                @foreach ($criteria as $c)
                                    <div class="rounded-lg bg-surface-container-lowest p-space-sm">
                                        <div class="flex items-baseline justify-between gap-space-sm"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $c['label'] }}</div><div class="font-data-tabular text-data-tabular text-outline">{{ rtrim(rtrim(number_format($c['weight'], 2), '0'), '.') }}%</div></div>
                                        @if ($c['description'])<p class="font-body-sm text-body-sm text-secondary">{{ $c['description'] }}</p>@endif
                                        @if (! empty($c['checklist']) || $c['evidence'])
                                            <details class="mt-1"><summary class="cursor-pointer font-label-md text-label-md text-primary">Checklist and evidence</summary>
                                                @if (! empty($c['checklist']))<ul class="mt-1 list-disc space-y-0.5 pl-5 font-body-sm text-body-sm text-on-surface">@foreach ($c['checklist'] as $item)<li>{{ $item }}</li>@endforeach</ul>@endif
                                                @if ($c['evidence'])<p class="mt-1 font-body-sm text-body-sm text-secondary"><span class="font-semibold">Suggested evidence:</span> {{ $c['evidence'] }}</p>@endif
                                            </details>
                                        @endif
                                        @if ($part['shared'])
                                            <div class="mt-space-xs flex flex-wrap gap-x-space-md gap-y-1" role="radiogroup" aria-label="Rating for {{ $c['label'] }}">
                                                @foreach ([5, 4, 3, 2, 1] as $n)
                                                    <label class="flex cursor-pointer items-center gap-1.5 font-body-md text-body-md text-on-surface"><input type="radio" name="scores[{{ $part['key'] }}][{{ $c['key'] }}]" value="{{ $n }}" @checked((int) old('scores.'.$part['key'].'.'.$c['key'], $values[$part['key'].'|'.$c['key'].'|0'] ?? 0) === $n) class="h-4 w-4 border-outline-variant text-primary focus:ring-0">{{ $n }} <span class="text-secondary">{{ $scale[$n][0] }}</span></label>
                                                @endforeach
                                            </div>
                                        @else
                                            <ul class="mt-space-xs divide-y divide-outline-variant/40">
                                                @foreach ($team->activeMembers as $m)
                                                    <li class="flex items-center justify-between gap-space-sm py-1">
                                                        <label for="r-{{ $part['key'] }}-{{ $c['key'] }}-{{ $m->id }}" class="font-body-md text-body-md text-on-surface">{{ $m->user->name }}</label>
                                                        <select id="r-{{ $part['key'] }}-{{ $c['key'] }}-{{ $m->id }}" name="scores[{{ $part['key'] }}][{{ $c['key'] }}][{{ $m->id }}]" class="rounded-lg border-0 bg-surface-container-low px-space-sm py-1 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                                            <option value="">Not rated</option>@foreach ([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}" @selected((int) old('scores.'.$part['key'].'.'.$c['key'].'.'.$m->id, $values[$part['key'].'|'.$c['key'].'|'.$m->id] ?? 0) === $n)>{{ $n }} · {{ $scale[$n][0] }}</option>@endforeach
                                                        </select>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @elseif (! empty($part['items']))
                            @php $cols = $part['shared'] ? [['id' => 0, 'name' => 'Rating']] : $team->activeMembers->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name])->all(); @endphp
                            <div class="mt-space-sm overflow-x-auto" x-data="{ totals: {}, calc() { const t = {}; this.$root.querySelectorAll('input[data-col]').forEach(i => { t[i.dataset.col] = (t[i.dataset.col] || 0) + (parseFloat(i.value) || 0); }); this.totals = t; } }" x-init="calc()">
                                <table class="w-full min-w-[32rem] border-collapse text-left">
                                    <thead>
                                        <tr class="font-label-sm text-label-sm uppercase tracking-wide text-outline">
                                            <th class="py-1 pr-space-sm font-medium">Criteria</th>
                                            <th class="px-space-sm py-1 text-right font-medium">Points</th>
                                            @foreach ($cols as $col)<th class="px-space-sm py-1 text-right font-medium normal-case tracking-normal">{{ $col['name'] }}</th>@endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40">
                                        @foreach ($part['items'] as $item)
                                            <tr>
                                                <td class="py-space-xs pr-space-sm font-body-md text-body-md text-on-surface">{{ $item['label'] }}</td>
                                                <td class="px-space-sm py-space-xs text-right font-data-tabular text-data-tabular text-secondary">/{{ $item['max'] }}</td>
                                                @foreach ($cols as $col)
                                                    <td class="px-space-sm py-space-xs text-right">
                                                        <input type="number" data-col="{{ $col['id'] }}" @input="calc()" name="scores[{{ $part['key'] }}][{{ $item['key'] }}]{{ $part['shared'] ? '' : '['.$col['id'].']' }}" min="0" max="{{ $item['max'] }}" step="0.25" placeholder="0" aria-label="{{ $item['label'] }}{{ $part['shared'] ? '' : ' for '.$col['name'] }}"
                                                            value="{{ old('scores.'.$part['key'].'.'.$item['key'].($part['shared'] ? '' : '.'.$col['id']), $values[$part['key'].'|'.$item['key'].'|'.$col['id']] ?? '') }}" class="w-20 rounded-lg border-0 bg-surface-container-lowest px-space-sm py-1 text-right font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="font-semibold text-on-surface">
                                            <td class="py-space-xs pr-space-sm font-label-md text-label-md">Total score</td>
                                            <td class="px-space-sm py-space-xs text-right font-data-tabular text-data-tabular text-secondary">/{{ $part['max'] }}</td>
                                            @foreach ($cols as $col)<td class="px-space-sm py-space-xs text-right font-data-tabular text-data-tabular" x-text="(totals['{{ $col['id'] }}'] ?? 0)"></td>@endforeach
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @elseif ($part['shared'])
                            <div class="mt-space-sm flex items-center justify-between gap-space-sm py-space-xs">
                                <label for="s-{{ $part['key'] }}-team" class="font-body-md text-body-md text-on-surface">Score for the whole team</label>
                                <input id="s-{{ $part['key'] }}-team" type="number" name="scores[{{ $part['key'] }}]" min="0" max="{{ $part['max'] }}" step="0.25" placeholder="0 to {{ $part['max'] }}" value="{{ old('scores.'.$part['key'], $values[$part['key'].'||0'] ?? '') }}" class="placeholder:font-body-sm placeholder:text-outline w-28 rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-xs text-right font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                        @else
                            <ul class="mt-space-sm divide-y divide-outline-variant/40">
                                @foreach ($team->activeMembers as $m)
                                    <li class="flex items-center justify-between gap-space-sm py-space-xs">
                                        <label for="s-{{ $part['key'] }}-{{ $m->id }}" class="font-body-md text-body-md text-on-surface">{{ $m->user->name }} <span class="text-secondary">· {{ $m->role->label() }}</span></label>
                                        <input id="s-{{ $part['key'] }}-{{ $m->id }}" type="number" name="scores[{{ $part['key'] }}][{{ $m->id }}]" min="0" max="{{ $part['max'] }}" step="0.25" placeholder="0 to {{ $part['max'] }}" aria-label="{{ $part['label'] }}: {{ $m->user->name }}" value="{{ old('scores.'.$part['key'].'.'.$m->id, $values[$part['key'].'||'.$m->id] ?? '') }}" class="placeholder:font-body-sm placeholder:text-outline w-28 rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-xs text-right font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </fieldset>
                @endforeach
                <button class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save my scores</button>
            </form>
            @endunless

            @if ($isPanelist ?? false)
                <details class="mt-space-lg rounded-xl bg-surface-container-low p-space-md">
                    <summary class="cursor-pointer font-label-md text-label-md font-semibold text-on-surface">Questions to ask at the defense</summary>
                    <div class="mt-space-sm grid grid-cols-1 gap-space-md md:grid-cols-2">@foreach ($questions as $group => $list)<div><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $group }}</div><ul class="mt-1 list-disc space-y-0.5 pl-5 font-body-sm text-body-sm text-secondary">@foreach ($list as $q)<li>{{ $q }}</li>@endforeach</ul></div>@endforeach</div>
                </details>
            @endif
        @elseif ($myParts->isEmpty() && ! $issued)
            <div class="mt-space-xl flex items-start gap-space-sm rounded-xl bg-surface-container-low p-space-md"><span class="material-symbols-outlined text-[20px] text-outline">visibility</span><p class="font-body-md text-body-md text-secondary">{{ auth()->user()->hasRole(\App\Enums\UserRole::Coordinator, \App\Enums\UserRole::Admin) ? 'View only. The panelists and the adviser enter the scores, and the panel chair issues the verdict.' : 'You can read this evaluation. You have no part of it to fill in.' }}</p></div>
        @endif

        {{-- Peer evaluation the students answered: only for the adviser and the coordinator --}}
        @if ($peer)
            <section class="mt-space-xl">
                <div class="flex flex-wrap items-baseline justify-between gap-space-sm"><h2 class="font-headline-sm text-headline-sm text-on-surface">Peer evaluation from the team</h2><span class="font-label-sm text-label-sm text-outline">{{ $peer['answered'] }} of {{ $peer['members'] }} members answered</span></div>
                <div class="mt-space-sm overflow-x-auto">
                    <table class="w-full min-w-[30rem] text-left">
                        <thead><tr class="border-b border-outline-variant/40 font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                            <th class="py-space-xs pr-space-md">Student</th><th class="px-space-sm py-space-xs text-right">From teammates <span class="text-outline">/5</span></th><th class="py-space-xs pl-space-sm text-right">Equals <span class="text-outline">/{{ $fmt($peer['max']) }}</span></th>
                        </tr></thead>
                        <tbody class="divide-y divide-outline-variant/40">
                            @foreach ($peer['rows'] as $row)
                                <tr @class(['border-b-0!' => $row['notes']])>
                                    <td class="py-space-sm pr-space-md"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $row['member']->user->name }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $row['member']->role->label() }}</div></td>
                                    <td class="px-space-sm py-space-sm text-right font-data-tabular text-data-tabular text-on-surface">{{ $fmt($row['average']) }} <span class="text-outline">({{ $row['count'] }} of {{ $peer['members'] - 1 }})</span></td>
                                    <td class="py-space-sm pl-space-sm text-right font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $fmt($row['points']) }}</td>
                                </tr>
                                @if ($row['notes'])
                                    <tr><td colspan="3" class="pb-space-sm pr-space-md">
                                        <ul class="space-y-1 border-l-2 border-outline-variant/60 pl-space-sm">
                                            @foreach ($row['notes'] as $n)<li class="font-body-sm text-body-sm text-on-surface"><span class="font-semibold text-secondary">{{ $n['from'] }}:</span> <span class="whitespace-pre-line">{{ $n['note'] }}</span></li>@endforeach
                                        </ul>
                                    </td></tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-space-xs font-body-sm text-body-sm text-outline">@if ($peer['criteria'])Each student rated their teammates from 1 to 5, never themselves, on {{ collect($peer['criteria'])->map(fn ($c) => $c['label'].' ('.$fmt($c['weight']).'%)')->join(', ', ' and ') }}; a rating counts for its criterion's weight. @else Each student rated their teammates from 1 to 5, never themselves. @endif Students never see these numbers or the notes.</p>
            </section>
        @endif

        @unless ($usePaper || $defense->isSystem())
        {{-- Results --}}
        <section class="mt-space-xl">
            <div class="flex flex-wrap items-baseline justify-between gap-space-sm"><h2 class="font-headline-sm text-headline-sm text-on-surface">Result per student</h2><span class="font-label-sm text-label-sm text-outline">{{ $profile['rule'] }}</span></div>
            <div class="mt-space-sm overflow-x-auto">
                <table class="w-full min-w-[34rem] text-left">
                    <thead><tr class="border-b border-outline-variant/40 font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                        <th class="py-space-xs pr-space-md">Student</th>
                        @foreach ($profile['parts'] as $part)<th class="px-space-sm py-space-xs text-right">{{ \Illuminate\Support\Str::limit($part['label'], 22) }} <span class="text-outline">/{{ $part['max'] }}</span></th>@endforeach
                        <th class="px-space-sm py-space-xs text-right">Total</th><th class="py-space-xs pl-space-md">Verdict</th>
                    </tr></thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @foreach ($summary['students'] as $row)
                            <tr>
                                <td class="py-space-sm pr-space-md"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $row['member']->user->name }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $row['member']->role->label() }}</div></td>
                                @foreach ($profile['parts'] as $part)<td class="px-space-sm py-space-sm text-right font-data-tabular text-data-tabular text-on-surface">{{ $fmt($row['values'][$part['key']] ?? null) }}</td>@endforeach
                                <td class="px-space-sm py-space-sm text-right font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $fmt($row['total']) }}</td>
                                <td class="py-space-sm pl-space-md">@if ($row['verdict'])<span class="rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold {{ $verdictTone($row['verdict']) }}">{{ $row['verdict'] }}</span>@if (! $row['issued'])<span class="ml-1 font-body-sm text-body-sm text-outline">if issued now</span>@endif @else <span class="font-body-sm text-body-sm text-outline">Waiting for scores</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-space-xs font-body-sm text-body-sm text-outline">Panel parts are the average of the chair's and every member's scores.</p>
        </section>

        @endunless

        {{-- Findings and corrective actions --}}
        <section class="mt-space-xl" aria-label="Findings">
            <div class="flex flex-wrap items-baseline justify-between gap-space-sm"><h2 class="font-headline-sm text-headline-sm text-on-surface">Revisions requested</h2><span class="font-label-sm text-label-sm text-outline">A critical finding must be verified before the verdict.</span></div>

            @error('finding_edit')<p class="mt-space-sm font-body-sm text-body-sm text-error" role="alert">{{ $message }}</p>@enderror

            @if ($findings->isEmpty())
                <p class="mt-space-sm font-body-md text-body-md text-secondary">No revisions requested.</p>
            @else
                <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                    @foreach ($findings as $f)
                        @php $tone = ['critical' => 'bg-error-container text-on-error-container', 'major' => 'bg-amber-100 text-amber-900', 'minor' => 'bg-surface-container text-secondary'][$f->severity]; @endphp
                        <li class="py-space-md" x-data="{ edit: {{ $errors->any() && old('_finding') == $f->id ? 'true' : 'false' }} }">
                            <div class="flex flex-wrap items-center gap-space-sm">
                                <span class="rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold {{ $tone }}">{{ \App\Models\Finding::SEVERITIES[$f->severity] }}</span>
                                @if ($f->characteristic)<span class="font-label-md text-label-md font-semibold text-on-surface">{{ $f->characteristic }}</span>@endif
                                <span class="font-body-sm text-body-sm text-outline">{{ $f->author->name }} · {{ $f->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $f->finding }}</p>
                            <p class="mt-0.5 whitespace-pre-line font-body-sm text-body-sm text-secondary"><span class="font-semibold">Corrective action:</span> {{ $f->corrective_action }}</p>
                            @if ($f->isOpen() && $f->raised_by === auth()->id() && $canScore)
                                <div x-show="edit" x-cloak x-transition.opacity @keydown.escape.window="edit = false" @click.self="edit = false" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/40 p-space-md">
                                <form method="POST" action="{{ route('evaluations.findings.update', $f) }}" role="dialog" aria-modal="true" aria-label="Edit revision request" class="grid w-full max-w-xl grid-cols-1 gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl ring-1 ring-outline-variant/40 md:grid-cols-12">
                                    <h2 class="font-heading text-[20px] font-semibold text-on-surface md:col-span-12">Edit revision request</h2>
                                    @csrf @method('PUT')<input type="hidden" name="_finding" value="{{ $f->id }}">
                                    <div class="md:col-span-8"><label class="font-label-md text-[13px] font-medium text-on-surface">Characteristic (optional)<input name="characteristic" maxlength="160" value="{{ $f->characteristic }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label></div>
                                    <div class="md:col-span-4"><label class="font-label-md text-[13px] font-medium text-on-surface">Severity<select name="severity" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">@foreach (\App\Models\Finding::SEVERITIES as $k => $label)<option value="{{ $k }}" @selected($f->severity === $k)>{{ $label }}</option>@endforeach</select></label></div>
                                    <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">What did you find?<textarea name="finding" rows="2" required maxlength="2000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ $f->finding }}</textarea></label></div>
                                    <div class="md:col-span-12"><label class="font-label-md text-[13px] font-medium text-on-surface">Required corrective action<textarea name="corrective_action" rows="2" required maxlength="2000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ $f->corrective_action }}</textarea></label></div>
                                    <div class="flex gap-space-sm md:col-span-12"><button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Save changes</button><button type="button" @click="edit = false" class="rounded-lg px-space-md py-space-sm font-label-md text-label-md font-medium text-secondary hover:bg-surface-container">Cancel</button></div>
                                </form>
                                </div>
                            @endif
                            <div class="mt-1 flex flex-wrap items-center gap-space-sm">
                                @if ($f->isOpen() && $f->raised_by === auth()->id() && $canScore)<button type="button" @click="edit = true" class="font-label-md text-label-md font-medium text-primary hover:underline">Edit</button>@endif
                                @if ($f->isOpen() && $canScore)
                                    <form method="POST" action="{{ route('evaluations.findings.verify', $f) }}">@csrf<button class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high">Mark as verified</button></form>
                                @elseif ($f->isOpen())
                                    <span class="font-label-md text-label-md text-amber-800">Open</span>
                                @else
                                    <span class="font-label-md text-label-md text-emerald-700">Verified by {{ $f->verifier?->name }} · {{ $f->verified_at?->diffForHumans() }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canScore)
            <details class="mt-space-md rounded-xl bg-surface-container-low p-space-md" @if ($errors->has('finding')) open @endif>
                <summary class="cursor-pointer font-label-md text-label-md font-semibold text-primary">Request a revision</summary>
                <form method="POST" action="{{ route('evaluations.findings.add', $defense) }}" class="mt-space-sm grid grid-cols-1 gap-space-md md:grid-cols-12">
                    @csrf
                    <div class="md:col-span-5"><label for="f-char" class="font-label-md text-[13px] font-medium text-on-surface">Characteristic (optional)</label>
                        <input id="f-char" name="characteristic" list="f-chars" maxlength="160" value="{{ old('characteristic') }}" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                        <datalist id="f-chars">@foreach (collect($rubric)->flatten(1)->pluck('label')->unique() as $l)<option value="{{ $l }}"></option>@endforeach</datalist></div>
                    <div class="md:col-span-3"><label for="f-sev" class="font-label-md text-[13px] font-medium text-on-surface">Severity</label>
                        <select id="f-sev" name="severity" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">@foreach (\App\Models\Finding::SEVERITIES as $k => $label)<option value="{{ $k }}" @selected(old('severity') === $k)>{{ $label }}</option>@endforeach</select></div>
                    <div class="md:col-span-12"><label for="f-text" class="font-label-md text-[13px] font-medium text-on-surface">What did you find?</label>
                        <textarea id="f-text" name="finding" rows="2" required maxlength="2000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('finding') }}</textarea></div>
                    <div class="md:col-span-12"><label for="f-action" class="font-label-md text-[13px] font-medium text-on-surface">Required corrective action</label>
                        <textarea id="f-action" name="corrective_action" rows="2" required maxlength="2000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('corrective_action') }}</textarea></div>
                    <div class="md:col-span-12"><button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Request revision</button></div>
                </form>
            </details>
            @endif
        </section>

        {{-- What is missing / issue --}}
        @if (! $issued)
            <section class="mt-space-lg">
                @if ($summary['missing'])
                    <div class="rounded-xl bg-surface-container-low p-space-md">
                        <h3 class="font-label-md text-label-md font-semibold text-on-surface">Still needed before the verdict</h3>
                        <ul class="mt-1 list-disc pl-5 font-body-md text-body-md text-secondary">@foreach (array_slice($summary['missing'], 0, 8) as $m)<li>{{ $m }}</li>@endforeach</ul>
                    </div>
                @endif
                @if ($isChair)
                    <form method="POST" action="{{ route('evaluations.issue', $defense) }}" class="mt-space-sm rounded-xl bg-primary-fixed/40 p-space-md ring-1 ring-primary/20">
                        @csrf
                        <p class="font-body-md text-body-md text-on-surface">{{ $summary['ready'] ? "Everything is in. Issuing the verdict writes each student's grade and locks the scores. This cannot be undone." : 'The verdict opens once every panelist has finished scoring.' }}</p>
                        <button type="submit" @disabled(! $summary['ready']) @if (! $summary['ready']) title="Waiting for the panel to finish scoring" aria-disabled="true" @endif class="mt-space-xs rounded-lg bg-inverse-surface px-space-lg py-space-sm font-label-md text-label-md font-medium text-inverse-on-surface transition-colors hover:bg-on-surface disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-inverse-surface">Issue verdict</button>
                    </form>
                @elseif ($summary['ready'])
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">All scores are in. The panel chair issues the verdict.</p>
                @endif
            </section>
        @else
            <p class="mt-space-lg font-body-md text-body-md text-emerald-800">The verdict was issued. These grades are final and the scores are locked.@if (auth()->user()->hasRole(\App\Enums\UserRole::Coordinator, \App\Enums\UserRole::Admin)) <a href="{{ route('approvals.show', $defense) }}" class="font-semibold underline">Open the approval sheet</a>@endif</p>
        @endif
    </div>
