{{-- Comments in the margin, as in a word processor: each open comment sits level with the spot in the paper it is about.
     resources/js/pdf-reader.js places the cards ([data-card]) and moves them with the paper. Resolved comments and those on no page stay in the panel. --}}
<div data-pdf-margin x-show="margin && wide && reader === 'ready'" x-cloak :data-active="marginActive" @keydown.escape.stop="marginActive = null"
    class="absolute inset-y-0 right-0 w-72 overflow-hidden border-l border-outline-variant/40 bg-surface-container" aria-label="Comments in the margin">
    <div data-pdf-margin-layer class="relative" @click.self="marginActive = null">
        @foreach ($threads->filter(fn ($t) => $t->page && ! $t->isResolved()) as $t)
            <article data-card="{{ $t->id }}" data-page="{{ $t->page }}" x-data="{ reply: false }" @click="if (marginActive !== {{ $t->id }}) { marginActive = {{ $t->id }}; cmd('reveal', { id: {{ $t->id }} }) }"
                :class="marginActive === {{ $t->id }} ? 'z-10 shadow-lg ring-2 ring-primary' : 'cursor-pointer shadow-sm ring-1 ring-outline-variant/50 hover:ring-primary/60'"
                class="absolute left-2 right-2 top-0 rounded-xl bg-surface-container-lowest p-space-sm transition-transform duration-150">
                @foreach ([$t, ...$t->replies] as $c)
                    <div @class(['mt-space-xs border-t border-outline-variant/40 pt-space-xs' => ! $loop->first]) @if (! $loop->first) x-show="marginActive === {{ $t->id }}" x-cloak @endif>
                        <div class="flex items-baseline justify-between gap-space-xs"><span class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $c->author->name }}</span><span class="shrink-0 font-body-sm text-[11px] text-outline">{{ $c->created_at->diffForHumans(short: true) }}</span></div>
                        <p class="mt-0.5 whitespace-pre-line font-body-sm text-body-sm text-on-surface" :class="marginActive === {{ $t->id }} || 'line-clamp-3'">{{ $c->body }}</p>
                    </div>
                @endforeach
                @if ($t->replies->isNotEmpty())
                    <p x-show="marginActive !== {{ $t->id }}" class="mt-1 font-label-sm text-label-sm text-secondary">{{ $t->replies->count() }} {{ \Illuminate\Support\Str::plural('reply', $t->replies->count()) }}</p>
                @endif
                <div x-show="marginActive === {{ $t->id }}" x-cloak class="mt-space-xs flex items-center gap-space-sm">
                    <button type="button" @click.stop="reply = ! reply; reply && $nextTick(() => $refs.reply.focus())" class="font-label-md text-label-md font-medium text-secondary hover:text-primary" x-text="reply ? 'Cancel' : 'Reply'">Reply</button>
                    <form method="POST" action="{{ route('reviews.resolve', $t) }}">@csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif<button class="font-label-md text-label-md font-medium text-primary hover:underline">Resolve</button></form>
                </div>
                <form x-show="reply" x-cloak method="POST" action="{{ route('reviews.reply', $t) }}" class="mt-space-xs space-y-space-xs">
                    @csrf @if ($embed)<input type="hidden" name="embed" value="1">@endif
                    <textarea x-ref="reply" name="body" rows="2" required maxlength="3000" aria-label="Reply" @keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                    <button class="rounded-lg bg-primary-container px-space-sm py-1 font-label-md text-label-md font-medium text-on-primary hover:bg-primary">Send reply</button>
                </form>
            </article>
        @endforeach
    </div>
</div>
