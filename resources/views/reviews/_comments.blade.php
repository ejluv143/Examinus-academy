{{-- The comments: a panel floating over the right of the reader for a PDF, a column beside the file otherwise. --}}
@if ($floating)
<aside id="review-comments" x-show="showComments" x-cloak x-transition.opacity class="absolute bottom-3 right-3 top-3 z-20 w-[22rem] max-w-[calc(100%-1.5rem)] space-y-space-md overflow-y-auto rounded-xl bg-surface-container-lowest p-space-md shadow-xl ring-1 ring-outline-variant/50" aria-label="Comments">
@else
<aside :class="full || outer ? 'min-h-0 overflow-y-auto' : 'lg:col-span-4'" class="space-y-space-md" aria-label="Comments">
@endif
    <div class="flex items-baseline justify-between gap-space-sm"><h2 class="font-headline-sm text-headline-sm text-on-surface">Comments</h2><span class="flex items-center gap-space-xs"><span class="font-data-tabular text-data-tabular text-secondary">{{ $openCount }} open · {{ $threads->count() - $openCount }} resolved</span>@if ($floating)<button type="button" @click="showComments = false" aria-label="Hide comments" class="flex h-7 w-7 items-center justify-center rounded-md text-secondary hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">close</span></button>@endif</span></div>
    <a href="{{ route('reviews.print', $version) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">print</span>Print comments</a>
    <a href="{{ route('reviews.print', $version) }}?download=1" class="ml-space-sm inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">download</span>Download comments</a>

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
