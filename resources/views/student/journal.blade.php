<x-app-layout>
    <x-slot name="title">Progress Journal</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="journalApp()" x-init="load()">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Journal (D19)</span></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Progress Journal</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">A few lines each week about what you did, what got in the way and what is next. Only you and your adviser can read your entries.</p>
            </div>
            <dl x-show="loaded" x-cloak class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Entries</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface" x-text="entries.length"></dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Hours</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface" x-text="totalHours()"></dd></div>
            </dl>
        </div>

        <div x-show="status" x-cloak class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        {{-- The weeks you can still write, newest first --}}
        <section x-show="loaded" x-cloak class="mt-space-xl" aria-label="Weeks">
            <div class="flex items-baseline justify-between"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Weeks</h2><span class="font-body-sm text-body-sm" :class="thisWeekDone ? 'text-emerald-700' : 'text-amber-700'" x-text="thisWeekDone ? 'This week is done' : 'No entry yet this week'"></span></div>
            <ol class="mt-space-sm flex gap-space-xs overflow-x-auto pb-1">
                <template x-for="(w, i) in weeks" :key="w">
                    <li>
                        <button type="button" @click="week = w; pick()" :aria-current="w === week ? 'true' : null"
                            class="flex w-[5.5rem] flex-col items-center gap-1 rounded-xl px-2 py-space-sm text-center transition-colors"
                            :class="w === week ? 'bg-on-surface text-surface' : 'hover:bg-surface-container-low'">
                            <span class="font-label-sm text-label-sm uppercase tracking-wider" :class="w === week ? 'opacity-70' : 'text-outline'" x-text="i === 0 ? 'This week' : 'Week of'"></span>
                            <span class="font-label-md text-label-md font-semibold" x-text="short(w)"></span>
                            <span class="flex h-6 w-6 items-center justify-center rounded-full" :class="entryFor(w)?.locked ? 'bg-emerald-500 text-white' : (entryFor(w) ? 'bg-primary text-on-primary' : 'border border-dashed ' + (w === week ? 'border-surface/60' : 'border-outline-variant'))"><span class="material-symbols-outlined text-[14px]" x-text="entryFor(w)?.locked ? 'verified' : (entryFor(w) ? 'check' : '')"></span></span>
                            <span class="font-body-sm text-[12px]" :class="w === week ? 'opacity-80' : 'text-secondary'" x-text="entryFor(w) ? entryFor(w).hours + ' h' : 'Empty'"></span>
                        </button>
                    </li>
                </template>
            </ol>
        </section>

        <div class="mt-space-xl grid grid-cols-1 items-start gap-x-space-xl gap-y-space-lg border-t border-outline-variant/40 pt-space-lg lg:grid-cols-12">
            {{-- Write --}}
            <div class="lg:col-span-5">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface" x-text="current() ? 'Edit this week' : 'Write this week'"></h2>
                <p class="mt-1 font-body-sm text-body-sm text-secondary">Week of <span class="font-semibold text-on-surface" x-text="range(week)"></span></p>

                <div x-show="current()?.locked" x-cloak class="mt-space-md flex items-start gap-space-sm rounded-xl bg-emerald-50 p-space-md font-body-md text-body-md text-emerald-900 ring-1 ring-emerald-200"><span class="material-symbols-outlined mt-0.5 text-[20px] text-emerald-700">verified</span><span>Your adviser acknowledged this entry, so it is locked.</span></div>

                <form x-show="! current()?.locked" @submit.prevent="body.trim().length >= 10 ? save() : (error = 'Write at least 10 characters about your week.')" class="mt-space-md space-y-space-md">
                    <div>
                        <label for="week_of" class="font-label-md text-[13px] font-medium text-on-surface">Week of</label>
                        <select id="week_of" x-model="week" @change="pick()" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <template x-for="(w, i) in weeks" :key="w"><option :value="w" :selected="w === week" x-text="range(w) + (i === 0 ? ' (this week)' : '')"></option></template>
                        </select>
                    </div>
                    <div>
                        <label for="body" class="font-label-md text-[13px] font-medium text-on-surface">What did you do this week?</label>
                        <div id="body" class="rich-field mt-1" x-init="rich($el)" wire:ignore></div>
                    </div>
                    <div>
                        <label for="hours" class="font-label-md text-[13px] font-medium text-on-surface">Hours worked</label>
                        <input id="hours" x-model="hours" type="number" min="0" max="80" step="0.5" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <button :disabled="saving" class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary disabled:opacity-60" x-text="current() ? 'Save changes' : 'Save entry'"></button>
                </form>
            </div>

            {{-- Timeline --}}
            <div class="lg:col-span-7 lg:border-l lg:border-outline-variant/40 lg:pl-space-xl">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">My entries <span class="font-body-md text-body-md font-normal text-secondary">(<span x-text="entries.length"></span>)</span></h2>
                <ol class="relative mt-space-md space-y-space-lg before:absolute before:bottom-1 before:left-[5px] before:top-1 before:w-px before:bg-outline-variant/60">
                    <template x-for="e in entries" :key="e.id">
                        <li class="relative pl-space-lg">
                            <span class="absolute left-0 top-1.5 h-[11px] w-[11px] rounded-full ring-4 ring-surface" :class="e.locked ? 'bg-emerald-500' : 'bg-primary'"></span>
                            <div class="flex flex-wrap items-baseline justify-between gap-x-space-sm">
                                <span class="font-label-md text-label-md font-semibold text-on-surface" x-text="range(e.weekOf)"></span>
                                <span class="flex items-center gap-space-sm font-label-sm text-label-sm text-secondary">
                                    <span class="font-data-tabular" x-text="e.hours + ' h'"></span>
                                    <span x-show="e.locked" class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">Acknowledged</span>
                                    <button type="button" x-show="! e.locked && weeks.includes(e.weekOf)" @click="week = e.weekOf; pick(); window.scrollTo({ top: 0, behavior: 'smooth' })" class="font-medium text-primary hover:underline">Edit</button>
                                </span>
                            </div>
                            <div class="rich-text mt-space-xs" x-html="e.bodyHtml"></div>
                        </li>
                    </template>
                </ol>
                <p x-show="loaded && entries.length === 0" x-cloak class="mt-space-md font-body-md text-body-md text-secondary">No entries yet. Pick this week above and write your first one.</p>
            </div>
        </div>
    </div>

    <script>
        function journalApp() {
            return {
                entries: [], weeks: [], week: '', body: '', editor: null, hours: '', loaded: false, saving: false, status: '', error: '',
                get thisWeekDone() { return this.entries.some(e => e.weekOf === this.weeks[0]); },
                entryFor(w) { return this.entries.find(e => e.weekOf === w); },
                totalHours() { return Math.round(this.entries.reduce((n, e) => n + e.hours, 0) * 10) / 10; },
                short(d) { return new Date(d + 'T00:00:00').toLocaleDateString(undefined, { month: 'short', day: 'numeric' }); },
                current() { return this.entries.find(e => e.weekOf === this.week); },
                async load() {
                    try {
                        const d = (await gql('{ journal { weeks entries { id weekOf body bodyHtml hours locked } } }')).journal;
                        this.entries = d.entries; this.weeks = d.weeks; this.week = this.week || d.weeks[0]; this.pick(); this.loaded = true;
                    } catch (e) { this.error = e.message; }
                },
                pick() { const c = this.current(); this.body = c?.body ?? ''; this.hours = c?.hours ?? ''; this.editor?.update({ value: this.body }); },
                async rich(el) { this.editor = await academyEditor(el, { value: this.body, placeholder: 'Tasks finished, problems met, what is next', onChange: (v) => this.body = v }); this.editor.update({ value: this.body }); },
                async save() {
                    this.saving = true; this.error = ''; this.status = '';
                    try {
                        const d = (await gql('mutation($w: Date!, $b: String!, $h: Float!) { saveJournal(weekOf: $w, body: $b, hours: $h) { weekOf } }', { w: this.week, b: this.body, h: parseFloat(this.hours) })).saveJournal;
                        this.status = 'Journal entry for the week of ' + this.fmt(d.weekOf) + ' saved.';
                        await this.load();
                    } catch (e) { this.error = e.message; }
                    this.saving = false;
                },
                fmt(d) { return new Date(d + 'T00:00:00').toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); },
                range(d) { const a = new Date(d + 'T00:00:00'), b = new Date(a); b.setDate(b.getDate() + 6); return a.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + ' to ' + b.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); },
            };
        }
    </script>
</x-app-layout>
