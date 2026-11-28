<x-app-layout>
    <x-slot name="title">{{ $document->title }}</x-slot>

    <div class="doc-desk min-h-screen" x-data="documentApp(@js($document->id), @js($hasTeam), @js($writable), @js(route('student.submissions.index')), @js($document->isLocked() ? $document->submitted_code.' version '.$document->submitted_version : null), @js(url('/student/documents')))" x-init="init()">
        {{-- Toolbar --}}
        <div class="sticky z-30 flex flex-wrap items-center gap-x-space-md gap-y-space-xs border-b border-outline-variant/40 bg-surface-container-lowest px-space-md py-space-sm" :class="fullscreen ? 'top-0' : 'top-16'">
            <a href="{{ route('student.documents.index') }}" class="flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">arrow_back</span><span class="hidden sm:inline">My Documents</span></a>
            <input x-model="title" @input="dirty()" :readonly="lockedAs" maxlength="200" aria-label="Document title" placeholder="Untitled document" class="min-w-0 flex-1 rounded-lg border-0 bg-transparent px-space-sm py-space-xs font-title-md text-title-md font-semibold text-on-surface hover:bg-surface-container-low focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary">
            <button type="button" @click="collapsed = ! collapsed" class="hidden items-center gap-1 rounded-lg px-space-sm py-space-xs font-label-md text-label-md text-secondary hover:bg-surface-container hover:text-on-surface lg:flex" :title="collapsed ? 'Show the menu' : 'Hide the menu'"><span class="material-symbols-outlined text-[18px]" x-text="collapsed ? 'left_panel_open' : 'left_panel_close'">left_panel_close</span><span x-text="collapsed ? 'Show menu' : 'Hide menu'"></span></button>
            <button type="button" @click="toggleFullscreen()" class="hidden items-center gap-1 rounded-lg px-space-sm py-space-xs font-label-md text-label-md text-secondary hover:bg-surface-container hover:text-on-surface sm:flex" :title="fullscreen ? 'Exit full screen' : 'Full screen'"><span class="material-symbols-outlined text-[18px]" x-text="fullscreen ? 'fullscreen_exit' : 'fullscreen'">fullscreen</span><span x-text="fullscreen ? 'Exit full screen' : 'Full screen'"></span></button>
            <span class="font-body-sm text-body-sm text-secondary" x-text="state"></span>

            <div class="flex items-center gap-space-xs" x-data="{ menu: false }" @click.outside="menu = false">
                <div class="relative">
                    <button type="button" @click="menu = ! menu" class="flex items-center gap-1 rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">download</span>Download<span class="material-symbols-outlined text-[18px]">expand_more</span></button>
                    <div x-show="menu" x-cloak x-transition class="absolute right-0 z-40 mt-1 w-44 overflow-hidden rounded-lg bg-surface-container-lowest py-1 shadow-lg ring-1 ring-outline-variant/40">
                        <a href="{{ route('student.documents.download', [$document, 'pdf']) }}" @click="await_save($event)" class="block px-space-md py-space-sm font-label-md text-label-md text-on-surface hover:bg-surface-container-low">PDF document</a>
                        <a href="{{ route('student.documents.download', [$document, 'docx']) }}" @click="await_save($event)" class="block px-space-md py-space-sm font-label-md text-label-md text-on-surface hover:bg-surface-container-low">Word document (.docx)</a>
                    </div>
                </div>
                <button type="button" x-show="lockedAs" x-cloak @click="revise()" class="flex items-center gap-1 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary hover:bg-primary"><span class="material-symbols-outlined text-[18px]">edit_note</span>Make a copy to revise</button>
                <button type="button" x-show="! lockedAs" @click="panel = ! panel" class="flex items-center gap-1 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary hover:bg-primary"><span class="material-symbols-outlined text-[18px]">send</span>Send in</button>
            </div>
        </div>

        @if ($document->returned_note && ! $document->isLocked())
            <div class="flex items-start gap-space-sm border-b border-outline-variant/40 bg-amber-100 px-space-md py-space-sm font-body-md text-body-md text-amber-900"><span class="material-symbols-outlined text-[20px]">edit_note</span><span><strong>Your adviser asked for changes:</strong> {{ $document->returned_note }}</span></div>
        @endif

        <div x-show="lockedAs" x-cloak class="flex items-center gap-space-sm border-b border-outline-variant/40 bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container"><span class="material-symbols-outlined text-[20px]">lock</span><span>Sent in as <strong x-text="lockedAs"></strong> and locked, so your adviser reviews exactly what you sent. To change it, make a copy to revise and send that in as the next version.</span></div>

        {{-- Send in as a deliverable --}}
        <div x-show="panel && ! lockedAs" x-cloak class="border-b border-outline-variant/40 bg-surface-container-low px-space-md py-space-md">
            <div class="mx-auto max-w-3xl">
                @if (! $hasTeam)
                    <p class="font-body-md text-body-md text-secondary">Create or join a team first: deliverables belong to a team. <a href="{{ route('student.team.show') }}" class="font-semibold text-primary hover:underline">Open My Team</a></p>
                @else
                    <p class="font-body-sm text-body-sm text-secondary">This saves the text as the next version of a deliverable, as a PDF your adviser can read and comment on. Pictures are not included.</p>
                    <form @submit.prevent="submit()" class="mt-space-sm grid gap-space-sm md:grid-cols-12">
                        <div class="md:col-span-5">
                            <label for="deliverable" class="font-label-md text-[13px] font-medium text-on-surface">Deliverable</label>
                            <select id="deliverable" x-model="code" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="">Choose…</option>
                                <template x-for="w in writable" :key="w.code"><option :value="w.code" x-text="w.code + ' · ' + w.title"></option></template>
                            </select>
                        </div>
                        <div class="md:col-span-5">
                            <label for="dnote" class="font-label-md text-[13px] font-medium text-on-surface">What changed <span class="font-normal text-outline">(optional)</span></label>
                            <input id="dnote" x-model="note" maxlength="500" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <div class="flex items-end md:col-span-2">
                            <button :disabled="sending || ! code" class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary disabled:opacity-60" x-text="sending ? 'Sending…' : 'Send in'"></button>
                        </div>
                    </form>
                @endif
                <div x-show="sentMessage" x-cloak class="mt-space-sm rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container"><span x-text="sentMessage"></span> <a :href="submissionsUrl" class="font-semibold underline">Open Submissions</a></div>
            </div>
        </div>

        <div x-show="error" x-cloak role="alert" class="mx-auto mt-space-md max-w-3xl rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <div class="flex">
            {{-- Navigation: the headings of the document --}}
            <aside class="sticky hidden w-64 shrink-0 overflow-y-auto border-r border-outline-variant/40 bg-surface-container-lowest p-space-md xl:block" :class="fullscreen ? 'top-[3.5rem] h-[calc(100vh-3.5rem)]' : 'top-[7.5rem] h-[calc(100vh-7.5rem)]'" aria-label="Navigation">
                <h2 class="font-title-md text-title-md font-semibold text-on-surface">Navigation</h2>
                <p x-show="! headings().length" x-cloak class="mt-space-sm font-body-sm text-body-sm text-secondary">Headings you add show up here. Type <span class="font-data-tabular">/</span> and choose Heading.</p>
                <ul class="mt-space-sm space-y-0.5">
                    <template x-for="(h, i) in headings()" :key="i">
                        <li><button type="button" @click="jump(i)" class="block w-full truncate rounded-md py-1 text-left font-body-sm text-body-sm text-on-surface hover:bg-surface-container-low" :class="h.level === 1 ? 'font-semibold' : ''" :style="'padding-left:' + (0.5 + (h.level - 1) * 0.9) + 'rem'" x-text="h.text"></button></li>
                    </template>
                </ul>
            </aside>

            {{-- The page --}}
            <div class="min-w-0 flex-1 px-space-sm py-space-lg md:px-space-lg">
                <div class="doc-sheet mx-auto w-full max-w-[816px] px-space-lg py-space-lg md:px-[4.5rem] md:py-[4.5rem]">
                    <div x-ref="editor" wire:ignore></div>
                </div>
                <p class="mx-auto mt-space-md max-w-[816px] text-center font-body-sm text-body-sm text-secondary" x-text="words() + ' words'"></p>
            </div>
        </div>
    </div>

    <script>
        function documentApp(id, hasTeam, writable, submissionsUrl, lockedAs, listUrl) {
            return {
                id, hasTeam, writable, submissionsUrl, lockedAs, listUrl,
                title: '', content: '', loaded: false, state: 'Loading…', error: '', panel: false,
                code: '', note: '', sending: false, sentMessage: '', timer: null, saving: null, editor: null,
                async init() {
                    try {
                        const d = (await gql('query($id: ID!) { myDocument(id: $id) { title content } }', { id })).myDocument;
                        this.title = d.title; this.content = d.content; this.loaded = true; this.state = 'All changes saved';
                        this.editor = await academyEditor(this.$refs.editor, {
                            value: this.content, editable: ! this.lockedAs, forceTheme: 'light', placeholder: 'Start writing…',
                            onChange: (v) => { this.content = v; this.dirty(); },
                        });
                        this.editor.update({ value: this.content, editable: ! this.lockedAs });
                    } catch (e) { this.error = e.message; this.state = ''; }
                    window.addEventListener('beforeunload', (ev) => { if (this.timer) { ev.preventDefault(); } });
                },
                dirty() { if (! this.loaded || this.lockedAs) return; this.state = 'Unsaved changes…'; clearTimeout(this.timer); this.timer = setTimeout(() => this.save(), 1200); },
                async save() {
                    clearTimeout(this.timer); this.timer = null;
                    if (this.saving) { await this.saving; }
                    this.state = 'Saving…';
                    this.saving = gql('mutation($id: ID!, $t: String, $c: String) { saveMyDocument(id: $id, title: $t, content: $c) { id } }', { id: this.id, t: this.title, c: this.content })
                        .then(() => { if (! this.timer) this.state = 'All changes saved'; })
                        .catch((e) => { this.error = e.message; this.state = 'Not saved'; });
                    await this.saving; this.saving = null;
                },
                // A download is made from what is saved, so save first.
                async await_save(ev) {
                    if (! this.timer && ! this.saving) return;
                    ev.preventDefault(); const href = ev.currentTarget.href;
                    await this.save(); window.location = href;
                },
                async submit() {
                    this.sending = true; this.error = ''; this.sentMessage = '';
                    try {
                        await this.save();
                        const v = (await gql('mutation($id: ID!, $c: String!, $n: String) { submitMyDocument(id: $id, code: $c, note: $n) { number } }', { id: this.id, c: this.code, n: this.note || null })).submitMyDocument;
                        this.sentMessage = 'Sent in as ' + this.code + ' version ' + v.number + '. This document is now locked.'; this.note = '';
                        this.lockedAs = this.code + ' version ' + v.number; this.panel = false;
                        this.editor?.update({ value: this.content, editable: false });
                    } catch (e) { this.error = e.message; }
                    this.sending = false;
                },
                async revise() {
                    this.error = '';
                    try { const d = (await gql('mutation($id: ID!) { reviseMyDocument(id: $id) { id } }', { id: this.id })).reviseMyDocument; window.location = this.listUrl + '/' + d.id; }
                    catch (e) { this.error = e.message; }
                },
                headings() {
                    const out = []; let fence = false;
                    for (const line of this.content.split('\n')) {
                        if (/^\s*(```|~~~)/.test(line)) { fence = ! fence; continue; }
                        const m = ! fence && line.match(/^(#{1,3})\s+(.+?)\s*#*\s*$/);
                        if (m) out.push({ level: m[1].length, text: m[2] });
                    }
                    return out;
                },
                jump(i) {
                    const nodes = this.$refs.editor.querySelectorAll('[data-content-type="heading"]');
                    if (nodes[i]) nodes[i].scrollIntoView({ behavior: 'smooth', block: 'center' });
                },
                words() { return (this.content.replace(/[#*_>`|\-]+/g, ' ').match(/\S+/g) || []).length; },
            };
        }
    </script>
</x-app-layout>
