{{-- A small chat window docked at the bottom right, opened from the messages tray: the conversation, a box to reply, minimize and close. --}}
<div x-data="chatWindow({{ auth()->id() }}, @js(route('chat.index')))" @open-chat.window="open($event.detail)">
    {{-- Docked at the bottom right: a minimized chat is a round photo above the new-message button. --}}
    <div class="fixed bottom-4 right-4 z-[70] flex flex-col items-center gap-space-sm">
        <button type="button" x-show="chat && mini" x-cloak @click="mini = false; $nextTick(() => $refs.box?.focus())" class="relative flex h-12 w-12 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md font-semibold text-on-primary shadow-lg ring-2 ring-surface-container-lowest transition-transform hover:scale-105" :aria-label="'Open chat with ' + (chat?.title || '')" :title="chat?.title">
            <span class="material-symbols-outlined text-[24px]" x-show="chat?.group">groups</span>
            <span x-show="! chat?.group" x-text="(chat?.title || '').charAt(0).toUpperCase()"></span>
            <span x-show="unreadWhileMini > 0" x-cloak class="absolute -right-0.5 -top-0.5 h-3.5 w-3.5 rounded-full bg-error ring-2 ring-surface-container-lowest"></span>
        </button>
        <a href="{{ route('chat.index') }}" class="flex h-12 w-12 items-center justify-center rounded-full bg-surface-container-lowest text-on-surface shadow-lg ring-1 ring-outline-variant/40 transition-transform hover:scale-105" aria-label="New message" title="New message"><span class="material-symbols-outlined text-[24px]">edit_square</span></a>
    </div>

    <div x-show="chat && ! mini" x-cloak
         class="fixed bottom-0 right-20 z-[70] flex h-[28rem] max-h-[calc(100vh-5rem)] w-[21rem] max-w-[calc(100vw-6rem)] flex-col overflow-hidden rounded-t-2xl bg-surface-container-lowest shadow-2xl ring-1 ring-outline-variant/40" role="dialog" aria-label="Chat">
    <header class="flex h-12 shrink-0 items-center gap-space-sm bg-surface-container-lowest px-space-sm shadow-sm">
        <button type="button" @click="mini = true" class="flex min-w-0 flex-1 items-center gap-space-sm rounded-lg py-1 text-left hover:bg-surface-container-low" title="Minimize">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md font-semibold text-on-primary">
                <span class="material-symbols-outlined text-[18px]" x-show="chat?.group">groups</span>
                <span x-show="! chat?.group" x-text="(chat?.title || '').charAt(0).toUpperCase()"></span>
            </span>
            <span class="min-w-0">
                <span class="block truncate font-label-md text-label-md font-semibold text-on-surface" x-text="chat?.group ? 'Team ' + chat?.title : chat?.title"></span>
                <span class="block truncate font-label-sm text-[11px] text-secondary" x-text="(chat?.members || []).filter(n => n !== 'You').join(', ')"></span>
            </span>
        </button>
        <a :href="full" class="rounded-full p-1.5 text-primary hover:bg-surface-container" title="Open in Messages" aria-label="Open in Messages"><span class="material-symbols-outlined text-[20px]">open_in_full</span></a>
        <button type="button" @click="mini = true" class="rounded-full p-1.5 text-primary hover:bg-surface-container" aria-label="Minimize"><span class="material-symbols-outlined text-[20px]">remove</span></button>
        <button type="button" @click="close()" class="rounded-full p-1.5 text-primary hover:bg-surface-container" aria-label="Close chat"><span class="material-symbols-outlined text-[20px]">close</span></button>
    </header>

    <div class="flex min-h-0 flex-1 flex-col">
        <div x-ref="scroller" class="flex-1 space-y-1 overflow-y-auto px-space-sm py-space-sm">
            <template x-for="(m, i) in messages" :key="m.id">
                <div>
                    <p x-show="i === 0 || stamp(messages[i - 1].at) !== stamp(m.at)" class="py-space-xs text-center font-label-sm text-[11px] text-outline" x-text="stamp(m.at)"></p>
                    <div class="flex items-end gap-1.5" :class="m.userId === me ? 'justify-end' : 'justify-start'">
                        <span x-show="m.userId !== me" class="mb-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary-container font-label-sm text-[11px] font-semibold text-on-primary" :class="chat?.group && (i === messages.length - 1 || messages[i + 1].userId !== m.userId) ? '' : 'invisible'" x-text="m.author.charAt(0).toUpperCase()"></span>
                        <div class="max-w-[75%]">
                            <p x-show="chat?.group && m.userId !== me && (i === 0 || messages[i - 1].userId !== m.userId)" class="px-3 pb-0.5 font-label-sm text-[11px] text-secondary" x-text="m.author"></p>
                            <div class="whitespace-pre-wrap break-words rounded-2xl px-3 py-1.5 font-body-md text-body-md" :class="m.userId === me ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface'" x-text="m.body" :title="new Date(m.at).toLocaleString()"></div>
                        </div>
                    </div>
                </div>
            </template>
            <p x-show="loaded && messages.length === 0" class="py-space-lg text-center font-body-sm text-body-sm text-secondary">No messages yet. Say hello.</p>
        </div>
        <p x-show="error" x-cloak class="px-space-sm font-label-sm text-label-sm text-error" x-text="error"></p>
        <form @submit.prevent="send()" class="flex items-end gap-space-xs p-space-sm">
            <textarea x-model="draft" x-ref="box" rows="1" maxlength="2000" placeholder="Aa" aria-label="Message" @keydown.enter.prevent="if (! $event.shiftKey) send(); else draft += '\n'" @input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 96) + 'px'" class="max-h-24 min-h-9 flex-1 resize-none rounded-2xl border-0 bg-surface-container px-3 py-2 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
            <button type="submit" :disabled="! draft.trim() || sending" class="flex h-9 w-9 items-center justify-center rounded-full text-primary transition-opacity hover:bg-surface-container disabled:opacity-40" aria-label="Send"><span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1">send</span></button>
        </form>
    </div>
    </div>
</div>

<script>
    function chatWindow(me, full) {
        return {
            me, fullBase: full, chat: null, mini: false, unreadWhileMini: 0, messages: [], draft: '', sending: false, error: '', loaded: false, timer: null,
            init() { this.$watch('mini', v => { if (! v) this.unreadWhileMini = 0; }); },
            get full() { return this.fullBase + '?c=' + (this.chat?.id ?? ''); },
            open(c) {
                if (this.chat && this.chat.id === c.id) { this.mini = false; this.$nextTick(() => this.$refs.box?.focus()); return; }
                this.chat = c; this.mini = false; this.messages = []; this.draft = ''; this.error = ''; this.loaded = false;
                this.load(true);
                clearInterval(this.timer); this.timer = setInterval(() => { if (! document.hidden) this.load(false); }, 4000);
                this.$nextTick(() => this.$refs.box?.focus());
            },
            close() { clearInterval(this.timer); this.chat = null; this.messages = []; },
            async load(scroll) {
                const id = this.chat?.id; if (! id) return;
                const after = this.messages.length ? this.messages[this.messages.length - 1].id : null;
                let fresh;
                try { fresh = (await gql('query($c: ID!, $a: ID) { messages(conversationId: $c, after: $a) { id userId author body at } }', { c: id, a: after }, { quiet: true })).messages; } catch (e) { return; }
                if (id !== this.chat?.id) return;
                this.loaded = true;
                if (fresh.length) {
                    const s = this.$refs.scroller, stick = scroll || ! s || s.scrollHeight - s.scrollTop - s.clientHeight < 120;
                    this.messages.push(...fresh);
                    if (stick) this.$nextTick(() => { this.$refs.scroller.scrollTop = this.$refs.scroller.scrollHeight; });
                    if (this.mini) this.unreadWhileMini += fresh.filter(m => m.userId !== this.me).length;
                    window.dispatchEvent(new CustomEvent('chat-read'));
                }
            },
            async send() {
                const body = this.draft.trim(); if (! body || this.sending) return;
                this.sending = true; this.error = '';
                try {
                    await gql('mutation($c: ID!, $b: String!) { sendMessage(conversationId: $c, body: $b) { id } }', { c: this.chat.id, b: body });
                    this.draft = ''; this.$refs.box.style.height = 'auto'; await this.load(true); this.$refs.box.focus();
                } catch (e) { this.error = e.message; }
                this.sending = false;
            },
            stamp(iso) { return new Date(iso).toLocaleString(undefined, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }); },
        };
    }
</script>
