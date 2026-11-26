@php
    $cfg = App\Support\SampleEvaluation::config();
    $p = $cfg['project'];
@endphp

<x-app-layout>
    <x-slot name="title">Evaluations</x-slot>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('evaluation', (cfg) => ({
                cfg,
                stage: 'final',
                student: 0,
                mine: JSON.parse(JSON.stringify(cfg.mine)),
                submitted: false,
                verdict: null,
                reason: '',
                recorded: false,
                get s() { return this.cfg.stages[this.stage] },
                get panelParts() { return this.s.parts.filter(p => p.by === 'panel') },
                clamp(v, max) { v = parseFloat(v); if (isNaN(v)) v = 0; return Math.min(max, Math.max(0, Math.round(v * 2) / 2)) },
                val(p) { const m = this.mine[this.stage][p.key]; return p.shared ? m : m[this.student] },
                setVal(p, v) { v = this.clamp(v, p.max); if (p.shared) this.mine[this.stage][p.key] = v; else this.mine[this.stage][p.key][this.student] = v; this.recorded = false },
                other(o, p, i = this.student) { const m = o[this.stage][p.key]; return p.shared ? m : m[i] },
                // average of the panelists who have submitted (the others always, the chair once submitted)
                avg(p, i = this.student) {
                    const vals = this.cfg.others.map(o => this.other(o, p, i));
                    if (this.submitted) vals.push(p.shared ? this.mine[this.stage][p.key] : this.mine[this.stage][p.key][i]);
                    return vals.reduce((a, b) => a + b, 0) / vals.length;
                },
                fixed(p, i = this.student) { return this.cfg.readonly[p.key][i] },
                part(p, i = this.student) { return p.by === 'panel' ? this.avg(p, i) : this.fixed(p, i) },
                mineTotal(i = this.student) {
                    return this.s.parts.reduce((t, p) => t + (p.by === 'panel' ? (p.shared ? this.mine[this.stage][p.key] : this.mine[this.stage][p.key][i]) : this.fixed(p, i)), 0)
                },
                total(i = this.student) { return this.s.parts.reduce((t, p) => t + this.part(p, i), 0) },
                band(t) { return this.s.bands.find(b => t >= b[0]) },
                get computed() { return this.band(this.total()) },
                get differs() { return this.verdict !== null && this.verdict !== this.computed[1] },
                fmt(n) { return (Math.round(n * 100) / 100).toFixed(2) },
                setStage(k) { this.stage = k; this.verdict = null; this.recorded = false },
            }));
        });
    </script>

    <div class="mx-auto w-full max-w-[1600px] space-y-space-lg px-space-lg py-space-lg" x-data="evaluation(@js($cfg))">

        {{-- Header --}}
        <div class="flex flex-col gap-space-md">
            <div class="flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                <a href="{{ route('dashboard') }}" class="transition-colors hover:text-primary">Academy</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="font-semibold text-primary">Evaluations</span>
                <span class="ml-2 rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
            </div>
            <div class="flex flex-col justify-between gap-space-md xl:flex-row xl:items-center">
                <div class="flex flex-wrap items-center gap-space-sm">
                    <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Defense Evaluation</h1>
                    <span class="inline-flex items-center gap-space-xs rounded-full bg-primary-fixed px-space-sm py-1 font-label-sm text-label-sm uppercase tracking-wider text-on-primary-fixed-variant"><span class="material-symbols-outlined text-[14px]">description</span><span x-text="s.form"></span></span>
                </div>
                <div class="flex flex-wrap items-center gap-space-sm">
                    <div class="flex items-center gap-1 rounded-xl bg-surface-container p-1">
                        <template x-for="(st, key) in cfg.stages" :key="key">
                            <button type="button" @click="setStage(key)" :class="stage === key ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'" class="rounded-lg px-space-md py-space-xs font-label-md text-label-md transition-all" x-text="st.label"></button>
                        </template>
                    </div>
                    <button type="button" class="inline-flex items-center gap-space-xs rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container-low"><span class="material-symbols-outlined text-[18px] text-secondary">picture_as_pdf</span><span>Export sheet (PDF)</span></button>
                    <button type="button" @click="submitted = true" :disabled="submitted" class="inline-flex items-center gap-space-xs rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary disabled:cursor-not-allowed disabled:opacity-60">
                        <span class="material-symbols-outlined text-[18px]" x-text="submitted ? 'task_alt' : 'check_circle'"></span><span x-text="submitted ? 'Evaluation submitted' : 'Submit my evaluation'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Form notice --}}
        <div class="flex items-start gap-space-sm rounded-xl bg-secondary-container/60 p-space-md">
            <span class="material-symbols-outlined mt-0.5 text-[20px] text-tertiary">info</span>
            <p class="font-body-sm text-body-sm text-on-secondary-container">The scoring rows of the official <strong x-text="s.form"></strong> will appear under each part once the form is loaded. Until then each part takes a single score out of its maximum. <span class="font-semibold" x-text="s.rule"></span>.</p>
        </div>

        {{-- Project banner --}}
        <section class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <div class="flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-space-xs">
                    <div class="flex items-center gap-space-sm"><span class="rounded-md bg-secondary-container px-space-sm py-0.5 font-data-tabular text-data-tabular font-semibold text-on-secondary-container">{{ $p['code'] }}</span><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Evaluating as {{ auth()->user()->name }} (Panel Chair)</span></div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">{{ $p['title'] }}</h2>
                </div>
                <div class="grid shrink-0 grid-cols-1 gap-space-md sm:grid-cols-3 lg:gap-space-lg">
                    <div class="flex items-start gap-space-sm"><div class="rounded-lg bg-surface-container-low p-space-xs text-primary"><span class="material-symbols-outlined text-[20px]">groups</span></div><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase text-outline">Team</span><span class="font-body-md text-body-md font-medium text-on-surface">{{ $p['team'] }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">{{ count($cfg['students']) }} students</span></div></div>
                    <div class="flex items-start gap-space-sm"><div class="rounded-lg bg-surface-container-low p-space-xs text-primary"><span class="material-symbols-outlined text-[20px]">supervisor_account</span></div><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase text-outline">Adviser</span><span class="font-body-md text-body-md font-medium text-on-surface">{{ $p['adviser'] }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">Not on the panel</span></div></div>
                    <div class="flex items-start gap-space-sm"><div class="rounded-lg bg-surface-container-low p-space-xs text-primary"><span class="material-symbols-outlined text-[20px]">event_available</span></div><div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase text-outline">Defense slot</span><span class="font-data-tabular text-data-tabular font-medium text-on-surface">{{ $p['slot'] }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">{{ $p['room'] }}</span></div></div>
                </div>
            </div>
        </section>

        {{-- Student tabs: grades are individual --}}
        <div class="flex flex-wrap items-center gap-space-sm">
            <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Student</span>
            <div class="flex flex-wrap items-center gap-1 rounded-xl bg-surface-container p-1">
                <template x-for="(name, i) in cfg.students" :key="i">
                    <button type="button" @click="student = i" :class="student === i ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'" class="rounded-lg px-space-md py-space-xs font-label-md text-label-md transition-all" x-text="name"></button>
                </template>
            </div>
            <span class="font-body-sm text-body-sm text-outline">Each student has their own grade.</span>
        </div>

        <div class="grid grid-cols-1 items-start gap-gutter lg:grid-cols-12">

            {{-- Scoring --}}
            <div class="space-y-space-md lg:col-span-8">
                <template x-for="(p, idx) in s.parts" :key="stage + p.key">
                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        <div class="flex flex-col justify-between gap-space-sm sm:flex-row sm:items-center">
                            <div class="flex items-center gap-space-sm">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-fixed font-data-tabular text-data-tabular font-bold text-on-primary-fixed-variant" x-text="String(idx + 1).padStart(2, '0')"></span>
                                <div><h3 class="font-title-md text-title-md text-on-surface" x-text="p.label"></h3><p class="font-body-sm text-body-sm text-outline" x-text="p.note"></p></div>
                            </div>
                            <span class="w-fit rounded-full bg-secondary-container px-space-sm py-0.5 font-label-sm text-label-sm uppercase text-on-secondary-container" x-text="'Maximum: ' + p.max"></span>
                        </div>

                        <template x-if="p.by === 'panel'">
                            <div class="grid grid-cols-1 items-center gap-space-md rounded-lg bg-surface-container-low p-space-md md:grid-cols-12">
                                <div class="md:col-span-7"><input type="range" min="0" :max="p.max" step="0.5" :value="val(p)" @input="setVal(p, $event.target.value)" :disabled="submitted" class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-surface-container-highest accent-primary disabled:cursor-not-allowed disabled:opacity-60"></div>
                                <div class="flex items-center justify-between gap-space-md md:col-span-5 md:justify-end">
                                    <div class="flex items-center gap-space-xs">
                                        <input type="number" min="0" :max="p.max" step="0.5" :value="val(p)" @input="setVal(p, $event.target.value)" :disabled="submitted" class="w-20 rounded-lg border-0 bg-surface-container-lowest px-space-xs py-1 text-center font-data-tabular text-data-tabular text-on-surface shadow-sm focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-60">
                                        <span class="font-data-tabular text-data-tabular text-outline" x-text="'/ ' + p.max"></span>
                                    </div>
                                    <div class="flex flex-col items-end"><span class="font-label-sm text-label-sm uppercase text-outline">Panel average</span><span class="font-data-tabular text-data-tabular font-bold text-primary" x-text="fmt(avg(p))"></span></div>
                                </div>
                            </div>
                        </template>
                        <template x-if="p.by !== 'panel'">
                            <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-space-md">
                                <span class="font-body-sm text-body-sm text-on-surface-variant" x-text="p.by === 'adviser' ? 'Entered by the adviser' : 'Average of the team members'"></span>
                                <div class="flex items-baseline gap-1"><span class="font-data-tabular text-data-tabular text-lg font-bold text-primary" x-text="fmt(fixed(p))"></span><span class="font-data-tabular text-data-tabular text-outline" x-text="'/ ' + p.max"></span></div>
                            </div>
                        </template>

                        <template x-if="p.by === 'panel'">
                            <div class="space-y-space-xs">
                                <label class="font-label-sm text-label-sm uppercase text-on-surface-variant">Comment (optional)</label>
                                <input type="text" placeholder="Short note for the team and the revision list" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Verdict --}}
                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Verdict</h3>
                        <span class="font-label-sm text-label-sm uppercase text-outline">Issued by the panel chair</span>
                    </div>
                    <div x-show="!submitted" class="flex items-start gap-space-xs rounded-lg bg-amber-50 p-space-sm text-amber-900">
                        <span class="material-symbols-outlined text-[18px]">lock</span>
                        <p class="font-body-sm text-body-sm">The verdict opens after all three panelists have submitted. Dr. Marcus Vance and Dr. Sarah Lin have. Submit yours first.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-sm" :class="!submitted && 'pointer-events-none opacity-50'">
                        <span class="font-label-sm text-label-sm uppercase text-outline">Computed from the scores:</span>
                        <span class="rounded-full px-space-md py-space-xs font-label-md text-label-md font-semibold" :class="computed[2]" x-text="computed[1]"></span>
                    </div>
                    <div class="flex flex-wrap gap-space-sm" :class="!submitted && 'pointer-events-none opacity-50'">
                        <template x-for="b in s.bands" :key="b[1]">
                            <button type="button" @click="verdict = b[1]; recorded = false" :class="verdict === b[1] ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container'" class="rounded-full px-space-md py-space-xs font-label-md text-label-md transition-colors" x-text="b[1]"></button>
                        </template>
                    </div>
                    <div x-show="differs" x-cloak class="space-y-space-xs rounded-lg bg-error-container/40 p-space-sm">
                        <p class="font-body-sm text-body-sm font-semibold text-on-error-container">This differs from the computed verdict. A written reason is required and goes in the audit log.</p>
                        <textarea x-model="reason" rows="2" placeholder="Reason for the different verdict" class="w-full rounded-lg border-0 bg-surface-container-lowest p-space-sm font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                    </div>
                    <div class="space-y-space-xs">
                        <label class="font-label-sm text-label-sm uppercase text-on-surface-variant">Panel comments and required revisions</label>
                        <textarea rows="4" placeholder="These become the revision list the team must complete." class="w-full rounded-lg border-0 bg-surface-container-low p-space-md font-body-md text-body-md text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                    </div>
                    <div class="flex items-center justify-between gap-space-sm">
                        <span class="font-body-sm text-body-sm text-outline" x-text="recorded ? 'Sample only: nothing was saved.' : 'The verdict is final once recorded. Only an admin can reopen it, with a reason.'"></span>
                        <button type="button" :disabled="!submitted || !verdict || (differs && !reason.trim())" @click="recorded = true" class="shrink-0 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary disabled:cursor-not-allowed disabled:opacity-50">Record verdict</button>
                    </div>
                </div>
            </div>

            {{-- Right rail --}}
            <div class="space-y-space-md lg:col-span-4">
                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-outline" x-text="'Grade for ' + cfg.students[student]"></span><span class="material-symbols-outlined text-[20px] text-primary">analytics</span></div>
                    <div class="space-y-space-xs rounded-xl bg-surface-container-low p-space-md">
                        <div class="flex items-baseline gap-space-xs"><span class="font-display-lg text-display-lg text-primary" x-text="fmt(total())"></span><span class="font-title-md text-title-md text-outline">/ 100</span></div>
                        <div class="flex flex-wrap items-center gap-space-xs">
                            <span class="rounded-full px-space-sm py-0.5 font-label-sm text-label-sm font-semibold" :class="computed[2]" x-text="computed[1]"></span>
                            <span class="font-label-sm text-label-sm text-on-surface-variant" x-text="submitted ? 'Average of 3 panelists' : 'Average of 2 submitted panelists'"></span>
                        </div>
                    </div>
                    <div class="space-y-space-sm">
                        <template x-for="p in s.parts" :key="p.key">
                            <div>
                                <div class="flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant"><span x-text="p.label"></span><span class="font-data-tabular text-data-tabular" x-text="fmt(part(p)) + ' / ' + p.max"></span></div>
                                <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full bg-primary" :style="'width:' + Math.min(100, part(p) / p.max * 100) + '%'"></div></div>
                            </div>
                        </template>
                    </div>
                    <p class="font-body-sm text-body-sm text-outline" x-text="s.rule"></p>
                </div>

                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between"><h3 class="font-title-md text-title-md text-on-surface">Panel Scores</h3><span class="rounded-full bg-secondary-container px-space-sm py-0.5 font-label-sm text-label-sm text-on-secondary-container" x-text="(submitted ? 3 : 2) + ' / 3 submitted'"></span></div>
                    <div class="space-y-space-sm">
                        <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-space-sm">
                            <div class="flex min-w-0 flex-col"><span class="truncate font-body-md text-body-md font-semibold text-on-surface">{{ $cfg['chair'] }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">Panel chair (you)</span></div>
                            <div class="flex shrink-0 flex-col items-end"><span class="font-data-tabular text-data-tabular font-bold text-on-surface" x-text="fmt(mineTotal())"></span><span class="font-label-sm text-label-sm" :class="submitted ? 'text-primary' : 'text-amber-700'" x-text="submitted ? 'Submitted' : 'In progress'"></span></div>
                        </div>
                        <template x-for="o in cfg.others" :key="o.name">
                            <div class="flex items-center justify-between rounded-lg bg-surface-container-low p-space-sm">
                                <div class="flex min-w-0 flex-col"><span class="truncate font-body-md text-body-md font-semibold text-on-surface" x-text="o.name"></span><span class="font-body-sm text-body-sm text-on-surface-variant" x-text="o.role"></span></div>
                                <div class="flex shrink-0 flex-col items-end"><span class="font-data-tabular text-data-tabular font-bold text-on-surface" x-text="fmt(s.parts.reduce((t, p) => t + (p.by === 'panel' ? other(o, p) : fixed(p)), 0))"></span><span class="font-label-sm text-label-sm text-primary">Submitted</span></div>
                            </div>
                        </template>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-inverse-surface p-space-md text-inverse-on-surface">
                        <div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase text-outline-variant">Panel average</span><span class="font-body-sm text-body-sm text-surface-variant" x-text="(submitted ? 3 : 2) + ' of 3 submitted'"></span></div>
                        <div class="flex items-baseline gap-1"><span class="font-headline-md text-headline-md text-surface-container-lowest" x-text="fmt(total())"></span><span class="font-label-sm text-label-sm text-outline-variant">/ 100</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
