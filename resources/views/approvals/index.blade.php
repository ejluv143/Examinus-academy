@php
    use App\Support\SampleApprovals as Sample;

    $d = Sample::dossier();
    $queue = collect(Sample::queue());
    $tabs = ['mine' => 'My sign-offs', 'all' => 'All pending', 'panel' => 'Panel and verdicts', 'adviser' => 'Adviser', 'programhead' => 'Program head', 'cleared' => 'Cleared'];
    $count = fn ($k) => $k === 'all' ? $queue->where('9', '!=', 'cleared')->count() : $queue->where('9', $k)->count();
    $tone = [
        'mine' => 'bg-primary-container text-on-primary', 'wait' => 'bg-secondary-container text-on-secondary-container',
        'warn' => 'bg-amber-100 text-amber-900', 'neutral' => 'bg-surface-container-high text-on-surface-variant', 'done' => 'bg-emerald-100 text-emerald-800',
    ];
    $mineInQueue = $queue->where('8', true)->count();
    $cleared = $queue->where('9', 'cleared')->count();
    $redefense = $queue->where('6', 'warn')->count();
    $hardbound = $queue->where('9', 'programhead')->count();
@endphp

<x-app-layout>
    <x-slot name="title">Approvals</x-slot>

    <div class="flex w-full flex-col" x-data="{
            tab: 'mine', decision: 'sign', confirmed: false, note: '', state: 'pending', done: false,
            mineInQueue: {{ $mineInQueue }},
            get pending() { return this.mineInQueue + (this.state === 'pending' ? 1 : 0) },
            get canAct() { return this.state === 'pending' && this.confirmed && (this.decision === 'sign' || this.note.trim().length > 0) },
            act() { this.state = this.decision === 'sign' ? 'signed' : (this.decision === 'return' ? 'returned' : 'referred') },
            undo() { this.state = 'pending' },
        }">

        {{-- Header --}}
        <div class="flex flex-col gap-space-sm bg-surface-container-lowest px-space-lg pb-space-md pt-space-lg shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-space-sm">
                <div class="flex items-center gap-space-xs font-body-sm text-body-sm text-outline">
                    <a href="{{ route('dashboard') }}" class="transition-colors hover:text-primary">Academy</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="font-semibold text-on-surface">Approvals</span>
                </div>
                <div class="flex items-center gap-space-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-container px-2.5 py-1 font-label-sm text-label-sm font-semibold tracking-wide text-on-secondary-container"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-primary"></span>{{ config('academy.term_label') }}</span>
                    <span class="rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
                </div>
            </div>
            <div class="flex flex-col justify-between gap-space-md pt-space-xs lg:flex-row lg:items-center">
                <div class="flex max-w-3xl flex-col">
                    <h1 class="flex flex-wrap items-center gap-space-sm font-headline-lg text-headline-lg tracking-tight text-on-surface">
                        Approvals and Signatures
                        <span x-show="pending > 0" class="rounded-md bg-error-container px-2 py-0.5 font-label-sm text-label-sm font-bold uppercase tracking-wider text-on-error-container" x-text="pending + (pending === 1 ? ' waiting for you' : ' waiting for you')"></span>
                    </h1>
                    <p class="mt-0.5 font-body-md text-body-md text-on-surface-variant">Sign approval sheets, check that revisions were made and verified, and send items back when something is missing.</p>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs">
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-low px-space-md py-2 font-label-md text-label-md text-on-surface shadow-sm transition-all hover:bg-surface-container"><span class="material-symbols-outlined text-[18px] text-secondary">description</span><span>Export approval log</span></button>
                </div>
            </div>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-1 gap-space-md px-space-lg py-space-md sm:grid-cols-2 xl:grid-cols-4">
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-transform hover:-translate-y-0.5">
                <div class="flex items-start justify-between"><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Waiting for your signature</span><span class="mt-1 font-display-lg text-display-lg tracking-tight text-primary" x-text="pending"></span></div><div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-fixed text-primary"><span class="material-symbols-outlined text-[22px]">assignment_turned_in</span></div></div>
                <div class="mt-space-md flex items-center justify-between rounded-lg bg-surface-container-low px-2.5 py-1.5"><span class="flex items-center gap-1 font-body-sm text-body-sm text-on-surface-variant"><span class="material-symbols-outlined text-[15px] text-primary">edit_document</span>Approval sheets</span><span class="font-data-tabular text-data-tabular font-semibold text-primary">D8 and D17</span></div>
            </div>
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-transform hover:-translate-y-0.5">
                <div class="flex items-start justify-between"><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Signed by all</span><span class="mt-1 font-display-lg text-display-lg tracking-tight text-on-surface">{{ $cleared }} <span class="font-title-md text-title-md font-normal text-secondary">of {{ $queue->count() + 1 }}</span></span></div><div class="flex h-10 w-10 items-center justify-center rounded-lg bg-secondary-container text-on-secondary-container"><span class="material-symbols-outlined text-[22px]">verified</span></div></div>
                <div class="mt-space-md flex flex-col gap-1"><div class="flex items-center justify-between font-data-tabular text-data-tabular text-secondary"><span>{{ round($cleared / ($queue->count() + 1) * 100) }}% done</span><span class="font-semibold text-on-surface">{{ $queue->count() + 1 - $cleared }} pending</span></div><div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-container-high"><div class="h-full rounded-full bg-primary-container" style="width: {{ round($cleared / ($queue->count() + 1) * 100) }}%"></div></div></div>
            </div>
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-transform hover:-translate-y-0.5">
                <div class="flex items-start justify-between"><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Re-defense</span><span class="mt-1 font-display-lg text-display-lg tracking-tight text-error">{{ $redefense }} <span class="font-title-md text-title-md font-normal text-secondary">{{ $redefense === 1 ? 'team' : 'teams' }}</span></span></div><div class="flex h-10 w-10 items-center justify-center rounded-lg bg-error-container text-on-error-container"><span class="material-symbols-outlined text-[22px]">warning</span></div></div>
                <div class="mt-space-md flex items-center justify-between rounded-lg bg-error-container/30 px-2.5 py-1.5"><span class="font-body-sm text-body-sm text-on-error-container">Final defense score of 65 to 69</span><span class="material-symbols-outlined text-[16px] text-error">priority_high</span></div>
            </div>
            <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-transform hover:-translate-y-0.5">
                <div class="flex items-start justify-between"><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Hardbound copies due</span><span class="mt-1 font-display-lg text-display-lg tracking-tight text-on-surface">{{ $hardbound }} <span class="font-title-md text-title-md font-normal text-secondary">{{ $hardbound === 1 ? 'team' : 'teams' }}</span></span></div><div class="flex h-10 w-10 items-center justify-center rounded-lg bg-surface-container-highest text-primary"><span class="material-symbols-outlined text-[22px]">menu_book</span></div></div>
                <div class="mt-space-md flex items-center justify-between rounded-lg bg-surface-container-low px-2.5 py-1.5"><span class="flex items-center gap-1 font-body-sm text-body-sm text-on-surface-variant"><span class="material-symbols-outlined text-[15px] text-primary">inventory_2</span>Three bound copies (D18)</span><span class="font-data-tabular text-data-tabular text-on-surface-variant">Dean's Office</span></div>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-space-lg px-space-lg pb-space-xl lg:grid-cols-12">

            {{-- Left --}}
            <div class="flex flex-col gap-space-lg lg:col-span-8">

                {{-- Spotlight dossier --}}
                <div class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                    <div class="flex flex-col gap-space-sm bg-gradient-to-r from-surface-container-low via-surface-container-lowest to-surface-container-low p-space-lg">
                        <div class="flex flex-wrap items-center justify-between gap-space-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-inverse-surface px-2.5 py-1 font-data-tabular text-data-tabular font-bold tracking-tight text-inverse-on-surface">{{ $d['code'] }}</span>
                                <span class="rounded-full bg-secondary-container px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-on-secondary-container">{{ $d['team'] }}</span>
                                <span class="rounded-full bg-surface-container-high px-2.5 py-0.5 font-label-sm text-label-sm font-bold text-primary">{{ $d['sheet'] }}</span>
                                <span class="flex items-center gap-1 rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold" :class="state === 'pending' ? 'bg-error-container text-on-error-container' : (state === 'signed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900')">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="state === 'pending' ? 'bg-error' : (state === 'signed' ? 'bg-emerald-600' : 'bg-amber-600')"></span><span x-text="{ pending: 'Your signature needed', signed: 'Signed by you', returned: 'Returned for correction', referred: 'Referred back to the panel' }[state]"></span>
                                </span>
                            </div>
                            <div class="flex items-center gap-1 font-data-tabular text-data-tabular text-outline"><span class="material-symbols-outlined text-[16px]">schedule</span><span>{{ $d['kind'] }}: {{ $d['held'] }}</span></div>
                        </div>
                        <div class="flex flex-col gap-1">
                            <h2 class="font-headline-md text-headline-md font-semibold tracking-tight text-on-surface">{{ $d['title'] }}</h2>
                            <div class="flex flex-wrap items-center gap-space-md font-body-sm text-body-sm text-on-surface-variant">
                                <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-primary">groups</span><span class="font-medium text-on-surface">{{ implode(', ', $d['members']) }}</span></div>
                                <span class="text-outline">•</span>
                                <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-secondary">psychology</span><span>Adviser: <strong class="font-medium text-on-surface">{{ $d['adviser'] }}</strong></span><span class="font-label-sm text-label-sm font-semibold text-primary">({{ $d['adviser_when'] }})</span></div>
                            </div>
                        </div>
                        <div class="mt-space-xs flex flex-wrap items-center justify-between gap-space-sm rounded-lg bg-surface-container p-space-sm">
                            <div class="flex items-center gap-space-sm">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100 text-amber-900"><span class="material-symbols-outlined text-[18px]">gavel</span></div>
                                <div class="flex flex-col"><span class="font-title-md text-title-md text-on-surface">Verdict: {{ $d['verdict'] }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">Score <strong class="font-bold text-primary">{{ $d['score'] }} / 100</strong> • Band 70 to 85: major revisions must be verified on the revision list</span></div>
                            </div>
                            <a href="{{ route('evaluations.index') }}" class="inline-flex items-center gap-1 rounded-md bg-surface-container-lowest px-3 py-1 font-label-sm text-label-sm font-semibold text-primary shadow-sm transition-colors hover:bg-primary-container hover:text-on-primary"><span class="material-symbols-outlined text-[14px]">visibility</span>View scores</a>
                        </div>
                    </div>

                    {{-- Revision list --}}
                    <div class="flex flex-col gap-space-md p-space-lg">
                        <div class="flex items-center justify-between">
                            <div class="flex flex-col">
                                <h3 class="flex items-center gap-2 font-title-md text-title-md text-on-surface">Revision list and conformity <span class="rounded-full bg-surface-container-high px-2 py-0.5 font-label-sm text-label-sm text-on-surface-variant">2 of 2 verified</span></h3>
                                <p class="font-body-sm text-body-sm text-outline">Each revision is verified by the panelist who asked for it before the approval sheet can be signed.</p>
                            </div>
                            <span class="font-data-tabular text-data-tabular font-semibold text-primary">100% verified</span>
                        </div>
                        <div class="space-y-space-sm">
                            @foreach (Sample::revisions() as [$title, $st, $who, $detail, $link])
                                <div @class(['flex flex-col justify-between gap-space-sm rounded-lg p-space-md sm:flex-row sm:items-center', 'bg-surface-container-low transition-all hover:bg-surface-container' => $st === 'done', 'bg-primary-fixed/30 shadow-sm' => $st === 'ready'])>
                                    <div class="flex items-start gap-space-sm">
                                        <div @class(['mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full', 'bg-primary text-on-primary' => $st === 'done', 'bg-primary-container text-on-primary' => $st === 'ready'])><span class="material-symbols-outlined text-[16px]">{{ $st === 'done' ? 'check' : 'edit_document' }}</span></div>
                                        <div class="flex flex-col">
                                            <div class="flex flex-wrap items-center gap-2"><span class="font-body-md text-body-md font-semibold text-on-surface">{{ $title }}</span><span @class(['rounded-full px-2 py-0.5 font-label-sm text-label-sm font-bold', 'bg-surface-container-lowest text-primary' => $st === 'done', 'bg-primary-container text-on-primary' => $st === 'ready'])>{{ $st === 'done' ? 'VERIFIED' : 'READY FOR YOUR SIGNATURE' }}</span></div>
                                            <span class="mt-0.5 font-body-sm text-body-sm text-on-surface-variant">{{ $who }} • {{ $detail }}</span>
                                        </div>
                                    </div>
                                    <button type="button" class="shrink-0 self-end font-label-sm text-label-sm font-medium text-primary hover:underline sm:self-center">{{ $link }}</button>
                                </div>
                            @endforeach
                        </div>

                        {{-- Decision --}}
                        <div class="mt-space-sm flex flex-col gap-space-md rounded-xl bg-surface-container-low p-space-md">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-primary">draw</span><span class="font-title-md text-title-md text-on-surface">Your decision</span></div>
                                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Role: Research Facilitator</span>
                            </div>
                            <div class="grid grid-cols-1 gap-space-sm md:grid-cols-3" :class="state !== 'pending' && 'pointer-events-none opacity-60'">
                                @foreach ([['sign', 'Sign the approval sheet', 'Record your signature. The sheet moves on to the oral examination committee.', 'text-primary'], ['return', 'Return for correction', 'Send it back to the team lead with a note about what to fix.', 'text-secondary'], ['refer', 'Refer back to the panel', 'Ask the panel chair to review the verdict or a revision again.', 'text-error']] as [$val, $label, $hint, $c])
                                    <label class="relative flex cursor-pointer items-start gap-space-sm rounded-lg bg-surface-container-lowest p-space-sm shadow-sm transition-all hover:bg-surface-bright">
                                        <input type="radio" name="decision" value="{{ $val }}" x-model="decision" class="mt-1 {{ $c }} focus:ring-primary">
                                        <div class="flex flex-col"><span class="font-label-md text-label-md font-bold {{ $val === 'refer' ? 'text-error' : 'text-on-surface' }}">{{ $label }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">{{ $hint }}</span></div>
                                    </label>
                                @endforeach
                            </div>
                            <div x-show="decision !== 'sign' && state === 'pending'" x-cloak>
                                <textarea x-model="note" rows="2" placeholder="What needs to change? The team or the panel sees this note." class="w-full rounded-lg border-0 bg-surface-container-lowest p-space-sm font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                            </div>
                            <div class="flex flex-col items-stretch justify-between gap-space-sm rounded-lg bg-surface-container-lowest p-space-sm sm:flex-row sm:items-center">
                                <label class="flex items-start gap-2 font-body-sm text-body-sm text-on-surface-variant"><input type="checkbox" x-model="confirmed" :disabled="state !== 'pending'" class="mt-0.5 rounded text-primary focus:ring-primary"><span>I read the revised manuscript and the revision list. My name and the time are recorded in the audit log.</span></label>
                                <div class="flex items-center justify-end gap-space-xs">
                                    <button type="button" x-show="state !== 'pending'" x-cloak @click="undo()" class="rounded-lg bg-surface-container px-space-md py-2 font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high">Undo</button>
                                    <button type="button" :disabled="!canAct" @click="act()" x-show="state === 'pending'" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-container px-space-lg py-2 font-label-md text-label-md font-bold text-on-primary shadow-md transition-all hover:bg-primary disabled:cursor-not-allowed disabled:opacity-50"><span class="material-symbols-outlined text-[18px]">verified</span><span x-text="decision === 'sign' ? 'Sign' : (decision === 'return' ? 'Return' : 'Refer back')"></span></button>
                                </div>
                            </div>
                            <p class="font-body-sm text-body-sm text-outline" x-show="state !== 'pending'" x-cloak>Sample only: nothing was saved or sent.</p>
                        </div>
                    </div>
                </div>

                {{-- Queue --}}
                <div class="flex flex-col gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex items-center gap-1 overflow-x-auto pb-1">
                        @foreach ($tabs as $key => $label)
                            <button type="button" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'" class="whitespace-nowrap rounded-lg px-3 py-1.5 font-label-md text-label-md transition-colors">{{ $label }} ({{ $key === 'mine' ? $mineInQueue : $count($key) }})</button>
                        @endforeach
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead><tr class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-outline"><th class="px-space-md py-3 font-semibold">Project</th><th class="px-space-md py-3 font-semibold">Stage</th><th class="px-space-md py-3 font-semibold">Document</th><th class="px-space-md py-3 font-semibold">Status</th><th class="px-space-md py-3 text-right font-semibold">Action</th></tr></thead>
                            <tbody class="divide-y divide-surface-container-low font-body-sm text-body-sm text-on-surface">
                                @foreach ($queue as [$code, $title, $lead, $kind, $doc, $label, $t, $action, $mine, $cat])
                                    <tr class="transition-colors hover:bg-surface-container-low/50" x-show="tab === 'all' ? '{{ $cat }}' !== 'cleared' : tab === '{{ $cat }}'">
                                        <td class="px-space-md py-3"><div class="flex flex-col"><span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $code }}</span><span class="font-body-md text-body-md font-medium text-on-surface">{{ $title }}</span><span class="text-body-sm text-outline">Lead: {{ $lead }}</span></div></td>
                                        <td class="whitespace-nowrap px-space-md py-3"><span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm text-on-surface-variant">{{ $kind }}</span></td>
                                        <td class="whitespace-nowrap px-space-md py-3">{{ $doc }}</td>
                                        <td class="whitespace-nowrap px-space-md py-3"><span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold {{ $tone[$t] }}">{{ $label }}</span></td>
                                        <td class="whitespace-nowrap px-space-md py-3 text-right"><button type="button" @class(['rounded-md px-2.5 py-1 font-label-sm text-label-sm font-semibold transition-colors', 'bg-primary-container text-on-primary hover:bg-primary' => $mine, 'bg-surface-container text-on-surface hover:bg-surface-container-high' => ! $mine])>{{ $action }}</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Right rail --}}
            <div class="flex flex-col gap-space-lg lg:col-span-4">
                <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-primary">linear_scale</span><span class="font-title-md text-title-md text-on-surface">Approval Sheet Signatures</span></div>
                        <span class="rounded-full bg-primary-fixed px-2 py-0.5 font-data-tabular text-data-tabular font-bold text-on-primary-fixed" x-text="(state === 'signed' ? 3 : 2) + ' / 7'"></span>
                    </div>
                    <div class="relative space-y-space-md pl-6 before:absolute before:bottom-2 before:left-2.5 before:top-2 before:w-0.5 before:bg-surface-container-high">
                        @php $last = null; @endphp
                        @foreach (Sample::chain() as $i => [$group, $label, $who, $st, $when])
                            @if ($group !== $last)
                                <p class="-ml-6 font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $group }}</p>
                                @php $last = $group; @endphp
                            @endif
                            <div class="relative flex flex-col rounded-lg p-1.5" @if ($i === 2) :class="state === 'signed' ? '' : 'bg-primary-fixed/20 shadow-sm'" @endif @if ($i > 2) :class="{{ $i === 3 ? "state === 'signed' ? 'bg-primary-fixed/20 shadow-sm' : 'opacity-60'" : "'opacity-60'" }}" @endif>
                                <div class="absolute -left-[26px] top-2 flex h-5 w-5 items-center justify-center rounded-full"
                                    @if ($i === 2) :class="state === 'signed' ? 'bg-primary text-on-primary' : 'bg-primary-container text-on-primary ring-4 ring-primary-fixed'"
                                    @elseif ($i < 2) class="bg-primary text-on-primary"
                                    @else class="bg-surface-container-high text-outline" @endif>
                                    <span class="material-symbols-outlined text-[13px]">{{ $i < 2 ? 'done' : ($i === 2 ? 'draw' : 'lock') }}</span>
                                </div>
                                <span class="font-label-md text-label-md font-bold {{ $st === 'current' ? 'text-primary' : 'text-on-surface' }}">{{ $label }}</span>
                                <span class="font-body-sm text-body-sm text-on-surface-variant">{{ $who }}</span>
                                <span class="text-[11px] font-data-tabular text-data-tabular {{ $st === 'done' ? 'text-outline' : 'text-primary' }}"
                                    @if ($i === 2) x-text="state === 'signed' ? 'Signed just now' : @js($when)" @endif>@if ($i !== 2){{ $when }}@endif</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="font-body-sm text-body-sm text-outline">The committee line carries "Approved with a grade of PASSED" and the date. The Program Head signs last: "Accepted and approved".</p>
                </div>

                <div class="flex flex-col gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[20px] text-secondary">policy</span><span class="font-title-md text-title-md text-on-surface">Before You Sign</span></div>
                        <span class="font-label-sm text-label-sm font-semibold uppercase text-outline">{{ collect(Sample::checks())->where(1, true)->count() }} of {{ count(Sample::checks()) }} ready</span>
                    </div>
                    <div class="space-y-2 pt-1">
                        @foreach (Sample::checks() as [$label, $ok, $detail])
                            <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-2.5">
                                <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px] {{ $ok ? 'text-primary' : 'text-error' }}">{{ $ok ? 'verified' : 'error' }}</span><div class="flex flex-col"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="font-body-sm text-body-sm text-outline">{{ $detail }}</span></div></div>
                                <span class="rounded bg-surface-container-lowest px-2 py-0.5 font-data-tabular text-data-tabular font-bold {{ $ok ? 'text-primary' : 'text-error' }}">{{ $ok ? 'YES' : 'NO' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px] text-outline">lock_clock</span><span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Audit Log</span></div>
                    <p class="font-body-sm text-body-sm text-outline">Every signature, verdict and revision check is kept with who did it and when. Entries cannot be edited.</p>
                    <div class="space-y-1.5 pt-1 font-body-sm text-body-sm text-on-surface-variant">
                        @foreach (Sample::audit() as [$text, $when, $st])
                            @if ($st === 'current')
                                <div class="flex items-center justify-between font-medium text-primary"><span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-primary" :class="state === 'pending' && 'animate-ping'"></span><span x-text="state === 'signed' ? 'Research facilitator signed' : (state === 'pending' ? @js($text) : 'Research facilitator ' + (state === 'returned' ? 'returned it' : 'referred it back'))"></span></span><span class="font-data-tabular text-data-tabular" x-text="state === 'pending' ? @js($when) : 'Just now'"></span></div>
                            @else
                                <div class="flex items-center justify-between"><span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-primary"></span>{{ $text }}</span><span class="font-data-tabular text-data-tabular text-outline">{{ $when }}</span></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
