<x-app-layout>
    <x-slot name="title">Submissions</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="submissionsApp(@js($maxMb))" x-init="load()">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Submissions</span>@if ($project->code)<span class="font-data-tabular normal-case tracking-normal text-primary">{{ $project->code }}</span>@endif</div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Submissions</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Every file the guidelines ask for, in the order you will need it. Upload as often as you like: each upload becomes a new version, and your adviser always sees the latest. To write a document in the app, use My Documents and send it in from there.</p>
            </div>
            <dl x-show="loaded" x-cloak class="flex gap-space-lg">
                <div><dt class="font-label-sm text-label-sm text-outline">Uploaded</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface" x-text="started()"></dd></div>
                <div><dt class="font-label-sm text-label-sm text-outline">To go</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface" x-text="uploadable() - started()"></dd></div>
            </dl>
        </div>

        {{-- One segment per file deliverable, in order --}}
        <div x-show="loaded" x-cloak class="mt-space-lg" aria-hidden="true">
            <div class="flex gap-[3px]"><template x-for="d in deliverables.filter(x => x.isUpload)" :key="'seg' + d.code"><a :href="'#' + d.code" :title="d.code + ' · ' + d.title" class="h-1.5 flex-1 rounded-full transition-opacity hover:opacity-70" :class="d.versions.length ? 'bg-primary' : 'bg-surface-container-high'"></a></template></div>
        </div>

        <div x-show="status" x-cloak class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <template x-for="stage in stages()" :key="stage.name">
            <section class="mt-space-xl grid grid-cols-1 gap-x-space-xl gap-y-space-sm border-t border-outline-variant/40 pt-space-lg lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <h2 class="font-heading text-[18px] font-semibold text-on-surface" x-text="stage.name"></h2>
                    <p class="mt-1 font-body-sm text-body-sm text-secondary" x-text="stage.items.some(d => d.isUpload) ? stage.items.filter(d => d.isUpload && d.versions.length).length + ' of ' + stage.items.filter(d => d.isUpload).length + ' uploaded' : 'Nothing to upload here yet'"></p>
                </div>

                <ul class="divide-y divide-outline-variant/40 lg:col-span-9">
                    <template x-for="d in stage.items" :key="d.code">
                        <li class="py-space-md" :id="d.code" x-data="{ over: false }">
                            <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-center">
                                <div class="flex min-w-0 items-start gap-space-md">
                                    <span class="w-9 shrink-0 pt-0.5 font-data-tabular text-data-tabular font-bold" :class="d.isUpload && d.versions.length ? 'text-primary' : 'text-outline'" x-text="d.code"></span>
                                    <div class="min-w-0">
                                        <div class="font-label-md text-label-md font-semibold" :class="d.isUpload || d.kind === 'journal' ? 'text-on-surface' : 'text-outline'" x-text="d.title"></div>
                                        <div class="font-body-sm text-body-sm text-secondary" x-text="d.format"></div>
                                        <div x-show="d.status" x-cloak class="mt-1"><span class="inline-block rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold" :class="{ 'bg-emerald-100 text-emerald-800': d.status === 'approved', 'bg-amber-100 text-amber-800': d.status === 'revision_requested', 'bg-surface-container-high text-on-surface': d.status === 'submitted' }" x-text="d.status === 'submitted' ? 'Waiting for your adviser' : d.statusLabel"></span></div>
                                        <p x-show="d.status === 'revision_requested' && d.reviewNote" x-cloak class="mt-1 max-w-xl whitespace-pre-line font-body-sm text-body-sm text-on-surface"><strong>Your adviser asks:</strong> <span x-text="d.reviewNote"></span></p>
                                    </div>
                                </div>

                                <template x-if="d.isUpload">
                                    <div class="flex shrink-0 items-center gap-space-md pl-[3.25rem] md:pl-0">
                                        <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full" :class="d.versions.length ? 'bg-emerald-500' : 'bg-outline-variant'"></span><span x-text="d.versions.length ? 'v' + d.versions[0].number + ' · ' + day(d.versions[0].createdAt) : 'Not uploaded'"></span></span>
                                        <button type="button" @click="open = open === d.code ? null : d.code" class="rounded-lg px-space-md py-space-xs font-label-md text-label-md font-medium transition-colors" :class="d.versions.length ? 'bg-surface-container text-on-surface hover:bg-surface-container-high' : 'bg-on-surface text-surface hover:opacity-90'" x-text="open === d.code ? 'Close' : (d.versions.length ? 'New version' : (d.canWrite ? 'Upload or write' : 'Upload'))"></button>
                                    </div>
                                </template>
                                <template x-if="d.kind === 'journal'"><a href="{{ route('student.journal.index') }}" class="inline-flex items-center gap-1 pl-[3.25rem] font-label-md text-label-md font-semibold text-primary hover:underline md:pl-0">Open the journal <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a></template>
                                <template x-if="! d.isUpload && d.kind !== 'journal'"><span class="pl-[3.25rem] font-label-md text-label-md text-outline md:pl-0">Later</span></template>
                            </div>

                            <template x-if="d.isUpload">
                                <div class="pl-[3.25rem]">
                                    <form x-show="open === d.code" x-cloak @submit.prevent="upload(d)" class="mt-space-md space-y-space-sm">
                                        <label :for="'file-' + d.code" @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; pick(d, $event.dataTransfer.files[0])"
                                            class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-space-md py-space-lg text-center transition-colors" :class="over ? 'border-primary bg-primary/5' : 'border-outline-variant hover:border-primary/60'">
                                            <span class="material-symbols-outlined text-[28px] text-outline">upload_file</span>
                                            <span class="mt-1 font-label-md text-label-md font-semibold text-on-surface" x-text="files[d.code] ? files[d.code].name : 'Drop the file here, or click to choose'"></span>
                                            <span class="font-body-sm text-body-sm text-secondary" x-text="files[d.code] ? (files[d.code].size / 1048576).toFixed(1) + ' MB' : d.extensions.map(e => e.toUpperCase()).join(' or ') + ', up to ' + maxMb + ' MB'"></span>
                                            <input :id="'file-' + d.code" type="file" class="sr-only" :accept="d.extensions.map(e => '.' + e).join(',')" @change="pick(d, $event.target.files[0])">
                                        </label>
                                        <div>
                                            <label :for="'note-' + d.code" class="font-label-md text-[13px] font-medium text-on-surface">What changed <span class="font-normal text-outline">(optional)</span></label>
                                            <input :id="'note-' + d.code" x-model="notes[d.code]" maxlength="500" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                        </div>
                                        <button :disabled="busy || ! files[d.code]" class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary disabled:opacity-60" x-text="busy === d.code ? 'Uploading…' : 'Upload ' + (files[d.code] ? files[d.code].name : '')"></button>
                                    </form>

                                    <ul x-show="d.versions.length" x-cloak class="mt-space-sm space-y-1">
                                        <template x-for="(v, i) in d.versions" :key="v.id">
                                            <li class="flex flex-col gap-space-xs">
                                                <div class="flex flex-col justify-between gap-space-xs md:flex-row md:items-center">
                                                <div class="min-w-0 font-body-sm text-body-sm" :class="i === 0 ? 'text-on-surface' : 'text-secondary'"><span class="font-semibold" x-text="'v' + v.number"></span> · <span x-text="v.originalName"></span><span x-show="v.isWritten" class="ml-1 rounded-full bg-surface-container px-1.5 py-0.5 font-label-sm text-label-sm text-secondary">written here</span> · <span x-text="v.humanSize"></span> · <span x-text="stamp(v.createdAt) + ' by ' + v.uploadedBy"></span><span x-show="v.note" class="italic" x-text="' · “' + v.note + '”'"></span></div>
                                                <a :href="v.downloadUrl" class="flex shrink-0 items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">download</span>Download</a>
                                                </div>
                                                <div x-show="v.comments.length" x-cloak>
                                                    <button type="button" @click="openComments[v.id] = ! openComments[v.id]" :aria-expanded="!! openComments[v.id]" class="inline-flex items-center gap-1 rounded-full bg-secondary-container px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-on-secondary-container">
                                                        <span class="material-symbols-outlined text-[14px]">forum</span>
                                                        <span x-text="v.comments.length + (v.comments.length === 1 ? ' reviewer comment' : ' reviewer comments')"></span>
                                                    </button>
                                                    <ul x-show="openComments[v.id]" x-cloak class="mt-space-xs space-y-space-sm">
                                                        <template x-for="c in v.comments" :key="c.id">
                                                            <li class="rounded-lg bg-surface-container-low p-space-sm">
                                                                <div class="flex flex-wrap items-center gap-x-2 font-label-sm text-label-sm text-secondary">
                                                                    <span class="font-semibold text-on-surface" x-text="c.author"></span>
                                                                    <span x-text="c.role"></span>
                                                                    <span x-show="c.page" x-text="'· page ' + c.page"></span>
                                                                    <span x-text="'· ' + new Date(c.createdAt).toLocaleString()"></span>
                                                                    <span x-show="c.resolved" class="rounded-full bg-emerald-100 px-1.5 text-emerald-800">Resolved</span>
                                                                </div>
                                                                <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-on-surface" x-text="c.body"></p>
                                                                <ul x-show="c.replies.length" class="mt-space-xs space-y-space-xs border-l-2 border-outline-variant/60 pl-space-sm">
                                                                    <template x-for="r in c.replies" :key="r.id">
                                                                        <li>
                                                                            <div class="font-label-sm text-label-sm text-secondary"><span class="font-semibold text-on-surface" x-text="r.mine ? 'You' : r.author"></span> <span x-text="'· ' + new Date(r.createdAt).toLocaleString()"></span></div>
                                                                            <p class="whitespace-pre-line font-body-md text-body-md text-on-surface" x-text="r.body"></p>
                                                                        </li>
                                                                    </template>
                                                                </ul>
                                                                <form @submit.prevent="reply(c)" class="mt-space-xs flex items-end gap-space-xs">
                                                                    <label class="sr-only" :for="'reply-' + c.id">Reply to this comment</label>
                                                                    <textarea :id="'reply-' + c.id" x-model="replies[c.id]" rows="1" maxlength="3000" placeholder="Reply to your reviewer" class="min-h-9 flex-1 resize-y rounded-lg border-0 bg-surface px-space-sm py-1.5 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                                                                    <button :disabled="! (replies[c.id] || '').trim() || replying === c.id" class="rounded-lg bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary disabled:opacity-50" x-text="replying === c.id ? 'Sending…' : 'Reply'"></button>
                                                                </form>
                                                            </li>
                                                        </template>
                                                    </ul>
                                                </div>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>
                        </li>
                    </template>
                </ul>
            </section>
        </template>
    </div>

    <script>
        const UPLOAD_FIELDS = 'id number originalName humanSize note isWritten uploadedBy createdAt downloadUrl comments { id author role mine page body resolved createdAt replies { id author role mine body createdAt } }';

        function submissionsApp(maxMb) {
            return {
                maxMb, deliverables: [], files: {}, notes: {}, open: null, busy: null, loaded: false, status: '', error: '', openComments: {}, replies: {}, replying: null,
                async load() {
                    try {
                        this.deliverables = (await gql('{ deliverables { code title stage kind format extensions isUpload status statusLabel reviewNote versions { ' + UPLOAD_FIELDS + ' } } }')).deliverables;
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
                stages() {
                    const groups = [];
                    for (const d of this.deliverables) {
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
                    if (! d.extensions.includes(ext)) { this.error = d.code + ' takes ' + d.extensions.map(e => e.toUpperCase()).join(' or ') + ' files only.'; return; }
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
                        this.status = d.code + ' uploaded as version ' + v.number + '.';
                        this.open = null; this.files[d.code] = null; this.notes[d.code] = '';
                    } catch (e) { this.error = e.message; window.scrollTo({ top: 0, behavior: 'smooth' }); }
                    this.busy = null;
                },
                day(iso) { return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); },
                stamp(iso) { return new Date(iso).toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }); },
            };
        }
    </script>
</x-app-layout>
