<x-app-layout>
    <x-slot name="title">Submissions</x-slot>

    <div class="mx-auto w-full max-w-5xl space-y-space-lg p-space-lg" x-data="submissionsApp(@js($maxMb))" x-init="load()">
        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                    <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="font-semibold text-on-surface">Submissions</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Submissions</h1>
                <p class="mt-0.5 font-body-md text-body-md text-secondary">Team <strong class="text-on-surface">{{ $team->alias }}</strong>@if ($project->code) · <span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $project->code }}</span>@endif. Each upload becomes a new version; older versions stay available.</p>
            </div>
            <span x-show="loaded" x-cloak class="self-start rounded-full bg-primary-fixed px-3 py-1 font-label-md text-label-md font-semibold text-on-primary-fixed" x-text="started() + ' of ' + uploadable() + ' file deliverables started'"></span>
        </div>

        <div x-show="status" x-cloak class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <template x-for="stage in stages()" :key="stage.name">
            <section class="space-y-space-sm">
                <h2 class="font-headline-sm text-headline-sm text-on-surface" x-text="stage.name"></h2>

                <template x-for="d in stage.items" :key="d.code">
                    <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm" :id="d.code">
                        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-center">
                            <div class="flex items-start gap-space-sm">
                                <span class="rounded-lg bg-primary-fixed px-2 py-1 font-data-tabular text-data-tabular font-bold text-on-primary-fixed" x-text="d.code"></span>
                                <div>
                                    <div class="font-label-md text-label-md font-semibold text-on-surface" x-text="d.title"></div>
                                    <div class="font-body-sm text-body-sm text-secondary" x-text="d.format"></div>
                                </div>
                            </div>

                            <template x-if="d.isUpload">
                                <div class="flex items-center gap-space-sm">
                                    <span class="rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold" :class="d.versions.length ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-container text-secondary'" x-text="d.versions.length ? 'Version ' + d.versions[0].number + ' · ' + day(d.versions[0].createdAt) : 'Not submitted'"></span>
                                    <button type="button" @click="open = open === d.code ? null : d.code" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary" x-text="d.versions.length ? 'Upload new version' : 'Upload'"></button>
                                </div>
                            </template>
                            <template x-if="d.kind === 'journal'"><a href="{{ route('student.journal.index') }}" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary transition-colors hover:bg-primary">Open journal</a></template>
                            <template x-if="! d.isUpload && d.kind !== 'journal'"><span class="rounded-full bg-surface-container px-2.5 py-1 font-label-sm text-label-sm font-semibold text-outline">Not available yet</span></template>
                        </div>

                        <template x-if="d.isUpload">
                            <div>
                                <form x-show="open === d.code" x-cloak @submit.prevent="upload(d)" class="mt-space-md space-y-space-sm rounded-lg bg-surface-container-low p-space-md">
                                    <div>
                                        <label :for="'file-' + d.code" class="font-label-md text-[13px] font-medium text-on-surface" x-text="'File (' + d.extensions.map(e => e.toUpperCase()).join(' or ') + ', up to ' + maxMb + ' MB)'"></label>
                                        <input :id="'file-' + d.code" type="file" required :accept="d.extensions.map(e => '.' + e).join(',')" @change="files[d.code] = $event.target.files[0]" class="mt-1 block w-full font-body-sm text-body-sm text-on-surface file:mr-space-sm file:rounded-lg file:border-0 file:bg-surface-container file:px-space-sm file:py-space-xs file:font-label-md file:text-on-surface">
                                    </div>
                                    <div>
                                        <label :for="'note-' + d.code" class="font-label-md text-[13px] font-medium text-on-surface">What changed (optional)</label>
                                        <input :id="'note-' + d.code" x-model="notes[d.code]" maxlength="500" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <button :disabled="busy" class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary shadow-sm transition-colors hover:bg-primary disabled:opacity-60" x-text="busy === d.code ? 'Uploading…' : 'Upload ' + d.code"></button>
                                </form>

                                <ul x-show="d.versions.length" class="mt-space-md divide-y divide-outline-variant/40">
                                    <template x-for="v in d.versions" :key="v.id">
                                        <li class="flex flex-col justify-between gap-space-xs py-space-xs md:flex-row md:items-center">
                                            <div class="font-body-sm text-body-sm text-on-surface"><span class="font-semibold" x-text="'v' + v.number"></span> · <span x-text="v.originalName"></span> · <span x-text="v.humanSize"></span><span class="text-secondary" x-text="' · ' + v.uploadedBy + ', ' + stamp(v.createdAt)"></span><span x-show="v.note" class="block text-secondary" x-text="'“' + v.note + '”'"></span></div>
                                            <a :href="v.downloadUrl" class="flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">download</span>Download</a>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </template>
            </section>
        </template>
    </div>

    <script>
        const UPLOAD_FIELDS = 'id number originalName humanSize note uploadedBy createdAt downloadUrl';

        function submissionsApp(maxMb) {
            return {
                maxMb, deliverables: [], files: {}, notes: {}, open: null, busy: null, loaded: false, status: '', error: '',
                async load() {
                    try {
                        this.deliverables = (await gql('{ deliverables { code title stage kind format extensions isUpload versions { ' + UPLOAD_FIELDS + ' } } }')).deliverables;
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
