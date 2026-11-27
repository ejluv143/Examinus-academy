<x-app-layout>
    <x-slot name="title">{{ $document->deliverable->value }} · {{ $team->alias }}</x-slot>

    <div class="mx-auto w-full max-w-7xl px-space-lg py-space-lg"
        x-data="{ full: false, showComments: true, page: {{ $page }}, viewPage: {{ $page }}, jump: 0, base: @js($version->isPdf() ? route('reviews.file', $version) : null),
            // The PDF viewer ignores a changed #page on a loaded frame, so every jump also changes the query to reload it.
            get src() { return this.base ? this.base + '?j=' + this.jump + '#page=' + this.viewPage + '&view=FitH' : null },
            goTo(n) { this.page = n; this.viewPage = n; this.jump++ } }"
        @keydown.escape.window="full = false">

        <a href="{{ route('reviews.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All documents</a>

        <div class="mt-space-sm flex flex-col justify-between gap-space-sm lg:flex-row lg:items-end">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">{{ $document->deliverable->value }} · Team {{ $team->alias }}@if ($document->project->code) · {{ $document->project->code }}@endif</div>
                <h1 class="mt-0.5 font-heading text-[22px] font-semibold leading-tight text-on-surface">{{ $document->deliverable->title() }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-space-xs">
                <div class="flex items-center gap-1 rounded-full bg-surface-container-low p-0.5">
                    @foreach ($document->versions->sortBy('number') as $v)
                        <a href="{{ route('reviews.show', $v) }}" @class(['rounded-full px-3 py-1 font-label-md text-label-md', 'bg-primary-container text-on-primary' => $v->id === $version->id, 'text-secondary hover:text-on-surface' => $v->id !== $version->id]) title="{{ $v->created_at->format('M j, Y g:i A') }}">v{{ $v->number }}</a>
                    @endforeach
                </div>
                @if ($version->isPdf())
                    <button type="button" @click="full = true" class="flex items-center gap-1 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary"><span class="material-symbols-outlined text-[18px]">fullscreen</span>Full view</button>
                    <a href="{{ route('reviews.file', $version) }}" target="_blank" rel="noopener" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">open_in_new</span>New tab</a>
                @endif
                <a href="{{ route('projects.download', $version) }}" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">download</span>Download</a>
                <a href="{{ route('projects.show', $team) }}" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">folder</span>Project</a>
            </div>
        </div>
        <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $version->original_name }} · {{ $version->humanSize() }} · uploaded by {{ $version->uploader->name }}, {{ $version->created_at->format('M j, Y g:i A') }}@if ($version->note) · “{{ $version->note }}”@endif</p>

        @if (session('status'))<div class="mt-space-md rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-md rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div :class="full ? 'fixed inset-0 z-[60] flex flex-col bg-surface p-space-sm' : 'mt-space-md'" x-effect="document.body.style.overflow = full ? 'hidden' : ''">
            {{-- Full view toolbar --}}
            <div x-show="full" x-cloak class="flex items-center justify-between gap-space-sm pb-space-xs">
                <div class="min-w-0"><div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $document->deliverable->value }} · {{ $document->deliverable->title() }}</div><div class="truncate font-body-sm text-body-sm text-secondary">Team {{ $team->alias }} · v{{ $version->number }} · {{ $version->original_name }}</div></div>
                <div class="flex shrink-0 items-center gap-space-xs">
                    <button type="button" @click="showComments = ! showComments" class="flex items-center gap-1 rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">forum</span><span x-text="showComments ? 'Hide comments' : 'Comments ({{ $threads->count() }})'"></span></button>
                    <button type="button" @click="full = false" class="flex items-center gap-1 rounded-lg bg-inverse-surface px-space-md py-space-xs font-label-md text-label-md font-medium text-inverse-on-surface transition-colors hover:bg-on-surface"><span class="material-symbols-outlined text-[18px]">fullscreen_exit</span>Exit<span class="hidden text-outline-variant sm:inline">Esc</span></button>
                </div>
            </div>

          <div :class="full ? 'grid min-h-0 flex-1 gap-space-sm ' + (showComments ? 'grid-cols-[minmax(0,1fr)_22rem]' : 'grid-cols-1') : 'grid grid-cols-1 gap-space-lg lg:grid-cols-12'">
            {{-- The file --}}
            <section :class="full ? 'h-full min-h-0' : 'lg:col-span-8'" aria-label="Document">
                @if ($version->isPdf())
                    <iframe :src="src" title="{{ $version->original_name }}" :class="full ? 'h-full' : 'h-[75vh]'" class="w-full rounded-xl bg-surface-container-low ring-1 ring-outline-variant/40"></iframe>
                @else
                    <div class="flex h-64 flex-col items-center justify-center gap-space-xs rounded-xl bg-surface-container-low text-center">
                        <span class="material-symbols-outlined text-[40px] text-outline">draft</span>
                        <p class="font-body-md text-body-md text-secondary">This file type can't be read in the browser. Download it to review it, then add your comments here.</p>
                    </div>
                @endif
            </section>

            {{-- Comments --}}
            <aside x-show="! full || showComments" :class="full ? 'min-h-0 overflow-y-auto rounded-xl bg-surface-container-lowest p-space-sm' : 'lg:col-span-4'" class="space-y-space-md" aria-label="Comments">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Comments</h2><span class="font-data-tabular text-data-tabular text-secondary">{{ $openCount }} open · {{ $threads->count() - $openCount }} resolved</span></div>

                <form method="POST" action="{{ route('reviews.comment', $version) }}" class="space-y-space-xs rounded-xl bg-surface-container-low p-space-md">
                    @csrf
                    <label for="body" class="font-label-md text-[13px] font-medium text-on-surface">New comment</label>
                    <textarea id="body" name="body" rows="3" required maxlength="3000" placeholder="What should the team change?" class="w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('body') }}</textarea>
                    <div class="flex items-center justify-between gap-space-sm">
                        @if ($version->isPdf())
                            <label class="flex items-center gap-1.5 font-label-md text-[13px] font-medium text-secondary">Page <input type="number" name="page" min="1" max="9999" x-model="page" class="w-16 rounded-lg border-0 bg-surface-container-lowest px-2 py-1 font-data-tabular text-data-tabular text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label>
                        @else
                            <span></span>
                        @endif
                        <button class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Comment</button>
                    </div>
                </form>

                @forelse ($threads as $t)
                    <article x-data="{ reply: false }" @class(['rounded-xl p-space-md ring-1', 'bg-surface-container-lowest ring-outline-variant/50' => ! $t->isResolved(), 'bg-surface-container-low/50 ring-transparent' => $t->isResolved()])>
                        <div class="flex items-center justify-between gap-space-sm">
                            @if ($t->page && $version->isPdf())
                                <button type="button" @click="goTo({{ $t->page }})" class="rounded-full bg-primary-fixed px-2.5 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary-fixed hover:bg-primary-fixed-dim">Page {{ $t->page }}</button>
                            @else
                                <span class="rounded-full bg-surface-container px-2.5 py-0.5 font-label-sm text-label-sm text-secondary">General</span>
                            @endif
                            <form method="POST" action="{{ route('reviews.resolve', $t) }}">@csrf<button class="font-label-md text-label-md font-medium {{ $t->isResolved() ? 'text-secondary' : 'text-primary' }} hover:underline">{{ $t->isResolved() ? 'Reopen' : 'Resolve' }}</button></form>
                        </div>
                        @foreach ([$t, ...$t->replies] as $c)
                            <div @class(['mt-space-sm', 'border-t border-outline-variant/40 pt-space-sm' => ! $loop->first])>
                                <div class="flex items-baseline justify-between gap-space-sm"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $c->author->name }}</span><span class="font-body-sm text-body-sm text-outline">{{ $c->created_at->diffForHumans() }}</span></div>
                                <p class="mt-0.5 whitespace-pre-line font-body-md text-body-md {{ $t->isResolved() ? 'text-secondary' : 'text-on-surface' }}">{{ $c->body }}</p>
                            </div>
                        @endforeach
                        @if ($t->isResolved())<p class="mt-space-sm font-body-sm text-body-sm text-emerald-700">Resolved{{ $t->resolver ? ' by '.$t->resolver->name : '' }} · {{ $t->resolved_at?->diffForHumans() }}</p>@endif
                        <button type="button" @click="reply = ! reply" class="mt-space-sm font-label-md text-label-md font-medium text-secondary hover:text-primary" x-text="reply ? 'Cancel' : 'Reply'">Reply</button>
                        <form x-show="reply" x-cloak method="POST" action="{{ route('reviews.reply', $t) }}" class="mt-space-xs space-y-space-xs">
                            @csrf
                            <textarea name="body" rows="2" required maxlength="3000" aria-label="Reply" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                            <button class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container-high">Send reply</button>
                        </form>
                    </article>
                @empty
                    <p class="font-body-md text-body-md text-secondary">No comments on this version yet.</p>
                @endforelse
            </aside>
          </div>
        </div>
    </div>
</x-app-layout>
