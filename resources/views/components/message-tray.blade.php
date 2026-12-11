@php
    $notices = \App\Models\Announcement::query()->live()->for(auth()->user())->latest()->limit(20)->get(['title']);
    $noticeCount = $notices->count();
    $noticeLatest = $notices->first()?->title;
    $unreadNow = request()->routeIs('chat.index') ? 0 : app(\App\Services\ChatService::class)->unreadTotal(auth()->user());
    $onChatPage = request()->routeIs('chat.index');
@endphp

{{-- The messages icon: an unread count and a short list of the latest chats. On the chat page itself it is just a link. --}}
@if ($onChatPage)
    <a href="{{ route('chat.index') }}" aria-label="Messages" title="Messages" aria-current="page" class="relative flex h-10 w-10 items-center justify-center rounded-2xl bg-surface-container-low text-on-surface ring-1 ring-outline-variant/50 transition hover:ring-primary/50">
        <svg viewBox="0 0 24 24" class="h-[22px] w-[22px]" fill="currentColor" aria-hidden="true"><path d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.43 3.14 7.17.16.14.26.35.27.57l.05 1.78c.02.57.6.94 1.12.71l1.98-.87c.17-.07.36-.09.53-.04.91.25 1.87.38 2.91.38 5.64 0 10-4.13 10-9.7S17.64 2 12 2zm6.01 7.46-2.94 4.66c-.47.74-1.47.93-2.17.4l-2.34-1.75a.6.6 0 0 0-.72 0l-3.16 2.4c-.42.32-.97-.19-.69-.64l2.94-4.66c.47-.74 1.47-.93 2.17-.4l2.34 1.75c.21.16.5.16.72 0l3.16-2.4c.42-.32.97.19.69.64z"/></svg>
    </a>
@else
    <div class="relative" @click.outside="open = false" @keydown.escape.window="open = false"
         x-data="{ open: false, unread: {{ $unreadNow }}, chats: [], loaded: false,
                   async count() { if (document.hidden) return; try { this.unread = (await gql('{ unreadMessages }', {}, { quiet: true })).unreadMessages; } catch (e) {} },
                   async load() { try { const d = await gql('{ conversations { id title group preview at unread } }', {}, { quiet: true }); this.chats = d.conversations.slice().sort((a, b) => new Date(b.at) - new Date(a.at)).slice(0, 6); this.loaded = true; } catch (e) { this.loaded = true; } },
                   ago(t) { const m = Math.round((Date.now() - new Date(t)) / 60000); return m < 1 ? 'now' : m < 60 ? m + ' min' : m < 1440 ? Math.round(m / 60) + ' h' : new Date(t).toLocaleDateString(undefined, { month: 'short', day: 'numeric' }); } }"
         x-init="setInterval(() => { count(); if (open) load(); }, 15000)">
        <button type="button" @click="open = ! open; if (open) { load(); count(); }" :aria-expanded="open" aria-haspopup="true"
                :aria-label="unread > 0 ? 'Messages, ' + unread + ' unread' : 'Messages'" class="relative flex h-10 w-10 items-center justify-center rounded-2xl bg-surface-container-low text-on-surface ring-1 ring-outline-variant/50 transition hover:ring-primary/50">
            <svg viewBox="0 0 24 24" class="h-[22px] w-[22px]" fill="currentColor" aria-hidden="true"><path d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.43 3.14 7.17.16.14.26.35.27.57l.05 1.78c.02.57.6.94 1.12.71l1.98-.87c.17-.07.36-.09.53-.04.91.25 1.87.38 2.91.38 5.64 0 10-4.13 10-9.7S17.64 2 12 2zm6.01 7.46-2.94 4.66c-.47.74-1.47.93-2.17.4l-2.34-1.75a.6.6 0 0 0-.72 0l-3.16 2.4c-.42.32-.97-.19-.69-.64l2.94-4.66c.47-.74 1.47-.93 2.17-.4l2.34 1.75c.21.16.5.16.72 0l3.16-2.4c.42-.32.97.19.69.64z"/></svg>
            <span x-show="unread > 0" x-cloak x-text="unread > 99 ? '99+' : unread" class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-error px-1 font-label-sm text-[10px] font-bold text-on-error"></span>
        </button>

        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-[22rem] max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-xl bg-surface-container-lowest shadow-xl ring-1 ring-outline-variant/40" role="region" aria-label="Messages">
            <div class="flex items-center justify-between border-b border-outline-variant/40 px-space-md py-space-sm">
                <h2 class="font-heading text-[15px] font-semibold text-on-surface">Messages</h2>
                <a href="{{ route('chat.index') }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">New message</a>
            </div>

            <a href="{{ route('notices.index') }}" class="flex items-center gap-space-sm border-b border-outline-variant/40 px-space-md py-space-sm transition-colors hover:bg-surface-container-low">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">campaign</span></span>
                    <span class="min-w-0 flex-1"><span class="block font-body-md text-body-md font-semibold text-on-surface">Announcements</span><span class="block truncate font-body-sm text-body-sm text-secondary">{{ $noticeCount ? $noticeCount.' current · '.$noticeLatest : 'Nothing new from the coordinator' }}</span></span>
                </a>
            <ul class="max-h-[26rem] divide-y divide-outline-variant/40 overflow-y-auto">
                <template x-for="c in chats" :key="c.id">
                    <li>
                        <a :href="'{{ route('chat.index') }}?c=' + c.id" @click="if (! $event.ctrlKey && ! $event.metaKey && ! $event.shiftKey) { $event.preventDefault(); open = false; $dispatch('open-chat', c); c.unread = 0; count(); }" class="flex items-center gap-space-sm px-space-md py-space-sm transition-colors hover:bg-surface-container-low" :class="c.unread ? 'bg-primary-fixed/20' : ''">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md font-semibold text-on-primary">
                                <span class="material-symbols-outlined text-[20px]" x-show="c.group">groups</span>
                                <span x-show="! c.group" x-text="c.title.charAt(0).toUpperCase()"></span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-space-xs"><span class="truncate font-body-md text-body-md text-on-surface" :class="c.unread ? 'font-bold' : 'font-semibold'" x-text="c.title"></span><span class="shrink-0 font-label-sm text-label-sm text-outline" x-text="ago(c.at)"></span></span>
                                <span class="flex items-center justify-between gap-space-xs"><span class="truncate font-body-sm text-body-sm" :class="c.unread ? 'font-semibold text-on-surface' : 'text-secondary'" x-text="c.preview || 'No messages yet'"></span>
                                    <span x-show="c.unread" class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-primary px-1.5 font-label-sm text-[11px] font-bold text-on-primary" x-text="c.unread"></span></span>
                            </span>
                        </a>
                    </li>
                </template>
                <li x-show="loaded && chats.length === 0" class="px-space-md py-space-lg text-center font-body-md text-body-md text-secondary">
                    <span class="material-symbols-outlined text-[28px] text-outline">forum</span>
                    <span class="mt-1 block">No chats yet. Your team chat appears once you join a team or get an adviser.</span>
                </li>
                <li x-show="! loaded" class="px-space-md py-space-lg text-center font-body-sm text-body-sm text-outline">Loading…</li>
            </ul>

            <a href="{{ route('chat.index') }}" class="block border-t border-outline-variant/40 px-space-md py-space-sm text-center font-label-md text-label-md font-semibold text-primary hover:bg-surface-container-low">Open messages</a>
        </div>
    </div>
@endif
