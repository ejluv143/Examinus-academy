<x-app-layout>
    <x-slot name="title">Progress Journal</x-slot>

    <div class="mx-auto w-full max-w-5xl space-y-space-lg p-space-lg" x-data="journalApp()" x-init="load()">
        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                    <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="font-semibold text-on-surface">Progress Journal</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Progress Journal</h1>
                <p class="mt-0.5 font-body-md text-body-md text-secondary">Your own weekly entries (D19) for team <strong class="text-on-surface">{{ $team->alias }}</strong>. Only you and, later, your adviser can read them.</p>
            </div>
            <span x-show="loaded" x-cloak class="self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold" :class="thisWeekDone ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'" x-text="thisWeekDone ? 'This week is done' : 'No entry yet this week'"></span>
        </div>


        <div x-show="status" x-cloak class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
            <div class="space-y-space-sm lg:col-span-5">
                <div x-show="current()?.locked" x-cloak class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Week of <span x-text="fmt(week)"></span></h2>
                    <p class="font-body-md text-body-md text-secondary">Your adviser acknowledged this entry, so it is locked.</p>
                </div>
                <form x-show="! current()?.locked" @submit.prevent="body.trim().length >= 10 ? save() : (error = 'Write at least 10 characters about your week.')" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface" x-text="current() ? 'Edit entry' : 'Write an entry'"></h2>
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
                    <button :disabled="saving" class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary shadow-sm transition-colors hover:bg-primary disabled:opacity-60" x-text="current() ? 'Save changes' : 'Save entry'"></button>
                </form>
            </div>

            <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-7">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">My entries <span class="font-body-md text-body-md text-secondary">(<span x-text="entries.length"></span>)</span></h2>
                <template x-for="e in entries" :key="e.id">
                    <article class="rounded-lg bg-surface-container-low p-space-md">
                        <div class="flex items-center justify-between gap-space-sm">
                            <span class="font-label-md text-label-md font-semibold text-on-surface">Week of <span x-text="fmt(e.weekOf)"></span></span>
                            <span class="flex items-center gap-space-xs font-label-sm text-label-sm text-secondary">
                                <span x-text="e.hours + ' h'"></span>
                                <span x-show="e.locked" class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">Acknowledged</span>
                                <button type="button" x-show="! e.locked && weeks.includes(e.weekOf)" @click="week = e.weekOf; pick()" class="font-medium text-primary hover:underline">Edit</button>
                            </span>
                        </div>
                        <div class="rich-text mt-space-xs" x-html="e.bodyHtml"></div>
                    </article>
                </template>
                <p x-show="loaded && entries.length === 0" x-cloak class="font-body-md text-body-md text-secondary">No entries yet. Write your first one for this week.</p>
            </div>
        </div>
    </div>

    <script>
        function journalApp() {
            return {
                entries: [], weeks: [], week: '', body: '', editor: null, hours: '', loaded: false, saving: false, status: '', error: '',
                get thisWeekDone() { return this.entries.some(e => e.weekOf === this.weeks[0]); },
                current() { return this.entries.find(e => e.weekOf === this.week); },
                async load() {
                    try {
                        const d = (await gql('{ journal { weeks entries { id weekOf body bodyHtml hours locked } } }')).journal;
                        this.entries = d.entries; this.weeks = d.weeks; this.week = this.week || d.weeks[0]; this.pick(); this.loaded = true;
                    } catch (e) { this.error = e.message; }
                },
                pick() { const c = this.current(); this.body = c?.body ?? ''; this.hours = c?.hours ?? ''; this.editor?.update({ value: this.body }); },
                async rich(el) { this.editor = await academyEditor(el, { value: this.body, placeholder: 'Tasks finished, problems met, what is next', onChange: (v) => this.body = v }); },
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
