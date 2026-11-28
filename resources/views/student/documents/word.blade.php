<x-app-layout>
    <x-slot name="title">{{ $document->title }}</x-slot>

    <div class="min-h-screen bg-surface-container" x-data="wordApp(@js($document->id), @js($document->title), @js($hasTeam), @js($uploads), @js($document->isLocked() ? $document->submitted_code.' version '.$document->submitted_version : null), @js(['file' => route('student.documents.file', $document), 'store' => route('student.documents.store', $document), 'submissions' => route('student.submissions.index'), 'new' => route('student.documents.index')]))" x-init="init()">
        <div class="sticky z-30 flex flex-wrap items-center gap-x-space-md gap-y-space-xs border-b border-outline-variant/40 bg-surface-container-lowest px-space-md py-space-sm" :class="fullscreen ? 'top-0' : 'top-16'">
            <a href="{{ route('student.documents.index') }}" class="flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">arrow_back</span><span class="hidden sm:inline">My Documents</span></a>
            <input x-model="title" @input="titleChanged()" :readonly="lockedAs" maxlength="200" aria-label="Document title" placeholder="Untitled document" class="min-w-0 flex-1 rounded-lg border-0 bg-transparent px-space-sm py-space-xs font-title-md text-title-md font-semibold text-on-surface hover:bg-surface-container-low focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary">
            <button type="button" @click="collapsed = ! collapsed" class="hidden items-center gap-1 rounded-lg px-space-sm py-space-xs font-label-md text-label-md text-secondary hover:bg-surface-container hover:text-on-surface lg:flex" :title="collapsed ? 'Show the menu' : 'Hide the menu'"><span class="material-symbols-outlined text-[18px]" x-text="collapsed ? 'left_panel_open' : 'left_panel_close'">left_panel_close</span><span x-text="collapsed ? 'Show menu' : 'Hide menu'"></span></button>
            <button type="button" @click="toggleFullscreen()" class="hidden items-center gap-1 rounded-lg px-space-sm py-space-xs font-label-md text-label-md text-secondary hover:bg-surface-container hover:text-on-surface sm:flex" :title="fullscreen ? 'Exit full screen' : 'Full screen'"><span class="material-symbols-outlined text-[18px]" x-text="fullscreen ? 'fullscreen_exit' : 'fullscreen'">fullscreen</span><span x-text="fullscreen ? 'Exit full screen' : 'Full screen'"></span></button>
            <span class="font-body-sm text-body-sm" :class="unsaved ? 'text-error' : 'text-secondary'" x-text="state"></span>
            <a href="{{ route('student.documents.download', [$document, 'docx']) }}" class="flex items-center gap-1 rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high" title="The last saved version"><span class="material-symbols-outlined text-[18px]">download</span>Saved .docx</a>
        </div>

        @if ($document->returned_note && ! $document->isLocked())
            <div class="flex items-start gap-space-sm border-b border-outline-variant/40 bg-amber-100 px-space-md py-space-sm font-body-md text-body-md text-amber-900"><span class="material-symbols-outlined text-[20px]">edit_note</span><span><strong>Your adviser asked for changes:</strong> {{ $document->returned_note }}</span></div>
        @endif

        @if ($document->isLocked())
            <div class="mx-auto mt-space-xl max-w-2xl rounded-xl bg-surface-container-lowest p-space-lg text-center ring-1 ring-outline-variant/40">
                <span class="material-symbols-outlined text-[40px] text-primary">lock</span>
                <h2 class="mt-space-xs font-title-md text-title-md font-semibold text-on-surface">Sent in as {{ $document->submitted_code }} version {{ $document->submitted_version }}</h2>
                <p class="mt-space-xs font-body-md text-body-md text-secondary">This document is locked so your adviser reviews exactly what you sent. To change it, make a copy to revise and send that in as the next version.</p>
                <div x-show="error" x-cloak role="alert" class="mt-space-md rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
                <button type="button" @click="revise()" class="mt-space-md inline-flex items-center gap-1.5 rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary"><span class="material-symbols-outlined text-[18px]">edit_note</span>Make a copy to revise</button>
            </div>
        @else
        <div class="border-b border-outline-variant/40 bg-surface-container-low px-space-md py-space-xs font-body-sm text-body-sm text-secondary">
            <strong class="font-semibold text-on-surface">File › Save</strong> (or Ctrl+S) keeps your draft here. <strong class="font-semibold text-on-surface">File › Export as PDF</strong> lets you download the PDF or send it in as a deliverable.
        </div>

        <div x-show="error" x-cloak role="alert" class="mx-auto mt-space-md max-w-3xl rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <div x-show="failed" x-cloak class="mx-auto mt-space-lg max-w-2xl rounded-xl bg-surface-container-lowest p-space-lg ring-1 ring-outline-variant/40">
            <h2 class="font-title-md text-title-md font-semibold text-on-surface">The Word-style editor can't start here</h2>
            <p class="mt-space-xs font-body-md text-body-md text-secondary">It needs a recent browser with WebGL2 or WebGPU (Chrome, Edge or Firefox). <span x-text="failed"></span></p>
            <a href="{{ route('student.documents.index') }}" class="mt-space-md inline-block font-label-md text-label-md font-semibold text-primary hover:underline">Go back and start a simple text document instead</a>
        </div>

        <iframe x-ref="frame" x-show="! failed" title="WordCraft word processor" src="{{ url('/wordcraft/index.html?host=parent') }}" allow="fullscreen; clipboard-read; clipboard-write" allowfullscreen
            class="block w-full border-0 bg-surface-container" :style="'height: calc(100vh - ' + (fullscreen ? '4.75rem' : '8.75rem') + ')'"></iframe>
        @endif

        {{-- A PDF exported from WordCraft --}}
        <div x-show="pdf" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-inverse-surface/50 p-space-md" @keydown.escape.window="pdf = null">
            <div class="w-full max-w-lg rounded-xl bg-surface-container-lowest p-space-lg shadow-xl" role="dialog" aria-modal="true" aria-label="PDF ready">
                <h2 class="font-title-md text-title-md font-semibold text-on-surface">Your PDF is ready</h2>
                <p class="mt-1 font-body-sm text-body-sm text-secondary" x-text="pdfName + ' · ' + pdfSize"></p>
                <button type="button" @click="downloadPdf()" class="mt-space-md flex w-full items-center justify-center gap-1.5 rounded-lg bg-surface-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">download</span>Download the PDF</button>

                @if ($hasTeam)
                    <form @submit.prevent="sendIn()" class="mt-space-lg space-y-space-sm border-t border-outline-variant/40 pt-space-md">
                        <p class="font-label-md text-label-md font-semibold text-on-surface">Or send it in as a deliverable</p>
                        <select x-model="code" required aria-label="Deliverable" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="">Choose…</option>
                            <template x-for="u in uploads" :key="u.code"><option :value="u.code" x-text="u.code + ' · ' + u.title"></option></template>
                        </select>
                        <input x-model="note" maxlength="500" placeholder="What changed (optional)" aria-label="What changed" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                        <button :disabled="sending || ! code" class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary disabled:opacity-60" x-text="sending ? 'Sending…' : 'Send in'"></button>
                    </form>
                @else
                    <p class="mt-space-lg border-t border-outline-variant/40 pt-space-md font-body-sm text-body-sm text-secondary">To send a PDF in as a deliverable, create or join a team first.</p>
                @endif

                <p x-show="sentMessage" x-cloak class="mt-space-sm rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container"><span x-text="sentMessage"></span> <a :href="urls.submissions" class="font-semibold underline">Open Submissions</a></p>
                <button type="button" @click="pdf = null" class="mt-space-md w-full font-label-md text-label-md font-medium text-secondary hover:text-on-surface">Close</button>
            </div>
        </div>
    </div>

    <script>
        function wordApp(id, title, hasTeam, uploads, lockedAs, urls) {
            return {
                id, title, hasTeam, uploads, lockedAs, urls,
                state: 'Starting the editor…', unsaved: false, error: '', failed: '', ready: false, titleTimer: null,
                pdf: null, pdfName: '', pdfSize: '', code: '', note: '', sending: false, sentMessage: '',
                csrf: document.querySelector('meta[name="csrf-token"]').content,
                init() {
                    window.addEventListener('message', (ev) => this.onMessage(ev));
                    // The app can take a while to download the first time.
                    setTimeout(() => { if (! this.ready && ! this.failed) this.state = 'Still loading… the editor is a large download the first time.'; }, 8000);
                },
                slug() { return (this.title || 'document').replace(/[^\w\- ]+/g, '').trim().replace(/\s+/g, '-').toLowerCase() || 'document'; },
                async onMessage(ev) {
                    if (ev.origin !== location.origin || ev.source !== this.$refs.frame.contentWindow) return;
                    const m = ev.data || {};
                    if (m.type === 'wordcraft:ready') {
                        try {
                            const res = await fetch(this.urls.file, { credentials: 'same-origin' });
                            if (! res.ok) throw new Error('The document could not be loaded.');
                            const bytes = await res.arrayBuffer();
                            ev.source.postMessage({ type: 'wordcraft:open', name: this.slug() + '.docx', bytes }, location.origin, [bytes]);
                            this.ready = true; this.state = 'Ready';
                        } catch (e) { this.error = e.message; this.state = ''; }
                    } else if (m.type === 'wordcraft:dirty') {
                        this.unsaved = !! m.dirty; this.state = m.dirty ? 'Unsaved changes — use File › Save' : 'All changes saved';
                    } else if (m.type === 'wordcraft:failed') {
                        this.failed = String(m.error || '');
                    } else if (m.type === 'wordcraft:save') {
                        await this.onFile(m);
                    }
                },
                async onFile(m) {
                    const name = String(m.name || 'file'); const bytes = new Uint8Array(m.bytes);
                    if (/\.docx$/i.test(name)) {
                        this.state = 'Saving…'; this.error = '';
                        try {
                            const res = await fetch(this.urls.store, { method: 'PUT', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'Content-Type': 'application/octet-stream' }, body: bytes });
                            const body = await res.json().catch(() => ({}));
                            if (! res.ok) throw new Error(body.message || 'The document did not save.');
                            this.unsaved = false; this.state = 'Saved ' + new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
                        } catch (e) { this.error = e.message; this.unsaved = true; this.state = 'Not saved'; }
                    } else if (/\.pdf$/i.test(name)) {
                        this.pdf = new Blob([bytes], { type: 'application/pdf' }); this.pdfName = this.slug() + '.pdf';
                        this.pdfSize = bytes.length >= 1048576 ? (bytes.length / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes.length / 1024)) + ' KB';
                        this.sentMessage = '';
                    } else {
                        this.saveBlob(new Blob([bytes]), name);   // a page image or another export: just download it
                    }
                },
                saveBlob(blob, name) {
                    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.appendChild(a); a.click(); a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 10000);
                },
                downloadPdf() { this.saveBlob(this.pdf, this.pdfName); },
                async sendIn() {
                    this.sending = true; this.error = ''; this.sentMessage = '';
                    try {
                        const file = new File([this.pdf], this.pdfName, { type: 'application/pdf' });
                        const v = (await gqlUpload('mutation($f: Upload!, $n: String) { uploadDeliverable(code: "' + this.code + '", file: $f, note: $n) { number } }', file, { n: this.note || null })).uploadDeliverable;
                        this.sentMessage = 'Sent in as ' + this.code + ' version ' + v.number + '.'; this.note = '';
                        // Lock the document to what was just sent; the server finds the version itself.
                        await gql('mutation($id: ID!, $c: String!) { lockMyDocument(id: $id, code: $c) { id } }', { id: this.id, c: this.code });
                        this.sentMessage += ' This document is now locked.';
                        setTimeout(() => window.location.reload(), 2500);
                    } catch (e) { this.error = e.message; }
                    this.sending = false;
                },
                async revise() {
                    this.error = '';
                    try { const d = (await gql('mutation($id: ID!) { reviseMyDocument(id: $id) { id } }', { id: this.id })).reviseMyDocument; window.location = this.urls.new + '/' + d.id; }
                    catch (e) { this.error = e.message; }
                },
                titleChanged() {
                    clearTimeout(this.titleTimer);
                    this.titleTimer = setTimeout(() => gql('mutation($id: ID!, $t: String) { saveMyDocument(id: $id, title: $t) { id } }', { id: this.id, t: this.title }).catch((e) => this.error = e.message), 900);
                },
            };
        }
    </script>
</x-app-layout>
