<x-app-layout>
    <x-slot name="title">Submissions</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl" x-data="submissionsApp(@js($maxMb))" x-init="load()">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Team {{ $team->alias }}@if ($project->code) · <span class="font-data-tabular normal-case tracking-normal text-primary">{{ $project->code }}</span>@endif</div>
        <h1 class="mt-space-xs font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Submissions</h1>
        <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Upload your files here. Uploading again replaces what your adviser sees with the new file.</p>
        <a x-show="loaded && hasComments()" x-cloak href="{{ route('student.submissions.comments.all') }}" class="mt-space-sm inline-flex items-center gap-2 rounded-full bg-primary px-4 py-2 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition hover:opacity-90"><span class="material-symbols-outlined text-[18px]">download</span>Download all comments (PDF)</a>

        <div x-show="status" x-cloak class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <p x-show="! loaded && ! error" class="mt-space-lg font-body-md text-body-md text-secondary">Loading…</p>

        <template x-for="stage in stages()" :key="stage.name">
        <section x-show="loaded" x-cloak class="mt-space-xl">
            <div class="flex flex-wrap items-baseline justify-between gap-x-space-md">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface"><span x-text="stage.name"></span> <span class="font-body-md text-body-md font-normal text-secondary" x-text="chapters(stage.name) ? '· ' + chapters(stage.name) : ''"></span></h2>
                <span class="font-body-sm text-body-sm text-secondary" x-text="stage.items.filter(d => d.versions.length).length + ' of ' + stage.items.length + ' uploaded'"></span>
            </div>
        <p x-show="stage.name === 'Capstone 2'" x-cloak class="mt-space-sm flex items-start gap-2 rounded-lg bg-amber-50 px-space-md py-space-sm font-body-sm text-body-sm text-amber-900 ring-1 ring-amber-200"><span class="material-symbols-outlined text-[18px]">event</span><span>Note: the complete document (Chapters 1–5) must be uploaded for your adviser and the panel at least 5 days before the defense.</span></p>
        <ul class="mt-space-sm divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
            <template x-for="d in stage.items" :key="d.code">
                <li class="p-space-md" :id="d.code">
                    <div class="flex flex-col justify-between gap-space-sm sm:flex-row sm:items-center">
                        <div class="min-w-0">
                            <div class="font-label-md text-label-md font-semibold text-on-surface"><span x-text="d.title"></span></div>
                            <div class="font-body-sm text-body-sm text-secondary" x-text="d.extensions.map(e => e.toUpperCase()).join(' or ') + ', up to ' + maxMb + ' MB'"></div>
                        </div>
                        <div class="flex shrink-0 items-center gap-space-sm">
                            <span x-show="d.status && d.versions.length" x-cloak class="rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold" :class="{ 'bg-emerald-100 text-emerald-800': d.status === 'approved', 'bg-amber-100 text-amber-800': d.status === 'revision_requested', 'bg-surface-container-high text-on-surface': d.status === 'submitted' }" x-text="d.status === 'submitted' ? 'With your adviser' : d.statusLabel"></span>
                            <span x-show="d.locked" x-cloak class="inline-flex items-center gap-1 rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-semibold text-secondary"><span class="material-symbols-outlined text-[18px]">lock</span>Locked</span>
                            <label x-show="d.status !== 'approved' && ! d.locked" class="inline-flex cursor-pointer items-center gap-1 rounded-lg px-space-md py-space-xs font-label-md text-label-md font-semibold transition-colors" :class="d.versions.length ? 'bg-surface-container text-on-surface hover:bg-surface-container-high' : 'bg-primary text-on-primary hover:opacity-90'">
                                <span class="material-symbols-outlined text-[18px]">upload_file</span>
                                <span x-text="busy === d.code ? 'Uploading…' : (d.versions.length ? 'Replace' : 'Upload')"></span>
                                <input type="file" class="sr-only" :disabled="busy === d.code" :accept="d.extensions.map(e => '.' + e).join(',')" @change="choose(d, $event.target)">
                            </label>
                        </div>
                    </div>

                    <p x-show="d.locked" x-cloak class="mt-space-sm rounded-lg bg-surface-container px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface-variant" x-text="d.lockedReason"></p>

                    <p x-show="d.status === 'revision_requested' && d.reviewNote" x-cloak class="mt-space-sm rounded-lg bg-amber-50 px-space-sm py-space-xs font-body-sm text-body-sm text-amber-900"><strong>Your adviser asks:</strong> <span class="whitespace-pre-line" x-text="d.reviewNote"></span></p>

                    {{-- The file your adviser sees --}}
                    <template x-if="d.versions.length">
                        <div class="mt-space-sm flex flex-col justify-between gap-space-xs rounded-lg bg-surface-container-low px-space-sm py-space-xs sm:flex-row sm:items-center">
                            <div class="min-w-0 truncate font-body-sm text-body-sm text-on-surface"><span x-text="d.versions[0].originalName"></span> <span class="text-secondary" x-text="'· ' + d.versions[0].humanSize + ' · ' + stamp(d.versions[0].createdAt)"></span></div>
                            <div class="flex shrink-0 items-center gap-space-md">
                                <a :href="d.versions[0].downloadUrl" class="font-label-md text-label-md font-semibold text-primary hover:underline">Download</a>
                                <button type="button" x-show="d.versions[0].canDelete && d.status !== 'approved'" @click="removeVersion(d, d.versions[0])" :disabled="busy === 'del' + d.versions[0].id" class="font-label-md text-label-md font-semibold text-error hover:underline disabled:opacity-60">Delete</button>
                            </div>
                        </div>
                    </template>

                    {{-- Reviewer comments on the current file --}}
                    <template x-if="d.versions.length && d.versions[0].comments.length">
                        <details class="mt-space-sm">
                            <summary class="cursor-pointer font-label-md text-label-md font-semibold text-primary" x-text="d.versions[0].comments.length + (d.versions[0].comments.length === 1 ? ' comment from your reviewer' : ' comments from your reviewers')"></summary>
                            <a :href="'/student/submissions/files/' + d.versions[0].id + '/comments'" target="_blank" rel="noopener" class="mt-space-xs inline-block font-label-md text-label-md font-semibold text-primary hover:underline">Print comments</a>
                            <a :href="'/student/submissions/files/' + d.versions[0].id + '/comments?download=1'" class="mt-space-xs ml-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">download</span>Download comments</a>
                            <ul class="mt-space-xs space-y-space-sm">
                                <template x-for="c in d.versions[0].comments" :key="c.id">
                                    <li class="rounded-lg bg-surface-container-low p-space-sm">
                                        <div class="font-label-sm text-label-sm text-secondary"><span class="font-semibold text-on-surface" x-text="c.author"></span> <span x-show="c.page" x-text="'· page ' + c.page"></span> <span x-show="c.resolved" class="rounded-full bg-emerald-100 px-1.5 text-emerald-800">Resolved</span></div>
                                        <p x-show="c.quote" class="mt-1 rounded border-l-4 border-yellow-400 bg-yellow-50 px-space-sm py-1 font-body-sm text-body-sm italic text-on-surface" x-text="'“' + c.quote + '”'"></p>
                                        <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface" x-text="c.body"></p>
                                        <ul x-show="c.replies.length" class="mt-space-xs space-y-space-xs border-l-2 border-outline-variant/60 pl-space-sm">
                                            <template x-for="r in c.replies" :key="r.id"><li><div class="font-label-sm text-label-sm text-secondary"><span class="font-semibold text-on-surface" x-text="r.mine ? 'You' : r.author"></span></div><p class="whitespace-pre-line font-body-md text-body-md text-on-surface" x-text="r.body"></p></li></template>
                                        </ul>
                                        <form @submit.prevent="reply(c)" class="mt-space-xs flex items-end gap-space-xs">
                                            <label class="sr-only" :for="'reply-' + c.id">Reply to this comment</label>
                                            <textarea :id="'reply-' + c.id" x-model="replies[c.id]" rows="1" maxlength="3000" placeholder="Reply" class="min-h-9 flex-1 resize-y rounded-lg border-0 bg-surface px-space-sm py-1.5 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                                            <button :disabled="! (replies[c.id] || '').trim() || replying === c.id" class="rounded-lg bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary disabled:opacity-50" x-text="replying === c.id ? 'Sending…' : 'Reply'"></button>
                                        </form>
                                    </li>
                                </template>
                            </ul>
                        </details>
                    </template>
                </li>
            </template>
        </ul>
        </section>
        </template>
    </div>

    <script>
        const UPLOAD_FIELDS = 'id number originalName humanSize note isWritten uploadedBy canDelete createdAt downloadUrl comments { id author role mine page quote body resolved createdAt replies { id author role mine body createdAt } }';

        function submissionsApp(maxMb) {
            return {
                maxMb, deliverables: [], files: {}, notes: {}, open: null, busy: null, loaded: false, status: '', error: '', openComments: {}, replies: {}, replying: null,
                hasComments() { return this.deliverables.some(d => d.versions.length && d.versions[0].comments.length); },
                async load() {
                    try {
                        this.deliverables = (await gql('{ deliverables { code title stage kind format extensions isUpload locked lockedReason status statusLabel reviewNote versions { ' + UPLOAD_FIELDS + ' } } }')).deliverables;
                        this.loaded = true;
                    } catch (e) { this.error = e.message; }
                },
                // The team answers a reviewer's comment; the adviser is told.
                async reply(c) {
                    const body = (this.replies[c.id] || '').trim();
                    if (! body || this.replying) return;
                    this.replying = c.id; this.error = '';
                    try {
                        await gql('mutation($c: ID!, $b: String!) { replyToComment(commentId: $c, body: $b) { id } }', { c: c.id, b: body });
                        this.replies[c.id] = '';
                        await this.load();
                    } catch (e) { this.error = e.message; }
                    this.replying = null;
                },
                chapters(stage) { return { 'Research Subject': 'Chapters 1–3 (proposal)', 'Capstone 1': 'Chapter 4', 'Capstone 2': 'Chapters 1–5 (final)' }[stage] || ''; },
                files_() { return this.deliverables.filter(d => d.isUpload); },
                // Choosing a file uploads it straight away.
                choose(d, input) {
                    const file = input.files[0]; input.value = '';
                    if (! file) return;
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (! d.extensions.includes(ext)) { this.error = d.title + ' takes ' + d.extensions.map(e => e.toUpperCase()).join(' or ') + ' files only.'; return; }
                    this.files[d.code] = file; this.upload(d);
                },
                stages() {
                    const groups = [];
                    for (const d of this.deliverables.filter(x => x.isUpload)) {
                        let g = groups.find(x => x.name === d.stage);
                        if (! g) groups.push(g = { name: d.stage, items: [] });
                        g.items.push(d);
                    }
                    return groups;
                },
                // Choosing or dropping a file: the file input's own list is not used, so a drop works too.
                pick(d, file) {
                    if (! file) return;
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (! d.extensions.includes(ext)) { this.error = d.title + ' takes ' + d.extensions.map(e => e.toUpperCase()).join(' or ') + ' files only.'; return; }
                    this.error = ''; this.files[d.code] = file;
                },
                uploadable() { return this.deliverables.filter(d => d.isUpload).length; },
                started() { return this.deliverables.filter(d => d.isUpload && d.versions.length).length; },
                async upload(d) {
                    const file = this.files[d.code];
                    if (! file) return;
                    this.busy = d.code; this.error = ''; this.status = '';
                    try {
                        const v = (await gqlUpload('mutation($f: Upload!, $n: String) { uploadDeliverable(code: "' + d.code + '", file: $f, note: $n) { ' + UPLOAD_FIELDS + ' } }', file, { n: this.notes[d.code] || null })).uploadDeliverable;
                        d.versions.unshift(v);
                        this.status = d.title + ' uploaded as version ' + v.number + '.';
                        this.open = null; this.files[d.code] = null; this.notes[d.code] = '';
                    } catch (e) { this.error = e.message; window.scrollTo({ top: 0, behavior: 'smooth' }); }
                    this.busy = null;
                },
                removeVersion(d, v) {
                    this.$dispatch('confirm-action', {
                        title: 'Delete v' + v.number + ' of ' + d.title + '?',
                        text: 'Its file and comments are removed. The other versions stay.',
                        confirm: 'Delete', icon: 'delete', tone: 'danger',
                        run: () => this.deleteVersion(d, v),
                    });
                },
                async deleteVersion(d, v) {
                    this.busy = 'del' + v.id; this.error = ''; this.status = '';
                    try {
                        const r = await fetch('/student/submissions/files/' + v.id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } });
                        if (! r.ok) throw new Error((await r.json().catch(() => ({}))).message || 'The version could not be deleted.');
                        await this.load();
                        this.status = d.title + ' v' + v.number + ' deleted.';
                    } catch (e) { this.error = e.message; }
                    this.busy = null;
                },
                day(iso) { return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); },
                stamp(iso) { return new Date(iso).toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }); },
            };
        }
    </script>
</x-app-layout>
