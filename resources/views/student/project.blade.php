<x-app-layout>
    <x-slot name="title">Proposal</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="proposalApp({ system: @js($system) })" x-init="load()">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Proposal</span><template x-if="project?.code"><span class="font-data-tabular normal-case tracking-normal text-primary" x-text="project.code"></span></template></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Project Proposal</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">What your team will build, for whom, and how. Save as often as you like; the Project Manager submits when it is ready.</p>
            </div>
            <ol x-show="project" x-cloak class="flex items-center gap-space-sm font-label-md text-label-md" aria-label="Proposal stage">
                <template x-for="(label, i) in ['Draft', 'Submitted', 'Approved']" :key="label">
                    <li class="flex items-center gap-space-xs"><span class="h-2 w-2 rounded-full" :class="i < stage() ? 'bg-primary' : (i === stage() ? (project?.status === 'revision_requested' ? 'bg-amber-500' : 'bg-primary ring-4 ring-primary/20') : 'bg-outline-variant')"></span><span :class="i === stage() ? 'font-semibold text-on-surface' : 'text-outline'" x-text="i === 1 && project?.status === 'revision_requested' ? 'Sent back' : label"></span><span x-show="i < 2" class="mx-1 h-px w-6 bg-outline-variant"></span></li>
                </template>
            </ol>
        </div>

        <div x-show="status" x-cloak class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div x-show="project?.status === 'revision_requested' && (project?.reviewNote || (project?.revisionSections ?? []).length)" x-cloak class="mt-space-lg rounded-xl bg-amber-50 p-space-md ring-1 ring-amber-200 dark:bg-amber-950/30 dark:ring-amber-800">
            <div class="flex items-start gap-space-sm"><span class="material-symbols-outlined mt-0.5 text-[20px] text-amber-700">rate_review</span>
                <div><h2 class="font-label-md text-label-md font-semibold text-amber-900">Your adviser asked for revisions</h2>
                    <p x-show="(project.revisionSections ?? []).length" class="mt-1 font-body-md text-body-md font-semibold text-amber-900">Please revise: <span x-text="project.revisionSections.join(', ')"></span></p>
                    <p x-show="project.reviewNote" class="mt-1 whitespace-pre-line font-body-md text-body-md text-amber-900/90" x-text="project.reviewNote"></p>
                    <p class="mt-1 font-body-sm text-body-sm text-amber-800">Edit the proposal, save it and submit it again.</p></div></div>
        </div>
        <div x-show="project?.status === 'approved_by_adviser'" x-cloak class="mt-space-lg flex items-start gap-space-sm rounded-xl bg-emerald-50 p-space-md font-body-md text-body-md text-emerald-900 ring-1 ring-emerald-200"><span class="material-symbols-outlined mt-0.5 text-[20px] text-emerald-700">verified</span><span>Your adviser approved this proposal. It is locked now.<span x-show="project?.reviewNote" x-cloak class="mt-1 block whitespace-pre-line" x-text="project?.reviewNote"></span></span></div>
        <div x-show="project && ! editable && project?.status === 'proposed'" x-cloak class="mt-space-lg flex items-start gap-space-sm rounded-xl bg-surface-container p-space-md font-body-md text-body-md text-on-surface-variant"><span class="material-symbols-outlined mt-0.5 text-[20px]">hourglass_top</span><span>Submitted <span x-text="submittedOn()"></span>. Your adviser is reviewing it, so it can't be edited right now.</span></div>

        <div x-show="project" x-cloak class="mt-space-lg grid grid-cols-1 items-start gap-x-space-xl lg:grid-cols-12">
            <form @submit.prevent="save()" class="lg:col-span-9">
                <fieldset :disabled="! editable">
                <section class="grid grid-cols-1 gap-space-md border-t border-outline-variant/40 py-space-lg md:grid-cols-12">
                    <div class="md:col-span-4">
                        <div class="font-data-tabular text-data-tabular text-outline">01</div>
                        <h2 class="font-heading text-[18px] font-semibold text-on-surface">Title and client</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">A short, specific name and who the system is for.</p>
                    </div>
                    <div class="space-y-space-md md:col-span-8">
                        <div>
                            <label for="title" class="font-label-md text-[13px] font-medium text-on-surface">Project title</label><span x-show="flagged('Title')" x-cloak class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900">Revise this</span>
                            <input id="title" x-model="form.title" maxlength="255" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                        </div>
                        <div>
                            <label for="client" class="font-label-md text-[13px] font-medium text-on-surface">Client</label><span x-show="flagged('Client')" x-cloak class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900">Revise this</span>
                            <input id="client" x-model="form.client" maxlength="255" placeholder="Who is the system for? A person, office or company" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                        </div>
                    </div>
                </section>

                <section class="grid grid-cols-1 gap-space-md border-t border-outline-variant/40 py-space-lg md:grid-cols-12">
                    <div class="md:col-span-4">
                        <div class="font-data-tabular text-data-tabular text-outline">02</div>
                        <h2 class="font-heading text-[18px] font-semibold text-on-surface">Scope of the study</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">What the project covers: users, features and the place it is used.</p>
                    </div>
                    <div class="space-y-space-md md:col-span-8">
                        <div>
                            <label for="scope" class="font-label-md text-[13px] font-medium text-on-surface">Scope</label><span x-show="flagged('Scope')" x-cloak class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900">Revise this</span>
                            <div class="rich-field mt-1" id="scope" x-init="rich($el, 'scope', 'What the project covers.')" wire:ignore></div>
                        </div>
                    </div>
                </section>

                <section class="grid grid-cols-1 gap-space-md border-t border-outline-variant/40 py-space-lg md:grid-cols-12">
                    <div class="md:col-span-4">
                        <div class="font-data-tabular text-data-tabular text-outline">03</div>
                        <h2 class="font-heading text-[18px] font-semibold text-on-surface">Limitations</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">What it does not cover, so nobody expects it.</p>
                    </div>
                    <div class="space-y-space-md md:col-span-8">
                        <div>
                            <label for="limitations" class="font-label-md text-[13px] font-medium text-on-surface">Limitations</label><span x-show="flagged('Limitations')" x-cloak class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900">Revise this</span>
                            <div class="rich-field mt-1" id="limitations" x-init="rich($el, 'limitations', 'What it does not cover.')" wire:ignore></div>
                        </div>
                    </div>
                </section>

                {{-- Technology to use belongs to a system defense proposal; a capstone proposal does not ask for it. --}}
                @if ($system)
                <section class="grid grid-cols-1 gap-space-md border-t border-outline-variant/40 py-space-lg md:grid-cols-12">
                    <div class="md:col-span-4">
                        <div class="font-data-tabular text-data-tabular text-outline">04</div>
                        <h2 class="font-heading text-[18px] font-semibold text-on-surface">Technology to use</h2><span x-show="flagged('Technology')" x-cloak class="mt-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900">Revise this</span>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">The framework or language, the database, and for an IoT project the controllers and sensors.</p>
                    </div>
                    <div class="space-y-space-md md:col-span-8">
                        <div>
                            <label for="framework" class="font-label-md text-[13px] font-medium text-on-surface">Framework or programming language</label>
                            <input id="framework" x-model="form.framework" maxlength="255" placeholder="e.g. Laravel, React, Flutter, Python" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                        </div>
                        <div>
                            <label for="database" class="font-label-md text-[13px] font-medium text-on-surface">Database</label>
                            <input id="database" x-model="form.database" maxlength="255" placeholder="e.g. MySQL, PostgreSQL, Firebase" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                        </div>
                        <label class="flex items-center gap-space-xs font-body-md text-body-md text-on-surface"><input type="checkbox" x-model="usesIot" class="rounded border-outline-variant text-primary focus:ring-primary">This project uses IoT hardware</label>
                        <div x-show="usesIot" x-cloak class="space-y-space-md">
                            <div>
                                <label for="controllers" class="font-label-md text-[13px] font-medium text-on-surface">Controllers</label>
                                <input id="controllers" x-model="form.controllers" maxlength="500" placeholder="e.g. ESP32, Arduino Uno, Raspberry Pi" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                            </div>
                            <div>
                                <label for="sensors" class="font-label-md text-[13px] font-medium text-on-surface">Sensors</label>
                                <input id="sensors" x-model="form.sensors" maxlength="500" placeholder="e.g. DHT22 temperature, soil moisture, ultrasonic" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                            </div>
                        </div>
                    </div>
                </section>
                @endif

                </fieldset>
                <div x-show="editable" class="border-t border-outline-variant/40 pt-space-lg lg:hidden"><button :disabled="busy" class="rounded-lg bg-surface-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high disabled:opacity-60">Save draft</button></div>
            </form>

            {{-- Sticky rail: how complete it is, and the two actions --}}
            <aside class="lg:sticky lg:top-24 lg:col-span-3 lg:self-start">
                <div class="border-t border-outline-variant/40 pt-space-lg lg:border-t-0 lg:pt-0">
                    <div class="flex items-baseline justify-between"><h2 class="font-heading text-[15px] font-semibold text-on-surface">Progress</h2><span class="font-data-tabular text-data-tabular text-secondary" x-text="filled() + ' / ' + total()"></span></div>
                    <div class="mt-space-xs flex gap-[3px]" aria-hidden="true"><template x-for="i in total()" :key="i"><span class="h-1.5 flex-1 rounded-full" :class="i <= filled() ? 'bg-primary' : 'bg-surface-container-high'"></span></template></div>
                    <p class="mt-1 font-body-sm text-body-sm text-outline">Sections filled in as you type.</p>

                    <h2 class="mt-space-lg font-heading text-[15px] font-semibold text-on-surface">Before you submit</h2>
                    <ul class="mt-space-xs space-y-space-xs">
                        <template x-for="c in checks()" :key="c.label">
                            <li class="flex items-start gap-space-sm font-body-sm text-body-sm"><span class="material-symbols-outlined mt-px text-[18px]" :class="c.ok ? 'text-primary' : 'text-outline'" x-text="c.ok ? 'check_circle' : 'radio_button_unchecked'"></span><span :class="c.ok ? 'text-on-surface' : 'text-secondary'" x-text="c.label"></span></li>
                        </template>
                    </ul>
                    <p class="mt-space-xs font-body-sm text-body-sm text-outline">Save your draft first: the checks read what is saved.</p>

                    <div x-show="editable" class="mt-space-md hidden lg:block"><button type="button" @click="save()" :disabled="busy" class="w-full rounded-lg bg-surface-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high disabled:opacity-60">Save draft</button></div>
                    <div x-show="project?.canSubmit" class="mt-space-xs"><button type="button" @click="submit()" :disabled="busy || ! checks().every(c => c.ok)" class="w-full rounded-lg bg-on-surface px-space-md py-space-sm font-label-md text-label-md font-medium text-surface transition-opacity hover:opacity-90 disabled:opacity-50" x-text="project?.status === 'revision_requested' ? 'Submit again' : 'Submit proposal'"></button></div>
                    <p x-show="editable && ! project?.canSubmit" class="mt-space-xs font-body-sm text-body-sm text-on-surface-variant">Only your team's Project Manager can submit.</p>

                    <h2 class="mt-space-lg font-heading text-[15px] font-semibold text-on-surface">Team</h2>
                    <ul class="mt-space-xs space-y-1.5">
                        <template x-for="m in team?.members ?? []" :key="m.id"><li class="flex items-center justify-between gap-space-sm font-body-sm text-body-sm"><span class="truncate text-on-surface" x-text="m.user.name"></span><span class="shrink-0 text-secondary" x-text="m.roleLabel"></span></li></template>
                    </ul>

                    <h2 class="mt-space-lg font-heading text-[15px] font-semibold text-on-surface">Adviser</h2>
                    <p x-show="project?.adviser" class="mt-space-xs flex items-center gap-space-xs font-body-sm text-body-sm text-on-surface"><span class="material-symbols-outlined text-[18px] text-primary">person</span><span x-text="project?.adviser?.name"></span></p>
                    <p x-show="! project?.adviser" class="mt-space-xs font-body-sm text-body-sm text-secondary">Not assigned yet. Your coordinator will assign one.</p>
                </div>
            </aside>
        </div>
    </div>

    <script>
        const PROJECT_FIELDS = 'id code title client framework database controllers sensors scope limitations reviewNote revisionSections status statusLabel isComplete canEdit canSubmit submittedAt adviser { id name }';

        function proposalApp(options = {}) {
            return {
                system: !! options.system,
                project: null, team: null, usesIot: false, categories: [], busy: false, status: '', error: '', editors: {},
                form: { title: '', client: '', framework: '', database: '', controllers: '', sensors: '', scope: '', limitations: '' },
                stage() { return { draft: 0, proposed: 1, revision_requested: 1, approved_by_adviser: 2 }[this.project?.status] ?? 0; },
                total() { return this.system ? 6 : 4; },
                filled() { const f = this.form; return [f.title, f.client, ...(this.system ? [f.framework, f.database] : []), f.scope, f.limitations].filter((v) => String(v ?? '').trim() !== '').length; },
                get editable() { return !! this.project?.canEdit; },
                async load() {
                    try {
                        const d = await gql('{ project { ' + PROJECT_FIELDS + ' } team { memberCount minToPropose members { id roleLabel user { name } } } projectCategories { value label } }');
                        this.team = d.team; this.categories = d.projectCategories; this.setProject(d.project);
                    } catch (e) { this.error = e.message; }
                },
                setProject(p) {
                    this.project = p;
                    this.form = { title: p.title ?? '', client: p.client ?? '', framework: p.framework ?? '', database: p.database ?? '', controllers: p.controllers ?? '', sensors: p.sensors ?? '', scope: p.scope ?? '', limitations: p.limitations ?? '' };
                    this.usesIot = !! (p.controllers || p.sensors);
                    this.syncEditors();
                },
                // The rich editor (BlockNote) keeps its text as Markdown in this.form.
                async rich(el, field, placeholder) {
                    const editor = await academyEditor(el, { value: this.form[field], editable: this.editable, placeholder, onChange: (v) => this.form[field] = v });
                    this.editors[field] = editor;
                    // The saved text may have arrived while the editor was still loading: give it the current value now.
                    editor.update({ value: this.form[field], editable: this.editable });
                },
                syncEditors() {
                    for (const [field, editor] of Object.entries(this.editors)) editor.update({ value: this.form[field], editable: this.editable });
                },
                checks() {
                    return [
                        { label: 'At least ' + (this.team?.minToPropose ?? 3) + ' team members', ok: (this.team?.memberCount ?? 0) >= (this.team?.minToPropose ?? 3) },
                        { label: 'Title, scope and limitations filled in', ok: !! this.project?.isComplete },
                    ];
                },
                flagged(label) { return this.project?.status === 'revision_requested' && (this.project?.revisionSections ?? []).includes(label); },
                submittedOn() { return this.project?.submittedAt ? new Date(this.project.submittedAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : ''; },
                async act(run, ok) {
                    this.busy = true; this.error = ''; this.status = '';
                    try { await run(); this.status = ok; window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (e) { this.error = e.message; }
                    this.busy = false;
                },
                save() {
                    const f = this.form, input = { title: f.title || null, client: f.client || null, framework: f.framework || null, database: f.database || null, controllers: this.usesIot ? (f.controllers || null) : null, sensors: this.usesIot ? (f.sensors || null) : null, scope: f.scope || null, limitations: f.limitations || null };
                    return this.act(async () => this.setProject((await gql('mutation($i: ProposalInput!) { saveProposal(input: $i) { ' + PROJECT_FIELDS + ' } }', { i: input })).saveProposal), 'Draft saved.');
                },
                submit() { return this.act(async () => this.setProject((await gql('mutation { submitProposal { ' + PROJECT_FIELDS + ' } }')).submitProposal), 'Proposal submitted. Your adviser can now review it.'); },
            };
        }
    </script>
</x-app-layout>
