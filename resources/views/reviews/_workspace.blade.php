    <div class="mx-auto w-full {{ $embed ? 'px-space-sm py-space-sm' : 'px-space-lg py-space-lg' }}" :class="outer ? 'flex h-screen max-w-none flex-col overflow-hidden' : 'max-w-7xl'"
        @message.window="if ($event.origin === location.origin && $event.data && typeof $event.data.panelFull === 'boolean') outer = $event.data.panelFull"
        @pdf-started.window="started = true"
        @pdf-ready.window="reader = 'ready'; total = $event.detail.pages"
        @pdf-failed.window="reader = 'failed'"
        @pdf-page.window="page = viewPage = $event.detail.page"
        @pdf-zoom.window="zoom = $event.detail.percent"
        @pdf-selection.window="anchor = $event.detail; page = viewPage = anchor.page; cmd('pending', { anchor }); showComments = true; $nextTick(() => document.getElementById('body')?.focus())"
        @pdf-comment-click.window="openThread($event.detail.id)"
        @pdf-find.window="findCount = $event.detail"
        @pdf-open-search.window="openSearch()"
        @pdf-chapters.window="chapters = $event.detail.items; chapterSource = $event.detail.source"
        @pdf-progress.window="loadedPct = $event.detail.total ? Math.round($event.detail.loaded / $event.detail.total * 100) : 0"
        x-init="// The reader module may start before this page listens, so read its state from the element too.
            const t0 = Date.now(), watch = setInterval(() => {
                const h = document.querySelector('[data-pdf-reader]'), st = h?.dataset.state
                if (reader !== 'loading') return clearInterval(watch)
                if (st === 'ready') { reader = 'ready'; total = +h.dataset.pages }
                else if (st === 'failed' || (! st && Date.now() - t0 > 10000)) reader = 'failed'
            }, 400)"
        x-data="{ full: false, outer: false, showComments: true, page: {{ $page }}, viewPage: {{ $page }}, jump: 0, base: @js($version->isPdf() ? route('reviews.file', $version) : null),
            // The reader (PDF.js) shows the file; if it cannot start, the browser's own viewer in a frame takes over.
            reader: 'loading', started: false, total: 0, zoom: 0, loadedPct: 0, chapters: [], chapterSource: '', chaptersOpen: false, anchor: null, searching: false, query: '', lastQuery: '', findCount: { current: 0, total: 0, pending: false },
            // The chapter the reader is in: the last one that starts on or before the current page.
            get chapterNow() { let c = null; for (const i of this.chapters) { if (i.page <= this.page) c = i; } return c },
            // That frame ignores a changed #page on a loaded frame, so every jump also changes the query to reload it.
            get src() { return this.base ? this.base + '?j=' + this.jump + '#page=' + this.viewPage + '&view=FitH&navpanes=0' : null },
            cmd(name, extra = {}) { window.dispatchEvent(new CustomEvent('pdf-cmd', { detail: { cmd: name, ...extra } })) },
            chapterFor(n) { let c = null; for (const i of this.chapters) { if (i.level === 0 && i.page <= n) c = i } return c ? c.title : '' },
            openSearch() { this.searching = true; this.$nextTick(() => { const i = this.$refs.search; i?.focus(); i?.select() }) },
            find(back = false) { const q = this.query.trim(); if (! q) return this.closeSearch(); this.cmd('find', { query: q, back, again: q === this.lastQuery }); this.lastQuery = q },
            closeSearch() { this.searching = false; this.query = ''; this.lastQuery = ''; this.findCount = { current: 0, total: 0, pending: false }; this.cmd('findClear') },
            clearAnchor() { this.anchor = null; this.cmd('pending', { anchor: null }) },
            openThread(id) { this.showComments = true; this.$nextTick(() => { const el = document.getElementById('comment-' + id); el?.scrollIntoView({ block: 'center', behavior: 'smooth' }); el?.animate([{ boxShadow: '0 0 0 4px #2563eb' }, { boxShadow: '0 0 0 4px transparent' }], { duration: 1400 }) }) },
            goTo(n) { n = Math.max(1, parseInt(n, 10) || 1); this.page = n; this.viewPage = n; if (this.reader === 'failed') this.jump++; else this.cmd('page', { page: n }) } }"
        @keydown.escape.window="full = false">

        @unless ($embed)
        <a href="{{ route('reviews.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All documents</a>
        @endunless

        <div class="mt-space-sm flex flex-col justify-between gap-space-sm lg:flex-row lg:items-end">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $document->deliverable->value }} · Team {{ $team->alias }}@if ($document->project->code) · {{ $document->project->code }}@endif</div>
                <h1 class="mt-0.5 font-heading text-[22px] font-semibold leading-tight text-on-surface">{{ $document->deliverable->title() }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-space-xs">
                @if ($embed)
                    {{-- In the team page's panel only the final document is shown, not the earlier versions. --}}
                    <span class="rounded-full bg-primary-container px-3 py-1 font-label-md text-label-md text-on-primary" title="{{ $version->created_at->format('M j, Y g:i A') }}">Final document</span>
                @else
                <div class="flex items-center gap-1 rounded-full bg-surface-container-low p-0.5">
                    @foreach ($document->versions->sortBy('number') as $v)
                        <a href="{{ route('reviews.show', ['version' => $v] + ($embed ? ['embed' => 1] : [])) }}" @class(['rounded-full px-3 py-1 font-label-md text-label-md', 'bg-primary-container text-on-primary' => $v->id === $version->id, 'text-secondary hover:text-on-surface' => $v->id !== $version->id]) title="{{ $v->created_at->format('M j, Y g:i A') }}">v{{ $v->number }}</a>
                    @endforeach
                </div>
                @endif
                @if ($version->isPdf())
                    @unless ($embed)
                    <button type="button" @click="full = true" class="flex items-center gap-1 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary"><span class="material-symbols-outlined text-[18px]">fullscreen</span>Full view</button>
                    @endunless
                    <a href="{{ route('reviews.file', $version) }}" target="_blank" rel="noopener" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">open_in_new</span>New tab</a>
                @endif
                <a href="{{ route('projects.download', $version) }}" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">download</span>Download</a>
                @unless ($embed)
                <a href="{{ route('projects.show', $team) }}" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">folder</span>Project</a>
                @endunless
            </div>
        </div>
        <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $version->original_name }} · {{ $version->humanSize() }} · uploaded by {{ $version->uploader->name }}, {{ $version->created_at->format('M j, Y g:i A') }}@if ($version->note) · “{{ $version->note }}”@endif</p>

        @if (session('status'))<div class="mt-space-md rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-md rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @php($isLatest = $version->number === $document->versions->max('number'))
        <div class="mt-space-md rounded-xl bg-surface-container-low p-space-md" id="decision">
            <div class="flex flex-wrap items-center gap-space-sm">
                <span @class(['rounded-full px-3 py-1 font-label-md text-label-md font-semibold', 'bg-emerald-100 text-emerald-800' => $document->status === 'approved', 'bg-amber-100 text-amber-800' => $document->status === 'revision_requested', 'bg-surface-container-high text-on-surface' => $document->status === 'submitted'])>{{ $document->statusLabel() }}</span>
                @if ($document->reviewed_at)<span class="font-body-sm text-body-sm text-secondary">{{ $document->reviewer?->name }} · {{ $document->reviewed_at->format('M j, Y g:i A') }}</span>@endif
                @unless ($isLatest)<span class="font-body-sm text-body-sm text-secondary">You are viewing an older version. Decisions apply to the latest one.</span>@endunless
            </div>
            @if ($document->review_note)<p class="mt-space-xs whitespace-pre-line font-body-md text-body-md text-on-surface">{{ $document->review_note }}</p>@endif
            @if ($isLatest && auth()->user()->can('review', $document->project))
                <form method="POST" action="{{ route('reviews.return', $version) }}" class="mt-space-sm flex flex-col gap-space-xs md:flex-row md:items-start">
                    @csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif
                    <textarea name="note" rows="2" required minlength="5" maxlength="2000" aria-label="What the team must change" placeholder="What should the team change?" class="min-w-0 flex-1 rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('note') }}</textarea>
                    <button class="rounded-lg bg-error px-space-md py-space-sm font-label-md text-label-md font-medium text-on-error hover:opacity-90">Return for revision</button>
                </form>
                @if ($document->status !== 'approved')
                    <form method="POST" action="{{ route('reviews.approve', $version) }}" class="mt-space-xs">@csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif<button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary">Approve this deliverable</button></form>
                @endif
            @endif
        </div>

        <div :class="full ? 'fixed inset-0 z-[60] flex flex-col bg-surface p-space-sm' : (outer ? 'mt-space-md flex min-h-0 flex-1 flex-col' : 'mt-space-md')" x-effect="document.body.style.overflow = full ? 'hidden' : ''">
            {{-- Full view toolbar --}}
            <div x-show="full" x-cloak class="flex items-center justify-between gap-space-sm pb-space-xs">
                <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $document->deliverable->value }} · {{ $document->deliverable->title() }}</div><div class="truncate font-body-sm text-body-sm text-secondary">Team {{ $team->alias }} · v{{ $version->number }} · {{ $version->original_name }}</div></div>
                <div class="flex shrink-0 items-center gap-space-xs">
                    <button type="button" @click="showComments = ! showComments" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">forum</span><span x-text="showComments ? 'Hide comments' : 'Comments ({{ $threads->count() }})'"></span></button>
                    <button type="button" @click="full = false" class="flex items-center gap-1 rounded-lg bg-inverse-surface px-space-md py-space-xs font-label-md text-label-md font-medium text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">fullscreen_exit</span>Exit<span class="hidden text-outline-variant sm:inline">Esc</span></button>
                </div>
            </div>

          <div :class="full ? 'grid min-h-0 flex-1 gap-space-sm ' + (showComments ? 'grid-cols-[minmax(0,1fr)_22rem]' : 'grid-cols-1') : (outer ? 'grid min-h-0 flex-1 grid-cols-[minmax(0,1fr)_24rem] gap-space-md' : 'grid grid-cols-1 gap-space-lg lg:grid-cols-12')">
            {{-- The file --}}
            <section :class="full || outer ? 'h-full min-h-0' : 'lg:col-span-8'" aria-label="Document">
                @if ($version->isPdf() && ! $version->fileExists())
                    <div class="flex h-[40vh] flex-col items-center justify-center gap-space-xs rounded-xl bg-surface-container-low p-space-lg text-center ring-1 ring-outline-variant/40">
                        <span class="material-symbols-outlined text-[32px] text-error">error</span>
                        <p class="font-label-md text-label-md font-medium text-on-surface">This file is no longer on the server.</p>
                        <p class="font-body-sm text-body-sm text-secondary">Ask the team to upload {{ $version->original_name }} again.</p>
                    </div>
                @elseif ($version->isPdf())
                    @vite('resources/js/pdf-reader.js')
                    <div x-show="reader !== 'failed'" :class="full || outer ? 'h-full' : 'h-[75vh]'" class="flex flex-col overflow-hidden rounded-xl bg-surface-container-low ring-1 ring-outline-variant/40">
                        <div class="flex shrink-0 items-center gap-space-sm bg-inverse-surface px-space-sm py-space-xs text-inverse-on-surface">
                            <label class="flex items-center gap-1.5 font-label-md text-label-md">Page
                                <input type="number" min="1" :max="total || null" :value="page" @change="goTo($event.target.value)" aria-label="Go to page" class="w-16 rounded-md border-0 bg-surface-container-lowest px-2 py-0.5 text-center font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                <span x-show="total" x-text="'of ' + total"></span>
                            </label>
                            <button type="button" x-show="chapters.length" x-cloak @click="chaptersOpen = ! chaptersOpen" :aria-expanded="chaptersOpen" class="flex min-w-0 items-center gap-1 rounded-md px-2 py-1 font-label-md text-label-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">list</span><span class="max-w-[14rem] truncate" x-text="chapterNow ? chapterNow.title : 'Chapters'"></span></button>
                            <span class="flex-1"></span>
                            <button type="button" @click="searching ? closeSearch() : openSearch()" :aria-expanded="searching" aria-label="Search the document" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">search</span></button>
                            <button type="button" @click="cmd('zoomOut')" aria-label="Zoom out" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">remove</span></button>
                            <span class="w-12 text-center font-data-tabular text-data-tabular" x-text="zoom ? zoom + '%' : ''"></span>
                            <button type="button" @click="cmd('zoomIn')" aria-label="Zoom in" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">add</span></button>
                            <button type="button" @click="cmd('fit')" class="rounded-md px-2 py-1 font-label-md text-label-md hover:bg-white/15">Fit width</button>
                        </div>
                        <div x-show="searching" x-cloak class="flex shrink-0 items-center gap-space-xs bg-surface-container-high px-space-sm py-space-xs">
                            <input x-ref="search" type="search" x-model="query" @keydown.enter.prevent="find($event.shiftKey)" @keydown.escape.stop="closeSearch()" placeholder="Search the document" aria-label="Search the document" class="min-w-0 flex-1 rounded-md border-0 bg-surface-container-lowest px-space-sm py-1 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <span class="w-24 shrink-0 text-center font-data-tabular text-data-tabular text-secondary" x-text="findCount.pending ? 'Searching…' : (lastQuery ? (findCount.total ? findCount.current + ' of ' + findCount.total : 'No matches') : '')"></span>
                            <button type="button" @click="find(true)" :disabled="! findCount.total" aria-label="Previous match" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface-container disabled:opacity-40"><span class="material-symbols-outlined text-[18px]">keyboard_arrow_up</span></button>
                            <button type="button" @click="find(false)" aria-label="Next match" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">keyboard_arrow_down</span></button>
                            <button type="button" @click="closeSearch()" aria-label="Close search" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">close</span></button>
                        </div>
                        <div class="relative min-h-0 flex-1">
                            <div data-pdf-reader data-url="{{ route('reviews.file', $version) }}" data-page="{{ $page }}" data-comments="{{ json_encode($threads->filter(fn ($t) => $t->anchor && $t->page)->map(fn ($t) => ['id' => $t->id, 'page' => $t->page, 'resolved' => $t->isResolved(), 'anchor' => $t->anchor])->values()) }}" class="absolute inset-0 overflow-auto bg-surface-container-high" tabindex="0" aria-label="{{ $version->original_name }}"><div class="pdfViewer"></div></div>
                            <div x-show="chaptersOpen" x-cloak @click.outside="chaptersOpen = false" @keydown.escape.stop="chaptersOpen = false" class="absolute left-2 top-2 z-10 max-h-[80%] w-80 max-w-[calc(100%-1rem)] overflow-y-auto rounded-xl bg-surface-container-lowest p-space-xs shadow-lg ring-1 ring-outline-variant/50">
                                <div class="px-space-sm py-space-xs font-label-sm text-label-sm uppercase tracking-[0.12em] text-outline" x-text="chapterSource === 'bookmarks' ? 'Chapters' : 'Chapters (found from the headings)'"></div>
                                <template x-for="c in chapters" :key="c.page + c.title">
                                    <button type="button" @click="goTo(c.page); chaptersOpen = false" :class="[c.level ? 'pl-space-lg font-body-sm text-body-sm' : 'font-label-md text-label-md font-semibold', chapterNow === c ? 'bg-primary-fixed text-on-primary-fixed' : 'text-on-surface hover:bg-surface-container-low']" class="flex w-full items-baseline justify-between gap-space-sm rounded-lg px-space-sm py-space-xs text-left"><span class="truncate" x-text="c.title"></span><span class="shrink-0 font-data-tabular text-data-tabular text-secondary" x-text="'p. ' + c.page"></span></button>
                                </template>
                            </div>
                            <div x-show="reader === 'loading'" class="absolute inset-0 flex flex-col items-center justify-center gap-space-xs bg-surface-container-low font-body-md text-body-md text-secondary">
                                <span class="material-symbols-outlined animate-pulse text-[32px]">description</span>
                                <span>Opening the document<span x-show="loadedPct" x-text="' · ' + loadedPct + '%'"></span></span>
                            </div>
                        </div>
                    </div>
                    <template x-if="reader === 'failed'">
                        <iframe :src="src" title="{{ $version->original_name }}" :class="full || outer ? 'h-full' : 'h-[75vh]'" class="w-full rounded-xl bg-surface-container-low ring-1 ring-outline-variant/40"></iframe>
                    </template>
                @else
                    <div class="flex h-64 flex-col items-center justify-center gap-space-xs rounded-xl bg-surface-container-low text-center">
                        <span class="material-symbols-outlined text-[40px] text-outline">draft</span>
                        <p class="font-body-md text-body-md text-secondary">This file type can't be read in the browser. Download it to review it, then add your comments here.</p>
                    </div>
                @endif
            </section>

            {{-- Comments --}}
            <aside x-show="! full || showComments" :class="full ? 'min-h-0 overflow-y-auto rounded-xl bg-surface-container-lowest p-space-sm' : (outer ? 'min-h-0 overflow-y-auto' : 'lg:col-span-4')" class="space-y-space-md" aria-label="Comments">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Comments</h2><span class="font-data-tabular text-data-tabular text-secondary">{{ $openCount }} open · {{ $threads->count() - $openCount }} resolved</span></div>
                <a href="{{ route('reviews.print', $version) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">print</span>Print comments</a>

                @if ($version->isPdf() && auth()->user()->hasRole(\App\Enums\UserRole::Faculty))
                    <div x-data="{ busy: false, error: null, items: null, info: null, answer: '', prompt: null, chat: false,
                            csrf: @js(csrf_token()),
                            fail(d, fallback) { this.error = (d && d.message) || fallback; },
                            async suggest() { this.busy = true; this.error = null; this.items = null;
                                try {
                                    const r = await fetch(@js(route('reviews.suggest', $version)), { method: 'POST', headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' } });
                                    const d = await r.json();
                                    if (! r.ok) { this.fail(d, 'The assistant could not answer.'); } else { this.items = d.suggestions; if (! d.suggestions.length) this.error = 'No suggestions came back.'; }
                                } catch (e) { this.error = 'The assistant could not be reached.'; }
                                this.busy = false },
                            async copyPrompt() { this.busy = true; this.error = null; this.info = null; this.prompt = null;
                                try {
                                    const r = await fetch(@js(route('reviews.prompt', $version)), { headers: { 'Accept': 'application/json' } });
                                    const d = await r.json();
                                    if (! r.ok) { this.fail(d, 'The prompt could not be made.'); } else {
                                        this.prompt = d.prompt;
                                        try { await navigator.clipboard.writeText(d.prompt); this.info = 'Copied. Paste it into your chat, then paste its answer below.'; }
                                        catch (e) { this.info = 'Copy the text below into your chat, then paste its answer below.'; }
                                    }
                                } catch (e) { this.error = 'The prompt could not be made.'; }
                                this.busy = false },
                            async turn() { this.busy = true; this.error = null; this.items = null;
                                try {
                                    const r = await fetch(@js(route('reviews.parse', $version)), { method: 'POST', headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ answer: this.answer }) });
                                    const d = await r.json();
                                    if (! r.ok) { this.fail(d.errors ? { message: Object.values(d.errors)[0][0] } : d, 'That answer could not be read.'); } else { this.items = d.suggestions; if (! d.suggestions.length) this.error = 'No suggestions found in that answer.'; }
                                } catch (e) { this.error = 'That answer could not be read.'; }
                                this.busy = false },
                            use(i) { const b = document.getElementById('body'); b.value = i.comment; b.focus(); if (i.page) goTo(i.page); } }"
                        class="rounded-xl bg-surface-container-low p-space-md">
                        <div class="font-label-md text-[13px] font-medium text-on-surface">Draft comments with AI</div>
                        <div class="font-body-sm text-body-sm text-outline">You read and post each comment yourself.</div>

                        @if (auth()->user()->aiSetting)
                            <button type="button" @click="suggest()" :disabled="busy" class="mt-space-sm w-full rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md text-on-surface hover:bg-surface-container-high disabled:opacity-60"><span x-text="busy ? 'Working…' : 'Suggest comments with {{ auth()->user()->aiSetting->providerLabel() }}'"></span></button>
                        @endif

                        <button type="button" @click="chat = ! chat" class="mt-space-sm font-label-md text-label-md font-semibold text-primary hover:underline" x-text="chat ? 'Hide my own chat option' : '{{ auth()->user()->aiSetting ? 'Or use my own chat' : 'Use my own Claude, ChatGPT or Gemini chat' }}'"></button>
                        @unless (auth()->user()->aiSetting)
                            <span class="font-body-sm text-body-sm text-outline"> · or <a href="{{ route('settings') }}" class="font-semibold text-primary hover:underline">add an API key</a></span>
                        @endunless

                        <div x-show="chat" x-cloak class="mt-space-sm space-y-space-xs">
                            <p class="font-body-sm text-body-sm text-secondary"><span class="font-semibold text-on-surface">1.</span> Copy the prompt, which includes this manuscript's text. It goes to the chat you paste it into, so only do this for documents you may share.</p>
                            <button type="button" @click="copyPrompt()" :disabled="busy" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md text-on-surface hover:bg-surface-container-high disabled:opacity-60">Copy prompt for my chat</button>
                            <p x-show="info" x-cloak x-text="info" class="font-body-sm text-body-sm text-emerald-700" role="status"></p>
                            <textarea x-show="prompt" x-cloak x-model="prompt" readonly rows="3" class="w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-xs font-data-tabular text-data-tabular text-on-surface ring-1 ring-inset ring-outline-variant/50"></textarea>
                            <p class="font-body-sm text-body-sm text-secondary"><span class="font-semibold text-on-surface">2.</span> Paste your chat's answer here.</p>
                            <textarea x-model="answer" rows="4" maxlength="30000" placeholder="Paste the answer here" class="w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                            <button type="button" @click="turn()" :disabled="busy || ! answer.trim()" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary hover:bg-primary disabled:opacity-60">Turn into suggestions</button>
                        </div>

                        <p x-show="error" x-cloak x-text="error" class="mt-space-sm font-body-sm text-body-sm text-rose-600" role="alert"></p>
                        <ul x-show="items && items.length" x-cloak class="mt-space-sm space-y-space-xs">
                            <template x-for="i in items" :key="i.comment">
                                <li class="rounded-lg bg-surface-container-lowest p-space-sm ring-1 ring-outline-variant/40">
                                    <div class="font-label-sm text-label-sm text-outline" x-text="i.page ? 'Page ' + i.page : 'General'"></div>
                                    <p class="mt-0.5 font-body-sm text-body-sm text-on-surface" x-text="i.comment"></p>
                                    <button type="button" @click="use(i)" class="mt-1 font-label-md text-label-md font-semibold text-primary hover:underline">Use as my comment</button>
                                </li>
                            </template>
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('reviews.comment', $version) }}" class="space-y-space-xs rounded-xl bg-surface-container-low p-space-md">
                    @csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif
                    <label for="body" class="font-label-md text-[13px] font-medium text-on-surface">New comment</label>
                    <input type="hidden" name="anchor" :value="anchor ? JSON.stringify(anchor) : ''">
                    <div x-show="anchor" x-cloak class="flex items-start gap-space-xs rounded-lg bg-primary-fixed px-space-sm py-space-xs text-on-primary-fixed">
                        <span class="material-symbols-outlined mt-0.5 text-[16px]">format_quote</span>
                        <p class="min-w-0 flex-1 font-body-sm text-body-sm"><span class="font-semibold" x-text="anchor ? 'Page ' + anchor.page + ': ' : ''"></span><span class="italic" x-text="anchor ? anchor.quote.slice(0, 160) + (anchor.quote.length > 160 ? '…' : '') : ''"></span></p>
                        <button type="button" @click="clearAnchor()" aria-label="Comment on the page instead" class="shrink-0 rounded-md px-1 font-label-md text-label-md font-semibold hover:underline">Clear</button>
                    </div>
                    <textarea id="body" name="body" rows="3" required maxlength="3000" placeholder="What should the team change?" @keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }" class="w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('body') }}</textarea>
                    <p class="font-body-sm text-body-sm text-outline"><span x-show="reader === 'ready'">Select text in the document to comment on it. </span>Press Enter to post · Shift+Enter for a new line</p>
                    <div class="flex items-center justify-between gap-space-sm">
                        @if ($version->isPdf())
                            <label class="flex items-center gap-1.5 font-label-md text-[13px] font-medium text-secondary">Page <input type="number" name="page" min="1" max="9999" x-model="page" class="w-16 rounded-lg border-0 bg-surface-container-lowest px-2 py-1 font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label>
                        @else
                            <span></span>
                        @endif
                        <button class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Comment</button>
                    </div>
                </form>

                @php($counts = ['all' => $threads->count(), 'open' => $threads->where('status', 'open')->count(), 'mine' => $threads->where('author_id', auth()->id())->count(), 'resolved' => $threads->where('status', 'resolved')->count()])
                <div x-data="{ filter: 'all', counts: @js($counts), show(status, mine) { return this.filter === 'all' || (this.filter === 'open' && status === 'open') || (this.filter === 'resolved' && status === 'resolved') || (this.filter === 'mine' && mine); } }" class="space-y-space-md">
                @if ($threads->count() > 1)
                    <div class="flex flex-wrap gap-space-xs" role="group" aria-label="Filter comments">
                        @foreach (['all' => 'All', 'open' => 'Open', 'mine' => 'Mine', 'resolved' => 'Resolved'] as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'" :aria-pressed="filter === '{{ $key }}'" :class="filter === '{{ $key }}' ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high'" class="rounded-full px-3 py-1 font-label-md text-label-md font-semibold transition-colors">{{ $label }} <span class="opacity-80" x-text="counts['{{ $key }}']"></span></button>
                        @endforeach
                    </div>
                    <p x-show="counts[filter] === 0" x-cloak class="font-body-md text-body-md text-secondary">No comments match this filter.</p>
                @endif
                @forelse ($threads as $t)
                    <article id="comment-{{ $t->id }}" x-data="{ reply: false }" x-show="show('{{ $t->status }}', {{ $t->author_id == auth()->id() ? 'true' : 'false' }})" @class(['rounded-xl p-space-md ring-1', 'bg-surface-container-lowest ring-outline-variant/50' => ! $t->isResolved(), 'bg-surface-container-low/50 ring-transparent' => $t->isResolved()])>
                        <div class="flex items-center justify-between gap-space-sm">
                            @if ($t->page && $version->isPdf())
                                <span class="flex min-w-0 items-center gap-space-xs">
                                    <button type="button" @click="goTo({{ $t->page }})" class="shrink-0 rounded-full bg-primary-fixed px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary-fixed hover:bg-primary-fixed-dim">Page {{ $t->page }}</button>
                                    <span x-show="chapterFor({{ $t->page }})" x-cloak x-text="chapterFor({{ $t->page }})" class="truncate font-label-sm text-label-sm text-secondary"></span>
                                </span>
                            @else
                                <span class="rounded-full bg-surface-container px-2.5 py-0.5 font-label-sm text-label-sm text-secondary">General</span>
                            @endif
                            <form method="POST" action="{{ route('reviews.resolve', $t) }}">@csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif<button class="font-label-md text-label-md font-medium {{ $t->isResolved() ? 'text-secondary' : 'text-primary' }} hover:underline">{{ $t->isResolved() ? 'Reopen' : 'Resolve' }}</button></form>
                        </div>
                        @if ($t->anchor)
                            <button type="button" @click="goTo({{ $t->page }}); cmd('reveal', { id: {{ $t->id }} })" class="mt-space-xs block w-full rounded-lg border-l-4 border-yellow-400 bg-yellow-50 px-space-sm py-space-xs text-left font-body-sm text-body-sm italic text-on-surface hover:bg-yellow-100">“{{ \Illuminate\Support\Str::limit($t->anchor['quote'], 220) }}”</button>
                        @endif
                        @foreach ([$t, ...$t->replies] as $c)
                            <div @class(['mt-space-sm', 'border-t border-outline-variant/40 pt-space-sm' => ! $loop->first])>
                                <div class="flex items-baseline justify-between gap-space-sm"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $c->author->name }}</span><span class="font-body-sm text-body-sm text-outline">{{ $c->created_at->diffForHumans() }}</span></div>
                                <p class="mt-0.5 whitespace-pre-line font-body-md text-body-md {{ $t->isResolved() ? 'text-secondary' : 'text-on-surface' }}">{{ $c->body }}</p>
                            </div>
                        @endforeach
                        @if ($t->isResolved())<p class="mt-space-sm font-body-sm text-body-sm text-emerald-700">Resolved{{ $t->resolver ? ' by '.$t->resolver->name : '' }} · {{ $t->resolved_at?->diffForHumans() }}</p>@endif
                        <button type="button" @click="reply = ! reply" class="mt-space-sm font-label-md text-label-md font-medium text-secondary hover:text-primary" x-text="reply ? 'Cancel' : 'Reply'">Reply</button>
                        <form x-show="reply" x-cloak method="POST" action="{{ route('reviews.reply', $t) }}" class="mt-space-xs space-y-space-xs">
                            @csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif
                            <textarea name="body" rows="2" required maxlength="3000" aria-label="Reply" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                            <button class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high">Send reply</button>
                        </form>
                    </article>
                @empty
                    <p class="font-body-md text-body-md text-secondary">No comments on this version yet.</p>
                @endforelse
                </div>
            </aside>
          </div>
        </div>
    </div>
