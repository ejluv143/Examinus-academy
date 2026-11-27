<x-app-layout>
    <x-slot name="title">Proposal</x-slot>

    <div class="mx-auto w-full max-w-6xl space-y-space-lg p-space-lg" x-data="proposalApp()" x-init="load()">
        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                    <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="font-semibold text-on-surface">Proposal</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Project Proposal</h1>
                <p class="mt-0.5 font-body-md text-body-md text-secondary">Team <strong class="text-on-surface">{{ $team->alias }}</strong><template x-if="project?.code"><span> · <span class="font-data-tabular text-data-tabular font-bold text-primary" x-text="project.code"></span></span></template></p>
            </div>
            <span x-show="project" x-cloak class="self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold" :class="project?.status === 'draft' ? 'bg-secondary-container text-on-secondary-container' : 'bg-primary-fixed text-on-primary-fixed'" x-text="project?.statusLabel"></span>
        </div>

        <div x-show="status" x-cloak class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
        @if ($errors->any())<div role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div x-show="project?.status === 'revision_requested' && project?.reviewNote" x-cloak class="rounded-xl bg-rose-50 p-space-md ring-1 ring-rose-200">
            <h2 class="font-label-md text-label-md font-semibold text-rose-900">Your adviser asked for revisions</h2>
            <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-rose-900" x-text="project.reviewNote"></p>
            <p class="mt-1 font-body-sm text-body-sm text-rose-800">Edit the proposal, save it and submit it again.</p>
        </div>
        <div x-show="project?.status === 'approved_by_adviser'" x-cloak class="flex items-start gap-space-sm rounded-lg bg-emerald-50 px-space-md py-space-sm font-body-md text-body-md text-emerald-900 ring-1 ring-emerald-200"><span class="material-symbols-outlined text-[20px]">check_circle</span><span>Your adviser approved this proposal.</span></div>

        <div x-show="project && ! editable && project?.status === 'proposed'" x-cloak class="flex items-start gap-space-sm rounded-lg bg-surface-container px-space-md py-space-sm font-body-md text-body-md text-on-surface-variant"><span class="material-symbols-outlined text-[20px] text-primary">lock</span><span x-text="'This proposal was submitted on ' + submittedOn() + ' and is read-only while your adviser reviews it.'"></span></div>

        <div x-show="project" x-cloak class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
            <form @submit.prevent="save()" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-8">
                <fieldset :disabled="! editable" class="space-y-space-md">
                    <div>
                        <label for="title" class="font-label-md text-[13px] font-medium text-on-surface">Project title</label>
                        <input id="title" x-model="form.title" maxlength="255" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                    </div>
                    <div>
                        <label for="category" class="font-label-md text-[13px] font-medium text-on-surface">Category</label>
                        <select id="category" x-model="form.category" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                            <option value="">Choose a category</option>
                            <template x-for="c in categories" :key="c.value"><option :value="c.value" :selected="c.value === form.category" x-text="c.label"></option></template>
                        </select>
                    </div>
                    <template x-for="f in [['scope', 'Scope of the study', 4, 'What the project covers.'], ['limitations', 'Limitations of the study', 4, 'What it does not cover.'], ['plan', 'Design and development plan', 6, 'Program, software and hardware specifications, and how you will build it.']]" :key="f[0]">
                        <div>
                            <label :for="f[0]" class="font-label-md text-[13px] font-medium text-on-surface" x-text="f[1]"></label>
                            <div class="rich-field mt-1" :id="f[0]" x-init="rich($el, f[0], f[3])" wire:ignore></div>
                            <p class="mt-1 font-body-sm text-body-sm text-outline" x-text="f[3]"></p>
                        </div>
                    </template>
                    <div>
                        <label for="adviser_id" class="font-label-md text-[13px] font-medium text-on-surface">Adviser</label>
                        <select id="adviser_id" x-model="form.adviserId" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-70">
                            <option value="">Choose an adviser</option>
                            <template x-for="f in faculty" :key="f.id"><option :value="f.id" :selected="f.id === form.adviserId" x-text="f.name"></option></template>
                        </select>
                        <p x-show="faculty.length === 0" class="mt-1 font-body-sm text-body-sm text-amber-700">No faculty accounts exist yet. Ask your coordinator.</p>
                    </div>
                </fieldset>
                <div x-show="editable" class="flex justify-end"><button :disabled="busy" class="rounded-lg bg-surface-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high disabled:opacity-60">Save draft</button></div>
            </form>

            <div class="space-y-space-lg lg:col-span-4">
                <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-title-md text-title-md text-on-surface">Before you submit</h2>
                    <ul class="space-y-space-xs">
                        <template x-for="c in checks()" :key="c.label">
                            <li class="flex items-center gap-space-sm font-body-md text-body-md"><span class="material-symbols-outlined text-[20px]" :class="c.ok ? 'text-primary' : 'text-outline'" x-text="c.ok ? 'check_circle' : 'radio_button_unchecked'"></span><span :class="c.ok ? 'text-on-surface' : 'text-secondary'" x-text="c.label"></span></li>
                        </template>
                    </ul>
                    <p class="font-body-sm text-body-sm text-outline">Save your draft first: the checks read what is saved.</p>
                    <div x-show="project?.canSubmit" class="pt-space-xs"><button type="button" @click="submit()" :disabled="busy || ! checks().every(c => c.ok)" class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary disabled:cursor-not-allowed disabled:opacity-50">Submit proposal</button></div>
                    <p x-show="editable && ! project?.canSubmit" class="rounded-lg bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface-variant">Only your team's Project Manager can submit.</p>
                </div>

                <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <h2 class="font-title-md text-title-md text-on-surface">Team</h2>
                    <ul class="space-y-1.5">
                        <template x-for="m in team?.members ?? []" :key="m.id"><li class="flex items-center justify-between font-body-sm text-body-sm"><span class="text-on-surface" x-text="m.user.name"></span><span class="text-secondary" x-text="m.roleLabel"></span></li></template>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        const PROJECT_FIELDS = 'id code title category scope limitations plan reviewNote status statusLabel isComplete canEdit canSubmit submittedAt adviser { id name }';

        function proposalApp() {
            return {
                project: null, team: null, faculty: [], categories: [], busy: false, status: '', error: '', editors: {},
                form: { title: '', category: '', scope: '', limitations: '', plan: '', adviserId: '' },
                get editable() { return !! this.project?.canEdit; },
                async load() {
                    try {
                        const d = await gql('{ project { ' + PROJECT_FIELDS + ' } team { memberCount minToPropose members { id roleLabel user { name } } } faculty { id name } projectCategories { value label } }');
                        this.team = d.team; this.faculty = d.faculty; this.categories = d.projectCategories; this.setProject(d.project);
                    } catch (e) { this.error = e.message; }
                },
                setProject(p) {
                    this.project = p;
                    this.form = { title: p.title ?? '', category: p.category ?? '', scope: p.scope ?? '', limitations: p.limitations ?? '', plan: p.plan ?? '', adviserId: p.adviser?.id ?? '' };
                    this.syncEditors();
                },
                // The rich editor (BlockNote) keeps its text as Markdown in this.form.
                async rich(el, field, placeholder) {
                    this.editors[field] = await academyEditor(el, { value: this.form[field], editable: this.editable, placeholder, onChange: (v) => this.form[field] = v });
                },
                syncEditors() {
                    for (const [field, editor] of Object.entries(this.editors)) editor.update({ value: this.form[field], editable: this.editable });
                },
                checks() {
                    return [
                        { label: 'At least ' + (this.team?.minToPropose ?? 3) + ' team members', ok: (this.team?.memberCount ?? 0) >= (this.team?.minToPropose ?? 3) },
                        { label: 'Title, category, scope, limitations and plan filled in', ok: !! this.project?.isComplete },
                        { label: 'Adviser chosen', ok: !! this.project?.adviser },
                    ];
                },
                submittedOn() { return this.project?.submittedAt ? new Date(this.project.submittedAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : ''; },
                async act(run, ok) {
                    this.busy = true; this.error = ''; this.status = '';
                    try { await run(); this.status = ok; window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (e) { this.error = e.message; }
                    this.busy = false;
                },
                save() {
                    const f = this.form, input = { title: f.title || null, category: f.category || null, scope: f.scope || null, limitations: f.limitations || null, plan: f.plan || null, adviserId: f.adviserId || null };
                    return this.act(async () => this.setProject((await gql('mutation($i: ProposalInput!) { saveProposal(input: $i) { ' + PROJECT_FIELDS + ' } }', { i: input })).saveProposal), 'Draft saved.');
                },
                submit() { return this.act(async () => this.setProject((await gql('mutation { submitProposal { ' + PROJECT_FIELDS + ' } }')).submitProposal), 'Proposal submitted. Your adviser can now review it.'); },
            };
        }
    </script>
</x-app-layout>
