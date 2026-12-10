<x-app-layout>
    <x-slot name="title">Diagrams</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="diagramsApp()" x-init="load()" @click.window.capture="guardLink($event)" @beforeunload.window="if (dirty() && ! leaving) $event.preventDefault()">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Diagrams</span></div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Diagrams</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Draw your workflow with boxes and arrows, or write it as text. Your adviser, panel and coordinator read your diagrams on your project page, and everyone on your team can edit them.</p>
            </div>
            <dl x-show="loaded" x-cloak class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Saved</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface" x-text="items.length"></dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">Room for</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface" x-text="Math.max(0, 10 - items.length)"></dd></div>
            </dl>
        </div>

        <div x-show="status" x-cloak class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <div class="mt-space-xl grid grid-cols-1 items-start gap-x-space-xl gap-y-space-lg border-t border-outline-variant/40 pt-space-lg lg:grid-cols-12">
            <aside class="lg:col-span-3 lg:order-first">
                <h2 class="font-heading text-[15px] font-semibold text-on-surface">Your diagrams</h2>
                <div class="mt-space-sm flex gap-space-xs">
                    <button type="button" @click="start('visual')" class="flex flex-1 items-center justify-center gap-1 rounded-lg bg-on-surface px-space-sm py-space-xs font-label-md text-label-md font-medium text-surface transition-opacity hover:opacity-90"><span class="material-symbols-outlined text-[16px]">add</span>Drawing</button>
                    <button type="button" @click="start('text')" class="flex flex-1 items-center justify-center gap-1 rounded-lg bg-surface-container px-space-sm py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[16px]">add</span>Text</button>
                </div>
                <ul class="mt-space-sm space-y-1">
                    <template x-for="d in items" :key="d.id">
                        <li><button type="button" @click="open(d)" class="flex w-full items-start gap-space-sm rounded-lg px-space-sm py-space-sm text-left transition-colors hover:bg-surface-container-low" :class="current && current.id === d.id ? 'bg-surface-container-low' : ''" :aria-current="current && current.id === d.id ? 'true' : null">
                            <span class="material-symbols-outlined mt-0.5 text-[18px]" :class="current && current.id === d.id ? 'text-primary' : 'text-outline'" x-text="d.graph ? 'account_tree' : 'code'"></span>
                            <span class="min-w-0"><span class="block truncate font-label-md text-label-md font-semibold" :class="current && current.id === d.id ? 'text-primary' : 'text-on-surface'" x-text="d.title"></span>
                            <span class="block truncate font-body-sm text-[12px] text-outline" x-text="(d.graph ? 'Drawing' : 'Text') + ' · ' + d.updatedBy + ' · ' + ago(d.updatedAt)"></span></span>
                        </button></li>
                    </template>
                </ul>
                <p x-show="loaded && items.length === 0" x-cloak class="mt-space-sm font-body-sm text-body-sm text-secondary">No diagrams yet. Start a drawing.</p>
            </aside>

            <div class="space-y-space-md lg:col-span-9">
                <div class="grid grid-cols-1 items-end gap-space-sm md:grid-cols-12">
                    <div class="md:col-span-8">
                        <div class="flex items-center justify-between"><label for="d-title" class="font-label-md text-[13px] font-medium text-on-surface">Title</label><span x-show="dirty()" x-cloak class="flex items-center gap-1 font-label-sm text-label-sm text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Unsaved changes</span></div>
                        <input id="d-title" x-model="title" maxlength="80" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div class="flex flex-wrap items-center gap-space-sm md:col-span-4 md:justify-end">
                        <button type="button" @click="save()" :disabled="saving || ! title.trim() || ! canSave()" class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary disabled:opacity-60" x-text="current ? 'Save changes' : 'Save diagram'"></button>
                        <button type="button" x-show="current" x-cloak @click="remove()" class="rounded-lg px-space-md py-space-sm font-label-md text-label-md text-rose-700 hover:bg-rose-50" x-text="sure ? 'Click again to delete for the whole team' : 'Delete'"></button>
                    </div>
                </div>

                {{-- Drawing: boxes and arrows --}}
                <div x-show="kind === 'visual'" x-cloak>
                    <div x-ref="canvas" wire:ignore></div>
                    <div class="mt-space-xs flex items-center justify-between gap-space-sm">
                        <span class="font-body-sm text-body-sm text-outline">Saving also writes the Mermaid text version, which your adviser sees as a picture.</span>
                        <button type="button" x-show="current && current.graph" x-cloak @click="exportSaved()" class="font-label-md text-label-md font-semibold text-primary hover:underline">Download SVG</button>
                    </div>
                </div>

                {{-- Text: Mermaid code with a live picture --}}
                <div x-show="kind === 'text'" x-cloak class="grid grid-cols-1 gap-space-lg lg:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between"><label for="d-src" class="font-label-md text-[13px] font-medium text-on-surface">Diagram (Mermaid text)</label>
                            <select @change="template($event.target.value); $event.target.value = ''" class="rounded-lg border-0 bg-surface-container-low px-2 py-1 font-label-md text-label-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" aria-label="Start from a template">
                                <option value="">Template…</option><template x-for="(t, k) in templates" :key="k"><option :value="k" x-text="t.name"></option></template>
                            </select></div>
                        <textarea id="d-src" x-model="source" rows="16" spellcheck="false" maxlength="20000" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-mono text-[13px] leading-5 text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                    </div>
                    <section aria-label="Preview">
                        <div class="flex items-center justify-between"><h2 class="font-heading text-[15px] font-semibold text-on-surface">Preview</h2><button type="button" x-show="svg" x-cloak @click="exportSvg()" class="font-label-md text-label-md font-semibold text-primary hover:underline">Download SVG</button></div>
                        <div class="mt-space-sm min-h-[16rem] overflow-auto rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                            <div x-show="svg" x-cloak x-html="svg" class="[&_svg]:mx-auto [&_svg]:h-auto [&_svg]:max-w-full"></div>
                            <p x-show="! svg && ! problem" class="font-body-sm text-body-sm text-outline">The picture appears here as you type.</p>
                            <p x-show="problem" x-cloak x-text="problem" class="font-body-sm text-body-sm text-rose-600" role="alert"></p>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- Asks before throwing away unsaved changes. Esc, Keep editing or a click outside closes it. --}}
        <div x-show="confirming" x-cloak @keydown.escape.window="stay()" class="fixed inset-0 z-[90] flex items-center justify-center px-space-md" role="dialog" aria-modal="true" aria-labelledby="leave-title" aria-describedby="leave-text">
            <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-[2px]" @click="stay()"
                 x-show="confirming" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

            <div class="relative w-full max-w-sm rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl ring-1 ring-outline-variant/40"
                 x-show="confirming" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-3 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-100 text-amber-800"><span class="material-symbols-outlined text-[24px]">edit_off</span></span>
                <h2 id="leave-title" class="mt-space-md font-heading text-[20px] font-semibold text-on-surface">Leave without saving?</h2>
                <p id="leave-text" class="mt-1 font-body-md text-body-md text-secondary">Your changes to this diagram have not been saved. If you leave now, they will be lost.</p>
                <div class="mt-space-lg flex flex-col-reverse gap-space-sm sm:flex-row sm:justify-end">
                    <button type="button" @click="proceed()" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-rose-700 ring-1 ring-rose-300 hover:bg-rose-50">Leave without saving</button>
                    <button type="button" x-ref="stay" @click="stay()" class="rounded-full bg-primary px-space-md py-2 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">Keep editing</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function diagramsApp() {
            const Q = 'id title source graph updatedBy updatedAt';
            const node = (id, shape, label, x, y) => ({ id, shape, label, x, y });
            const edge = (id, source, target, label = '', sh = 'bottom', th = 'top') => ({ id, source, target, label, sh, th });
            return {
                baseline: '', items: [], current: null, kind: 'visual', title: '', source: '', graph: null, flow: null, svg: '', problem: '', loaded: false, saving: false, sure: false, status: '', error: '', timer: null, confirming: false, pending: null, leaving: false,
                templates: {
                    flow: { name: 'Workflow (flowchart)', title: 'System workflow', source: 'flowchart TD\n    A([Student logs in]) --> B{Has a team?}\n    B -- No --> C[Create or join a team]\n    B -- Yes --> D[Submit proposal]\n    C --> D\n    D --> E{Adviser decision}\n    E -- Approved --> F[Upload deliverables]\n    E -- Revisions --> D\n    F --> G([Defense])' },
                    lanes: { name: 'Roles and lanes', title: 'Who does what', source: 'flowchart LR\n    subgraph Student\n        S1[Write proposal] --> S2[Upload manuscript]\n    end\n    subgraph Adviser\n        A1[Review proposal] --> A2[Comment on manuscript]\n    end\n    subgraph Coordinator\n        C1[Schedule defense]\n    end\n    S1 --> A1\n    S2 --> A2\n    A2 --> C1' },
                    seq: { name: 'Sequence of a request', title: 'Upload sequence', source: 'sequenceDiagram\n    actor Student\n    participant App\n    participant Storage\n    Student->>App: Upload manuscript (PDF)\n    App->>App: Check type and size\n    App->>Storage: Save file privately\n    App-->>Student: Version 1 saved' },
                },
                starter() {
                    return { direction: 'TD', nodes: [
                        node('n1', 'terminator', 'Student logs in', 190, 0), node('n2', 'decision', 'Has a team?', 222, 100), node('n3', 'process', 'Create or join a team', 0, 260),
                        node('n4', 'process', 'Submit proposal', 380, 260), node('n5', 'decision', 'Adviser approves?', 222, 390), node('n6', 'terminator', 'Defense', 380, 540),
                    ], edges: [
                        edge('e1', 'n1', 'n2'), edge('e2', 'n2', 'n3', 'No', 'left', 'top'), edge('e3', 'n2', 'n4', 'Yes', 'right', 'top'), edge('e4', 'n3', 'n4', '', 'right', 'left'),
                        edge('e5', 'n4', 'n5', '', 'bottom', 'right'), edge('e6', 'n5', 'n6', 'Yes', 'bottom', 'left'),
                    ] };
                },
                async load() {
                    try { this.items = (await gql('{ diagrams { ' + Q + ' } }')).diagrams; this.loaded = true; }
                    catch (e) { this.error = e.message; return; }
                    this.$watch('source', () => this.queue());
                    if (this.items.length) this.open(this.items[0]); else this.fresh('visual');
                },
                async showCanvas(graph) {
                    this.graph = graph;
                    if (! this.flow) this.flow = await academyFlow(this.$refs.canvas, { graph, onChange: (g) => this.graph = g });
                    else this.flow.update(graph);
                },
                // Asks in a card instead of the browser's own box when there are unsaved changes, then runs what the person wanted.
                ask(action) { if (! this.dirty()) return action(); this.pending = action; this.confirming = true; this.$nextTick(() => this.$refs.stay?.focus()); },
                proceed() { const action = this.pending; this.pending = null; this.confirming = false; action?.(); },
                stay() { this.pending = null; this.confirming = false; },
                // Clicking a link elsewhere in the app (the sidebar, say) with unsaved changes asks in the same card.
                guardLink(e) {
                    const a = e.target.closest?.('a[href]');
                    if (! a || ! this.dirty() || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || (a.target && a.target !== '_self')) return;
                    const url = new URL(a.href, location.href);
                    if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
                    e.preventDefault(); e.stopPropagation();
                    this.ask(() => { this.leaving = true; location.href = a.href; });
                },
                start(kind) { this.ask(() => this.fresh(kind)); },
                fresh(kind) {
                    this.current = null; this.kind = kind; this.title = ''; this.status = ''; this.error = ''; this.problem = ''; this.svg = '';
                    if (kind === 'visual') { this.title = 'System workflow'; this.source = ''; this.showCanvas(this.starter()); } else { this.source = ''; this.template('flow'); }
                    this.baseline = this.snap();
                },
                open(d) { this.ask(() => this.openNow(d)); },
                openNow(d) {
                    this.current = d; this.title = d.title; this.status = ''; this.error = '';
                    if (d.graph) { this.kind = 'visual'; this.source = d.source; this.showCanvas(JSON.parse(d.graph)); }
                    else { this.kind = 'text'; this.source = d.source; this.draw(); }
                    this.baseline = this.snap();
                },
                snap() { return JSON.stringify([this.kind, this.title, this.kind === 'visual' ? this.graph : this.source]); },
                dirty() { return this.loaded && this.baseline !== '' && this.snap() !== this.baseline; },
                canSave() { return this.kind === 'visual' ? !! this.graph?.nodes?.length : !! this.source.trim(); },
                template(k) { const t = this.templates[k]; if (! t) return; if (! this.title.trim()) this.title = t.title; this.source = t.source; },
                queue() { clearTimeout(this.timer); this.timer = setTimeout(() => this.draw(), 350); },
                async draw() {
                    if (this.kind !== 'text') return;
                    if (! this.source.trim()) { this.svg = ''; this.problem = ''; return; }
                    try { this.svg = await academyDiagram(this.source); this.problem = ''; } catch (e) { this.svg = ''; this.problem = e.message; }
                },
                async save() {
                    this.saving = true; this.error = ''; this.status = '';
                    try {
                        const vars = { id: this.current?.id ?? null, t: this.title, s: this.kind === 'text' ? this.source : null, g: this.kind === 'visual' ? JSON.stringify(this.graph) : null };
                        const d = (await gql('mutation($id: ID, $t: String!, $s: String, $g: String) { saveDiagram(id: $id, title: $t, source: $s, graph: $g) { ' + Q + ' } }', vars)).saveDiagram;
                        this.items = (await gql('{ diagrams { ' + Q + ' } }')).diagrams; this.current = this.items.find(i => i.id === d.id); this.status = '“' + d.title + '” saved.'; this.baseline = this.snap();
                    } catch (e) { this.error = e.message; }
                    this.saving = false;
                },
                async remove() {
                    if (! this.current) return;
                    if (! this.sure) { this.sure = true; setTimeout(() => this.sure = false, 4000); return; }
                    this.sure = false;
                    try { await gql('mutation($id: ID!) { deleteDiagram(id: $id) }', { id: this.current.id }); this.items = this.items.filter(i => i.id !== this.current.id); this.status = 'Deleted.'; this.fresh('visual'); }
                    catch (e) { this.error = e.message; }
                },
                download(svg) {
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' }));
                    a.download = (this.title || 'diagram').replace(/[^\w-]+/g, '-').toLowerCase() + '.svg';
                    a.click(); URL.revokeObjectURL(a.href);
                },
                exportSvg() { this.download(this.svg); },
                async exportSaved() { try { this.download(await academyDiagram(this.current.source)); } catch (e) { this.error = e.message; } },
                ago(t) { const m = Math.round((Date.now() - new Date(t)) / 60000); return m < 1 ? 'just now' : m < 60 ? m + ' min ago' : m < 1440 ? Math.round(m / 60) + ' h ago' : new Date(t).toLocaleDateString(); },
            };
        }
    </script>
</x-app-layout>
