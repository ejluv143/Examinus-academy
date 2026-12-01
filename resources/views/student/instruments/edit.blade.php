@php
    $in = 'w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary';
    $btn = 'inline-flex items-center gap-1 rounded-lg bg-surface-container px-space-sm py-1 font-label-md text-label-md font-semibold text-on-surface hover:bg-surface-container-high';
    $card = 'mt-space-lg rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40';
    $h2 = 'font-heading text-[17px] font-semibold text-on-surface';
    $lbl = 'font-label-md text-label-md text-secondary';
@endphp
<x-app-layout>
    <x-slot name="title">{{ $instrument->title }}</x-slot>

    <script>
        window.instrumentEditor = (cfg) => ({
            type: cfg.type, title: cfg.title, d: cfg.data, saveUrl: cfg.saveUrl, printUrl: cfg.printUrl, isoExtra: cfg.isoExtra,
            state: 'saved', stamp: '', error: '', timer: null, tab: 'e1',
            init() {
                this.$watch('d', () => this.touch(), { deep: true });
                this.$watch('title', () => this.touch());
                window.addEventListener('beforeunload', (e) => { if (this.state === 'dirty' || this.state === 'saving') { e.preventDefault(); e.returnValue = ''; } });
            },
            touch() { this.state = 'dirty'; clearTimeout(this.timer); this.timer = setTimeout(() => this.save(), 1200); },
            async save() {
                clearTimeout(this.timer);
                this.state = 'saving'; this.error = '';
                try {
                    const response = await fetch(this.saveUrl, {
                        method: 'PUT', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ title: this.title, data: this.d }),
                    });
                    if (! response.ok) { const body = await response.json().catch(() => ({})); throw new Error(body.message || (response.status === 419 ? 'Your session expired. Reload the page and sign in again.' : 'Could not save (' + response.status + ').')); }
                    this.state = 'saved'; this.stamp = new Date().toLocaleTimeString();
                } catch (e) { this.state = 'error'; this.error = e.message; }
            },
            async print() { if (this.state !== 'saved') await this.save(); if (this.state === 'saved') window.open(this.printUrl, '_blank', 'noopener'); },

            // The same formulas the printed form uses (see App\Support\InstrumentScores).
            mean(list) { const r = list.map(Number).filter(n => n >= 1 && n <= 5); return r.length ? Math.round(r.reduce((a, b) => a + b, 0) / r.length * 100) / 100 : null; },
            reading(m) { if (m === null) return ''; return m >= 4.5 ? 'Strongly Agree · Highly Acceptable' : m >= 3.5 ? 'Agree · Acceptable' : m >= 2.5 ? 'Neutral · Moderately Acceptable' : m >= 1.5 ? 'Disagree · Slightly Acceptable' : 'Strongly Disagree · Not Acceptable'; },
            ratings(groups) { return groups.flatMap(g => g.statements.map(s => s.rating)); },
            seconds(t) { const v = t.filter(x => x !== '' && x !== null && ! isNaN(Number(x))).map(Number); return v.length ? Math.round(v.reduce((a, b) => a + b, 0) / v.length * 100) / 100 : null; },
            reduction(task) { const m = this.seconds(task.manual.t), s = this.seconds(task.system.t); return (m !== null && s !== null && m > 0) ? Math.round((m - s) / m * 1000) / 10 : null; },
            m2(n) { return n === null || n === undefined ? '–' : Number(n).toFixed(2); },
            fmt(n, suffix = '') { return n === null || n === undefined ? '–' : n + suffix; },
            counts(module) { const c = module.cases; return { planned: c.length, passed: c.filter(x => x.status === 'pass').length }; },
            totals() { return this.d.modules.reduce((t, m) => { const c = this.counts(m); return { planned: t.planned + c.planned, passed: t.passed + c.passed }; }, { planned: 0, passed: 0 }); },
            rate(c) { return c.planned ? Math.round(c.passed / c.planned * 1000) / 10 : 0; },
            outcome(c) { return c.planned && c.passed === c.planned ? 'Validated' : 'Needs correction'; },
            usabilityTasks() { const all = this.d.roles.flatMap(r => r.tasks).filter(t => t.result); const n = all.length; const f = k => all.filter(t => t.result === k).length; return { n, completed: f('completed'), assisted: f('assisted'), not_completed: f('not_completed') }; },
            pct(a, n) { return n ? Math.round(a / n * 1000) / 10 + '%' : '–'; },
            auditRate(rows, expected) { const of = rows.filter(r => (r.expected || '').trim().toLowerCase() === expected); const yes = of.filter(r => r.result === 'yes').length; return of.length ? { yes, of: of.length, p: Math.round(yes / of.length * 1000) / 10 } : null; },
            addIso(name) { if (! name || this.d.e1.groups.some(g => g.name === name)) return; this.d.e1.groups.push({ name, statements: this.isoExtra[name].map(t => ({ text: t, rating: null })) }); },
        });
    </script>

    <div class="mx-auto w-full max-w-6xl px-space-lg pb-space-xl" x-data="instrumentEditor({{ \Illuminate\Support\Js::from(['type' => $instrument->type, 'title' => $instrument->title, 'data' => $data, 'saveUrl' => route('student.instruments.update', $instrument), 'printUrl' => route('instruments.print', $instrument), 'isoExtra' => \App\Support\InstrumentTemplates::ISO_EXTRA]) }})">
        {{-- Toolbar --}}
        <div class="sticky top-0 z-30 -mx-space-lg flex flex-wrap items-center gap-space-sm border-b border-outline-variant/40 bg-surface/95 px-space-lg py-space-sm backdrop-blur">
            <a href="{{ route('student.instruments.index') }}" class="flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All forms</a>
            <label class="sr-only" for="form-title">Form title</label>
            <input id="form-title" x-model="title" maxlength="200" class="min-w-56 flex-1 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-label-md text-label-md font-semibold text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
            <span class="font-label-sm text-label-sm" :class="state === 'error' ? 'text-rose-600' : 'text-secondary'" role="status" x-text="state === 'saving' ? 'Saving…' : state === 'dirty' ? 'Unsaved changes' : state === 'error' ? error : (stamp ? 'Saved ' + stamp : 'Saved')"></span>
            <button type="button" @click="save()" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-surface hover:bg-surface-container-high">Save</button>
            <button type="button" @click="print()" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary"><span class="material-symbols-outlined text-[18px]">print</span>Print / PDF</button>
        </div>

        @include('student.instruments.review-banner', ['review' => $instrument->review])

        <fieldset @disabled($locked) class="contents">
            @include('student.instruments.edit-'.$instrument->type)
        </fieldset>
    </div>
</x-app-layout>
