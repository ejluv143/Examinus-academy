    {{-- A PDF fills the browser window's height on large screens: the page stays put and the reader takes what is left
         under the title and the decision (the window under the top bar, or all of it in the app's full screen or in a frame). --}}
    @php($floating = $version->isPdf() && $version->fileExists())
    @php($fitHeight = ! $floating ? "''" : ($embed ? "'lg:flex lg:h-screen lg:flex-col'" : "(fullscreen ? 'lg:flex lg:h-dvh lg:flex-col' : 'lg:flex lg:h-[calc(100dvh-4rem)] lg:flex-col')"))
    <div class="mx-auto w-full {{ $embed ? 'px-space-sm py-space-sm' : 'px-space-lg py-space-lg' }}" :class="outer ? 'flex h-screen max-w-none flex-col overflow-hidden' : 'max-w-7xl ' + {{ $fitHeight }}"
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
        x-init="$watch('showToc', v => wide && localStorage.setItem('review.toc', v ? '1' : '0'));
            $watch('margin', v => { localStorage.setItem('review.margin', v ? '1' : '0'); if (v) showComments = false; marginActive = null; $nextTick(() => cmd('margin')) });
            $watch('marginActive', () => $nextTick(() => cmd('margin')));
            if (margin && wide) showComments = false;
            window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { wide = e.matches; $nextTick(() => cmd('margin')) });
            // The reader module may start before this page listens, so read its state from the element too.
            const t0 = Date.now(), watch = setInterval(() => {
                const h = document.querySelector('[data-pdf-reader]'), st = h?.dataset.state
                if (reader !== 'loading') return clearInterval(watch)
                if (st === 'ready') { reader = 'ready'; total = +h.dataset.pages }
                else if (st === 'failed' || (! st && Date.now() - t0 > 10000)) reader = 'failed'
            }, 400)"
        x-data="{ full: false, outer: false, wide: window.matchMedia('(min-width: 1024px)').matches,
            // On a narrow screen the floating comments and the contents would cover the page, so they start closed there.
            showComments: window.matchMedia('(min-width: 1024px)').matches, showToc: window.matchMedia('(min-width: 1024px)').matches && localStorage.getItem('review.toc') !== '0',
            // Comments in the margin beside the text they are about (a choice kept in the browser), or in the floating panel.
            margin: localStorage.getItem('review.margin') === '1', marginActive: null, page: {{ $page }}, viewPage: {{ $page }}, jump: 0, base: @js($version->isPdf() ? route('reviews.file', $version) : null),
            // The reader (PDF.js) shows the file; if it cannot start, the browser's own viewer in a frame takes over.
            reader: 'loading', started: false, total: 0, zoom: 0, loadedPct: 0, chapters: [], chapterSource: '', anchor: null, searching: false, query: '', lastQuery: '', findCount: { current: 0, total: 0, pending: false },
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
            openThread(id) { if (this.margin && this.wide && [...document.querySelectorAll('[data-card]')].some((c) => c.dataset.card == id)) { this.marginActive = id; return } this.showComments = true; this.$nextTick(() => { const el = document.getElementById('comment-' + id); el?.scrollIntoView({ block: 'center', behavior: 'smooth' }); el?.animate([{ boxShadow: '0 0 0 4px #2563eb' }, { boxShadow: '0 0 0 4px transparent' }], { duration: 1400 }) }) },
            goTo(n) { n = Math.max(1, parseInt(n, 10) || 1); this.page = n; this.viewPage = n; if (this.reader === 'failed') this.jump++; else this.cmd('page', { page: n }) } }"
        @keydown.escape.window="full = false">

        {{-- The title, actions and decision; in the project panel's full screen only the document shows. --}}
        <div x-show="! outer">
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
                    <form method="POST" action="{{ route('reviews.approve', $version) }}" class="mt-space-xs">@csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif<button class="rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary hover:bg-primary">{{ in_array($version->document->deliverable->value, ['D15', 'D16'], true) ? 'Approve for final defense' : 'Approve this deliverable' }}</button></form>
                @endif
            @endif
        </div>
        </div>

        <div :class="full ? 'fixed inset-0 z-[60] flex flex-col bg-surface p-space-sm' : (outer ? 'flex min-h-0 flex-1 flex-col' : (@js($floating) ? 'mt-space-md lg:flex lg:min-h-0 lg:flex-1 lg:flex-col' : 'mt-space-md'))" x-effect="document.body.style.overflow = full ? 'hidden' : ''">
            {{-- Full view toolbar --}}
            <div x-show="full" x-cloak class="flex items-center justify-between gap-space-sm pb-space-xs">
                <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $document->deliverable->value }} · {{ $document->deliverable->title() }}</div><div class="truncate font-body-sm text-body-sm text-secondary">Team {{ $team->alias }} · v{{ $version->number }} · {{ $version->original_name }}</div></div>
                <div class="flex shrink-0 items-center gap-space-xs">
                    <button type="button" @click="full = false" class="flex items-center gap-1 rounded-lg bg-inverse-surface px-space-md py-space-xs font-label-md text-label-md font-medium text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">fullscreen_exit</span>Exit<span class="hidden text-outline-variant sm:inline">Esc</span></button>
                </div>
            </div>

          {{-- A PDF fills the width, with the contents on the left and the comments floating on the right; other files keep the comments beside them. --}}
          <div :class="@js($floating) ? (full || outer ? 'min-h-0 flex-1' : 'lg:min-h-0 lg:flex-1') : (full || outer ? 'grid min-h-0 flex-1 grid-cols-[minmax(0,1fr)_24rem] gap-space-md' : 'grid grid-cols-1 gap-space-lg lg:grid-cols-12')">
            {{-- The file --}}
            <section :class="full || outer ? 'h-full min-h-0' : (@js($floating) ? 'lg:h-full lg:min-h-0' : 'lg:col-span-8')" aria-label="Document">
                @if ($version->isPdf() && ! $version->fileExists())
                    <div class="flex h-[40vh] flex-col items-center justify-center gap-space-xs rounded-xl bg-surface-container-low p-space-lg text-center ring-1 ring-outline-variant/40">
                        <span class="material-symbols-outlined text-[32px] text-error">error</span>
                        <p class="font-label-md text-label-md font-medium text-on-surface">This file is no longer on the server.</p>
                        <p class="font-body-sm text-body-sm text-secondary">Ask the team to upload {{ $version->original_name }} again.</p>
                    </div>
                @elseif ($version->isPdf())
                    @vite('resources/js/pdf-reader.js')
                    <div :class="full || outer ? 'h-full' : 'h-[calc(100vh-6rem)] min-h-[32rem] lg:h-full lg:min-h-[24rem]'" class="flex flex-col overflow-hidden rounded-xl bg-surface-container-low ring-1 ring-outline-variant/40">
                        <div x-show="reader !== 'failed'" class="flex shrink-0 items-center gap-space-sm bg-inverse-surface px-space-sm py-space-xs text-inverse-on-surface">
                            <button type="button" x-show="chapters.length" x-cloak @click="showToc = ! showToc" :aria-pressed="showToc" aria-controls="review-toc" :aria-label="showToc ? 'Hide contents' : 'Show contents'" :title="showToc ? 'Hide contents' : 'Show contents'" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md hover:bg-white/15" :class="showToc && 'bg-white/15'"><span class="material-symbols-outlined text-[18px]">toc</span></button>
                            <label class="flex items-center gap-1.5 font-label-md text-label-md">Page
                                <input type="number" min="1" :max="total || null" :value="page" @change="goTo($event.target.value)" aria-label="Go to page" class="w-16 rounded-md border-0 bg-surface-container-lowest px-2 py-0.5 text-center font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                <span x-show="total" x-text="'of ' + total"></span>
                            </label>
                            <span x-show="chapterNow" x-cloak class="hidden min-w-0 max-w-[16rem] truncate font-label-md text-label-md text-inverse-on-surface/80 md:inline" x-text="chapterNow?.title"></span>
                            <span class="flex-1"></span>
                            <button type="button" @click="searching ? closeSearch() : openSearch()" :aria-expanded="searching" aria-label="Search the document" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">search</span></button>
                            <button type="button" @click="cmd('zoomOut')" aria-label="Zoom out" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">remove</span></button>
                            <span class="w-12 text-center font-data-tabular text-data-tabular" x-text="zoom ? zoom + '%' : ''"></span>
                            <button type="button" @click="cmd('zoomIn')" aria-label="Zoom in" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-white/15"><span class="material-symbols-outlined text-[18px]">add</span></button>
                            <button type="button" @click="cmd('fit')" class="rounded-md px-2 py-1 font-label-md text-label-md hover:bg-white/15">Fit width</button>
                            <button type="button" x-show="wide" @click="margin = ! margin" :aria-pressed="margin" title="Show the comments in the margin, next to the text they are about" class="flex items-center gap-1 rounded-md px-2 py-1 font-label-md text-label-md hover:bg-white/15" :class="margin && 'bg-white/15'"><span class="material-symbols-outlined text-[18px]">view_sidebar</span>Margin</button>
                            <button type="button" @click="showComments = ! showComments" :aria-pressed="showComments" aria-controls="review-comments" class="flex items-center gap-1 rounded-md px-2 py-1 font-label-md text-label-md hover:bg-white/15" :class="showComments && 'bg-white/15'"><span class="material-symbols-outlined text-[18px]">forum</span><span x-text="showComments ? 'Hide comments' : 'Comments ({{ $threads->count() }})'"></span></button>
                        </div>
                        <div x-show="searching && reader !== 'failed'" x-cloak class="flex shrink-0 items-center gap-space-xs bg-surface-container-high px-space-sm py-space-xs">
                            <input x-ref="search" type="search" x-model="query" @keydown.enter.prevent="find($event.shiftKey)" @keydown.escape.stop="closeSearch()" placeholder="Search the document" aria-label="Search the document" class="min-w-0 flex-1 rounded-md border-0 bg-surface-container-lowest px-space-sm py-1 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <span class="w-24 shrink-0 text-center font-data-tabular text-data-tabular text-secondary" x-text="findCount.pending ? 'Searching…' : (lastQuery ? (findCount.total ? findCount.current + ' of ' + findCount.total : 'No matches') : '')"></span>
                            <button type="button" @click="find(true)" :disabled="! findCount.total" aria-label="Previous match" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface-container disabled:opacity-40"><span class="material-symbols-outlined text-[18px]">keyboard_arrow_up</span></button>
                            <button type="button" @click="find(false)" aria-label="Next match" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">keyboard_arrow_down</span></button>
                            <button type="button" @click="closeSearch()" aria-label="Close search" class="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">close</span></button>
                        </div>
                        <div class="relative flex min-h-0 flex-1">
                            {{-- Table of contents: the file's bookmarks, or the headings found in it. --}}
                            <nav id="review-toc" x-show="showToc && chapters.length && reader !== 'failed'" x-cloak aria-label="Contents" class="flex w-64 max-w-[45%] shrink-0 flex-col border-r border-outline-variant/40 bg-surface-container-lowest">
                                <div class="flex items-center justify-between gap-space-xs px-space-sm pb-1 pt-space-sm">
                                    <span class="font-label-sm text-label-sm uppercase tracking-[0.12em] text-outline" x-text="chapterSource === 'bookmarks' ? 'Contents' : 'Contents (from the headings)'"></span>
                                    <button type="button" @click="showToc = false" aria-label="Hide contents" class="flex h-6 w-6 items-center justify-center rounded-md text-secondary hover:bg-surface-container"><span class="material-symbols-outlined text-[16px]">close</span></button>
                                </div>
                                <div class="min-h-0 flex-1 overflow-y-auto p-space-xs">
                                    <template x-for="c in chapters" :key="c.page + c.title">
                                        <button type="button" @click="goTo(c.page)" :aria-current="chapterNow === c ? 'location' : null" :class="[c.level ? 'pl-space-lg font-body-sm text-body-sm' : 'font-label-md text-label-md font-semibold', chapterNow === c ? 'bg-primary-fixed text-on-primary-fixed' : 'text-on-surface hover:bg-surface-container-low']" class="flex w-full items-baseline justify-between gap-space-sm rounded-lg px-space-sm py-space-xs text-left"><span class="truncate" x-text="c.title" :title="c.title"></span><span class="shrink-0 font-data-tabular text-data-tabular text-secondary" x-text="c.page"></span></button>
                                    </template>
                                </div>
                            </nav>
                            <div class="relative min-w-0 flex-1">
                                <div x-show="reader !== 'failed'" data-pdf-reader data-url="{{ route('reviews.file', $version) }}" data-page="{{ $page }}" data-comments="{{ json_encode($threads->filter(fn ($t) => $t->anchor && $t->page)->map(fn ($t) => ['id' => $t->id, 'page' => $t->page, 'resolved' => $t->isResolved(), 'anchor' => $t->anchor])->values()) }}" :class="margin && wide && reader === 'ready' ? 'right-72' : 'right-0'" class="absolute inset-y-0 left-0 overflow-auto bg-surface-container-high" tabindex="0" aria-label="{{ $version->original_name }}"><div class="pdfViewer"></div></div>
                                <div x-show="reader === 'loading'" class="absolute inset-0 flex flex-col items-center justify-center gap-space-xs bg-surface-container-low font-body-md text-body-md text-secondary">
                                    <span class="material-symbols-outlined animate-pulse text-[32px]">description</span>
                                    <span>Opening the document<span x-show="loadedPct" x-text="' · ' + loadedPct + '%'"></span></span>
                                </div>
                                <template x-if="reader === 'failed'">
                                    <iframe :src="src" title="{{ $version->original_name }}" class="absolute inset-0 h-full w-full bg-surface-container-low"></iframe>
                                </template>
                                <button type="button" x-show="reader === 'failed' && ! showComments" x-cloak @click="showComments = true" class="absolute right-3 top-3 z-20 flex items-center gap-1 rounded-lg bg-inverse-surface px-space-md py-space-xs font-label-md text-label-md text-inverse-on-surface shadow-lg hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">forum</span>Comments ({{ $threads->count() }})</button>
                                @include('reviews._margin')
                                @include('reviews._comments', ['floating' => true])
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex h-64 flex-col items-center justify-center gap-space-xs rounded-xl bg-surface-container-low text-center">
                        <span class="material-symbols-outlined text-[40px] text-outline">draft</span>
                        <p class="font-body-md text-body-md text-secondary">This file type can't be read in the browser. Download it to review it, then add your comments here.</p>
                    </div>
                @endif
            </section>

            @unless ($floating)
                @include('reviews._comments', ['floating' => false])
            @endunless
          </div>
        </div>
    </div>
