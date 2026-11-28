<x-app-layout>
    <x-slot name="title">Submissions</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="submissionsApp(@js($maxMb))" x-init="load()">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>Team {{ $team->alias }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Submissions</span>@if ($project->code)<span class="font-data-tabular normal-case tracking-normal text-primary">{{ $project->code }}</span>@endif</div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Submissions</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Every file the guidelines ask for, in the order you will need it. Upload as often as you like, or write a document right here: each upload or save becomes a new version, and your adviser always sees the latest.</p>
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
                                    <div x-show="open === d.code && d.canWrite" x-cloak class="mt-space-md inline-flex rounded-lg bg-surface-container-low p-0.5" role="tablist" aria-label="How to add this deliverable">
                                        <button type="button" role="tab" :aria-selected="modeOf(d) === 'upload'" @click="modes[d.code] = 'upload'" class="rounded-md px-space-md py-space-xs font-label-md text-label-md transition-colors" :class="modeOf(d) === 'upload' ? 'bg-surface-container-lowest font-semibold text-on-surface shadow-sm' : 'text-secondary hover:text-on-surface'">Upload a file</button>
                                        <button type="button" role="tab" :aria-selected="modeOf(d) === 'write'" @click="modes[d.code] = 'write'" class="rounded-md px-space-md py-space-xs font-label-md text-label-md transition-colors" :class="modeOf(d) === 'write' ? 'bg-surface-container-lowest font-semibold text-on-surface shadow-sm' : 'text-secondary hover:text-on-surface'">Write it here</button>
                                    </div>

                                    <template x-if="open === d.code && d.canWrite && modeOf(d) === 'write'">
                                        <form @submit.prevent="write(d)" class="mt-space-md space-y-space-sm">
                                            <p class="font-body-sm text-body-sm text-secondary">Write the document below. Saving makes a new version and turns it into a PDF your adviser can read and comment on. Text, headings, lists and tables work; pictures do not, so upload a PDF for anything with figures.</p>
                                            <div class="rich-field" x-init="mountEditor(d, $el)" wire:ignore></div>
                                            <div>
                                                <label :for="'wnote-' + d.code" class="font-label-md text-[13px] font-medium text-on-surface">What changed <span class="font-normal text-outline">(optional)</span></label>
                                                <input :id="'wnote-' + d.code" x-model="notes[d.code]" maxlength="500" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                            </div>
                                            <button :disabled="busy" class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary disabled:opacity-60" x-text="busy === d.code ? 'Saving…' : 'Save as new version'"></button>
                                        </form>
                                    </template>

                                    <form x-show="open === d.code && modeOf(d) === 'upload'" x-cloak @submit.prevent="upload(d)" class="mt-space-md space-y-space-sm">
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
                                            <li class="flex flex-col justify-between gap-space-xs md:flex-row md:items-center">
                                                <div class="min-w-0 font-body-sm text-body-sm" :class="i === 0 ? 'text-on-surface' : 'text-secondary'"><span class="font-semibold" x-text="'v' + v.number"></span> · <span x-text="v.originalName"></span><span x-show="v.isWritten" class="ml-1 rounded-full bg-surface-container px-1.5 py-0.5 font-label-sm text-label-sm text-secondary">written here</span> · <span x-text="v.humanSize"></span> · <span x-text="stamp(v.createdAt) + ' by ' + v.uploadedBy"></span><span x-show="v.note" class="italic" x-text="' · “' + v.note + '”'"></span></div>
                                                <a :href="v.downloadUrl" class="flex shrink-0 items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">download</span>Download</a>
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
        const UPLOAD_FIELDS = 'id number originalName humanSize note isWritten uploadedBy createdAt downloadUrl';

        function submissionsApp(maxMb) {
            return {
                maxMb, deliverables: [], files: {}, notes: {}, modes: {}, drafts: {}, open: null, busy: null, loaded: false, status: '', error: '',
                async load() {
                    try {
                        this.deliverables = (await gql('{ deliverables { code title stage kind format extensions isUpload canWrite writtenSource versions { ' + UPLOAD_FIELDS + ' } } }')).deliverables;
                        this.loaded = true;
                    } catch (e) { this.error = e.message; }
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
                // A deliverable that can be written opens on the writing tab once the team has started writing it.
                modeOf(d) { return this.modes[d.code] || (d.writtenSource ? 'write' : 'upload'); },
                async mountEditor(d, el) {
                    if (this.drafts[d.code] === undefined) this.drafts[d.code] = d.writtenSource || '';
                    const editor = await academyEditor(el, { value: this.drafts[d.code], placeholder: 'Write the document here', onChange: (v) => this.drafts[d.code] = v });
                    editor.update({ value: this.drafts[d.code] });
                },
                async write(d) {
                    const content = (this.drafts[d.code] || '').trim();
                    if (! content) { this.error = 'Write something first: the document is empty.'; return; }
                    this.busy = d.code; this.error = ''; this.status = '';
                    try {
                        const v = (await gql('mutation($c: String!, $n: String) { writeDeliverable(code: "' + d.code + '", content: $c, note: $n) { ' + UPLOAD_FIELDS + ' } }', { c: content, n: this.notes[d.code] || null })).writeDeliverable;
                        d.versions.unshift(v);
                        d.writtenSource = content;
                        this.status = d.code + ' saved as version ' + v.number + '.';
                        this.open = null; this.notes[d.code] = '';
                    } catch (e) { this.error = e.message; window.scrollTo({ top: 0, behavior: 'smooth' }); }
                    this.busy = null;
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
