<x-app-layout>
    <x-slot name="title">My Documents</x-slot>
    <x-project-tabs />

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl" x-data="documentsApp()" x-init="load()">
        <div class="flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">My Documents</h1>
                <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">Write a manuscript or notes right here, keep as many drafts as you like, and download them as PDF or Word. When a draft is ready, send it in as a deliverable from its page. Only you can see your documents.</p>
            </div>
            <div class="flex shrink-0 flex-col items-start gap-space-xs md:items-end">
                <button type="button" @click="create('word')" :disabled="busy" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary disabled:opacity-60">
                    <span class="material-symbols-outlined text-[18px]">add</span>New document
                </button>
                <button type="button" @click="create('text')" :disabled="busy" class="font-label-md text-label-md font-medium text-secondary hover:text-on-surface hover:underline">or a simple text document</button>
            </div>
        </div>

        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>

        <p x-show="loaded && ! documents.length" x-cloak class="mt-space-xl rounded-xl bg-surface-container-low px-space-lg py-space-xl text-center font-body-md text-body-md text-secondary">No documents yet. Start one with “New document”.</p>

        <ul x-show="documents.length" x-cloak class="mt-space-lg divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
            <template x-for="d in documents" :key="d.id">
                <li class="flex flex-col justify-between gap-space-sm p-space-md md:flex-row md:items-center">
                    <a :href="'{{ url('/student/documents') }}/' + d.id" class="flex min-w-0 items-center gap-space-md">
                        <span class="material-symbols-outlined text-[28px] text-primary">article</span>
                        <span class="min-w-0">
                            <span class="block truncate font-label-md text-label-md font-semibold text-on-surface" x-text="d.title"></span>
                            <span class="block font-body-sm text-body-sm text-secondary" x-text="(d.kind === 'word' ? 'Word-style' : d.wordCount + ' words') + ' · edited ' + stamp(d.updatedAt) + (d.locked ? ' · sent in as ' + d.submittedAs + ' (locked)' : '') + (d.returnedNote ? ' · adviser asked for changes' : '')"></span>
                        </span>
                    </a>
                    <div class="flex shrink-0 items-center gap-space-md pl-[2.75rem] md:pl-0">
                        <a x-show="d.pdfUrl" :href="d.pdfUrl" class="font-label-md text-label-md font-semibold text-primary hover:underline">PDF</a>
                        <a :href="d.docxUrl" class="font-label-md text-label-md font-semibold text-primary hover:underline">Word</a>
                        <a :href="'{{ url('/student/documents') }}/' + d.id" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high">Open</a>
                        <button type="button" x-show="! d.locked" @click="confirming === d.id ? remove(d) : (confirming = d.id)" @click.outside="if (confirming === d.id) confirming = null" class="font-label-md text-label-md font-medium text-error hover:underline" x-text="confirming === d.id ? 'Delete for good?' : 'Delete'"></button>
                    </div>
                </li>
            </template>
        </ul>
    </div>

    <script>
        function documentsApp() {
            return {
                documents: [], loaded: false, busy: false, error: '', confirming: null,
                async load() {
                    try { this.documents = (await gql('{ myDocuments { id title kind wordCount updatedAt pdfUrl docxUrl locked submittedAs returnedNote } }')).myDocuments; this.loaded = true; }
                    catch (e) { this.error = e.message; }
                },
                async create(kind) {
                    this.busy = true; this.error = '';
                    try {
                        const d = (await gql('mutation($k: String) { saveMyDocument(title: "Untitled document", content: "", kind: $k) { id } }', { k: kind })).saveMyDocument;
                        window.location = '{{ url('/student/documents') }}/' + d.id;
                    } catch (e) { this.error = e.message; this.busy = false; }
                },
                async remove(d) {
                    try { await gql('mutation($id: ID!) { deleteMyDocument(id: $id) }', { id: d.id }); this.documents = this.documents.filter(x => x.id !== d.id); this.confirming = null; }
                    catch (e) { this.error = e.message; }
                },
                stamp(iso) { return new Date(iso).toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }); },
            };
        }
    </script>
</x-app-layout>
