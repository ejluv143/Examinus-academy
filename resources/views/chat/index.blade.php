<x-app-layout>
    <x-slot name="title">Messages</x-slot>
@php
    $notices = \App\Models\Announcement::query()->live()->for(auth()->user())->latest()->limit(20)->get(['title']);
    $noticeCount = $notices->count();
    $noticeLatest = $notices->first()?->title;
@endphp

    <div class="mx-auto h-[calc(100vh-4rem)] w-full max-w-6xl p-space-md"
        x-data="chatApp({ open: @js($open), me: @js($me) })"
        x-init="start()">

        <div class="flex h-full overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
            {{-- Conversation list --}}
            <aside class="flex w-full flex-col border-r border-outline-variant/40 md:w-80" :class="active ? 'hidden md:flex' : 'flex'">
                <div class="flex items-center justify-between px-space-md py-space-sm">
                    <h1 class="font-headline-sm text-headline-sm text-on-surface">Chats</h1>
                    <button type="button" @click="picking = ! picking" class="rounded-full p-space-xs text-primary hover:bg-surface-container" aria-label="New message"><span class="material-symbols-outlined">edit_square</span></button>
                </div>

                <div x-show="picking" x-cloak class="border-y border-outline-variant/40 bg-surface-container-low p-space-sm">
                    <p class="px-space-xs pb-space-xs font-label-sm text-label-sm uppercase tracking-wider text-outline">New message to</p>
                    <template x-for="c in contacts" :key="c.id">
                        <div>
                            <button type="button" @click="startDirect(c.id)" class="flex w-full items-center gap-space-sm rounded-lg px-space-xs py-space-xs text-left hover:bg-surface-container">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-fixed font-label-md text-label-md font-semibold text-on-primary-fixed-variant" x-text="c.name.charAt(0).toUpperCase()"></span>
                                <span><span class="block font-label-md text-label-md font-semibold text-on-surface" x-text="c.name"></span><span class="block font-label-sm text-label-sm text-secondary" x-text="c.role"></span></span>
                            </button>
                        </div>
                    </template>
                    <p x-show="contacts.length === 0" class="px-space-xs font-body-sm text-body-sm text-secondary">Nobody to message yet. Join a team or get an adviser first.</p>
                </div>

                <a href="{{ route('notices.index') }}" class="flex items-center gap-space-sm border-b border-outline-variant/40 px-space-md py-space-sm transition-colors hover:bg-surface-container-low">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">campaign</span></span>
                    <span class="min-w-0 flex-1"><span class="block font-body-md text-body-md font-semibold text-on-surface">Announcements</span><span class="block truncate font-body-sm text-body-sm text-secondary">{{ $noticeCount ? $noticeCount.' current · '.$noticeLatest : 'Nothing new from the coordinator' }}</span></span>
                </a>
                <ul class="flex-1 overflow-y-auto">
                    <template x-for="c in summary" :key="c.id">
                        <li>
                            <button type="button" @click="select(c.id)" class="flex w-full items-center gap-space-sm px-space-md py-space-sm text-left transition-colors hover:bg-surface-container-low" :class="c.id === active ? 'bg-primary-fixed/40' : ''">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md font-semibold text-on-primary">
                                    <span class="material-symbols-outlined text-[22px]" x-show="c.group">groups</span>
                                    <span x-show="! c.group" x-text="c.title.charAt(0).toUpperCase()"></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center justify-between gap-space-xs"><span class="truncate font-label-md text-label-md text-on-surface" :class="c.unread ? 'font-bold' : 'font-semibold'" x-text="c.title"></span><span class="shrink-0 font-label-sm text-label-sm text-outline" x-text="ago(c.at)"></span></span>
                                    <span class="flex items-center justify-between gap-space-xs"><span class="truncate font-body-sm text-body-sm" :class="c.unread ? 'font-semibold text-on-surface' : 'text-secondary'" x-text="c.preview"></span><span x-show="c.unread" class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1 font-label-sm text-label-sm font-bold text-on-primary" x-text="c.unread"></span></span>
                                </span>
                            </button>
                        </li>
                    </template>
                    <li x-show="listLoaded && summary.length === 0" class="p-space-md font-body-md text-body-md text-secondary">No chats yet. Your team chat appears once you join a team.</li>
                </ul>
            </aside>

            {{-- Thread --}}
            <section class="min-w-0 flex-1 flex-col" :class="active ? 'flex' : 'hidden md:flex'">
                <template x-if="! active">
                    <div class="flex flex-1 flex-col items-center justify-center gap-space-xs text-secondary"><span class="material-symbols-outlined text-[48px] text-outline-variant">forum</span><p class="font-body-md text-body-md">Select a chat to start messaging</p></div>
                </template>

                <template x-if="active">
                    <div class="flex h-full min-h-0 flex-col">
                        <header class="flex items-center gap-space-sm border-b border-outline-variant/40 px-space-md py-space-sm">
                            <button type="button" class="rounded-full p-space-xs text-on-surface-variant hover:bg-surface-container md:hidden" @click="active = null" aria-label="Back to chats"><span class="material-symbols-outlined">arrow_back</span></button>
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md font-semibold text-on-primary"><span class="material-symbols-outlined text-[20px]" x-show="current()?.group">groups</span><span x-show="! current()?.group" x-text="current()?.title.charAt(0).toUpperCase()"></span></span>
                            <div class="min-w-0"><div class="font-label-md text-label-md font-semibold text-on-surface" x-text="current()?.group ? 'Team ' + current()?.title : current()?.title"></div><div class="truncate font-label-sm text-label-sm text-secondary" :title="(current()?.members || []).join(', ')" x-text="current()?.group ? (current()?.members || []).length + ' people: ' + (current()?.members || []).join(', ') : 'Direct message'"></div></div>
                        </header>

                        <div x-ref="scroller" class="flex-1 space-y-1 overflow-y-auto bg-surface-container-low/50 px-space-md py-space-md">
                            <template x-for="(m, i) in messages" :key="m.id">
                                <div>
                                    <p x-show="i === 0 || day(messages[i - 1].at) !== day(m.at)" class="py-space-xs text-center font-label-sm text-label-sm text-outline" x-text="day(m.at)"></p>
                                    <div class="flex" :class="m.userId === me ? 'justify-end' : 'justify-start'">
                                        <div class="max-w-[75%]">
                                            <p x-show="current()?.group && m.userId !== me && (i === 0 || messages[i - 1].userId !== m.userId)" class="px-3 pb-0.5 font-label-sm text-label-sm text-secondary" x-text="m.author"></p>
                                            <div class="whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2 font-body-md text-body-md" :class="m.userId === me ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest text-on-surface shadow-sm'" x-text="m.body" :title="time(m.at)"></div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <p x-show="messages.length === 0 && loaded" class="py-space-lg text-center font-body-md text-body-md text-secondary">No messages yet. Say hello.</p>
                        </div>

                        <form @submit.prevent="send()" class="flex items-end gap-space-sm border-t border-outline-variant/40 p-space-sm">
                            <textarea x-model="draft" x-ref="box" rows="1" maxlength="2000" placeholder="Aa" aria-label="Message" @keydown.enter.prevent="if (! $event.shiftKey) send(); else draft += '\n'" @input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 128) + 'px'" class="max-h-32 min-h-10 flex-1 resize-none rounded-2xl border-0 bg-surface-container px-space-md py-2 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                            <button type="submit" :disabled="! draft.trim() || sending" class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-on-primary transition-opacity disabled:opacity-40" aria-label="Send"><span class="material-symbols-outlined text-[20px]">send</span></button>
                        </form>
                        <p x-show="error" x-cloak class="px-space-md pb-space-xs font-label-sm text-label-sm text-error" x-text="error"></p>
                    </div>
                </template>
            </section>
        </div>
    </div>

    <script>
        const CHAT_FIELDS = 'id title group preview at unread members';
        const MESSAGE_FIELDS = 'id userId author body at';

        function chatApp(cfg) {
            return {
                ...cfg, active: cfg.open ? String(cfg.open) : null, summary: [], contacts: [], messages: [], draft: '', sending: false, error: '', loaded: false, listLoaded: false, picking: false, timer: null,
                current() { return this.summary.find(c => c.id === this.active) },
                async start() {
                    await this.refreshList();
                    gql('{ contacts { id name role } }').then(d => this.contacts = d.contacts).catch(() => {});
                    if (! this.active && this.summary.length) this.active = this.summary[0].id;
                    if (this.active) await this.load(true);
                    this.timer = setInterval(() => { if (! document.hidden) { this.refreshList(); if (this.active) this.load(false); } }, 4000);
                },
                async select(id) { this.active = id; this.messages = []; this.loaded = false; this.error = ''; history.replaceState(null, '', '?c=' + id); await this.load(true); },
                async startDirect(userId) {
                    try {
                        const d = await gql('mutation($u: ID!) { startDirectChat(userId: $u) { ' + CHAT_FIELDS + ' } }', { u: userId });
                        this.picking = false; await this.refreshList(); await this.select(d.startDirectChat.id);
                    } catch (e) { this.error = e.message; }
                },
                async load(scroll) {
                    const id = this.active, after = this.messages.length ? this.messages[this.messages.length - 1].id : null;
                    let fresh;
                    try { fresh = (await gql('query($c: ID!, $a: ID) { messages(conversationId: $c, after: $a) { ' + MESSAGE_FIELDS + ' } }', { c: id, a: after }, { quiet: ! scroll })).messages; } catch (e) { return; }
                    if (id !== this.active) return;
                    this.loaded = true;
                    if (fresh.length) {
                        const stick = scroll || this.nearBottom();
                        this.messages.push(...fresh);
                        if (stick) this.$nextTick(() => this.$refs.scroller.scrollTop = this.$refs.scroller.scrollHeight);
                        this.refreshList();
                    }
                },
                async refreshList() {
                    try { this.summary = (await gql('{ conversations { ' + CHAT_FIELDS + ' } }', {}, { quiet: true })).conversations; } catch (e) { /* keep the old list */ }
                    this.listLoaded = true;
                },
                async send() {
                    const body = this.draft.trim();
                    if (! body || this.sending) return;
                    this.sending = true; this.error = '';
                    try {
                        await gql('mutation($c: ID!, $b: String!) { sendMessage(conversationId: $c, body: $b) { id } }', { c: this.active, b: body });
                        this.draft = ''; this.$refs.box.style.height = 'auto';
                        await this.load(true); this.$refs.box.focus();
                    } catch (e) { this.error = e.message; }
                    this.sending = false;
                },
                nearBottom() { const s = this.$refs.scroller; return ! s || s.scrollHeight - s.scrollTop - s.clientHeight < 120; },
                day(iso) { return new Date(iso).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' }); },
                time(iso) { return new Date(iso).toLocaleString(); },
                ago(iso) {
                    const s = (Date.now() - new Date(iso)) / 1000;
                    if (s < 60) return 'now'; if (s < 3600) return Math.floor(s / 60) + 'm'; if (s < 86400) return Math.floor(s / 3600) + 'h';
                    return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
                },
            };
        }
    </script>
</x-app-layout>
