@php
    $user = auth()->user();
    $initial = [
        'unread' => $user->unreadNotifications()->count(),
        'items' => $user->notifications()->limit(8)->get()->map(fn ($n) => \App\Http\Controllers\NotificationController::present($n))->all(),
    ];
@endphp

{{-- The bell: unread count, a short list, and a page for the rest. Polls quietly while the tab is open. --}}
<div class="relative" @click.outside="open = false" @keydown.escape.window="open = false"
     x-data="{ open: false, unread: {{ $initial['unread'] }}, items: @js($initial['items']), busy: false,
               async refresh() { if (document.hidden) return; try { const r = await fetch('{{ route('notifications.feed') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }); if (r.ok) { const d = await r.json(); this.unread = d.unread; this.items = d.items; } } catch (e) {} },
               async readAll() { this.busy = true; try { const t = document.querySelector('meta[name=csrf-token]')?.content ?? ''; const r = await fetch('{{ route('notifications.read-all') }}', { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': t }, credentials: 'same-origin' }); if (r.ok) { this.unread = 0; this.items = this.items.map(i => ({ ...i, read: true })); } } catch (e) {} this.busy = false; } }"
     x-init="setInterval(() => refresh(), 30000)">
    <button type="button" @click="open = ! open; if (open) refresh()" :aria-expanded="open" aria-haspopup="true"
            :aria-label="unread > 0 ? 'Notifications, ' + unread + ' unread' : 'Notifications'" class="relative flex h-10 w-10 items-center justify-center rounded-2xl bg-surface-container-low text-on-surface ring-1 ring-outline-variant/50 transition hover:ring-primary/50">
        <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1">notifications</span>
        <span x-show="unread > 0" x-cloak x-text="unread > 99 ? '99+' : unread" class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-error px-1 font-label-sm text-[10px] font-bold text-on-error"></span>
    </button>

    <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-[22rem] max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-xl bg-surface-container-lowest shadow-xl ring-1 ring-outline-variant/40" role="region" aria-label="Notifications">
        <div class="flex items-center justify-between border-b border-outline-variant/40 px-space-md py-space-sm">
            <h2 class="font-heading text-[15px] font-semibold text-on-surface">Notifications</h2>
            <button type="button" x-show="unread > 0" @click="readAll()" :disabled="busy" class="font-label-md text-label-md font-semibold text-primary hover:underline">Mark all as read</button>
        </div>

        <ul class="max-h-[26rem] divide-y divide-outline-variant/40 overflow-y-auto">
            <template x-for="n in items" :key="n.id">
                <li>
                    <a :href="n.href" data-no-loader class="flex gap-space-sm px-space-md py-space-sm transition-colors hover:bg-surface-container-low" :class="n.read ? '' : 'bg-primary-fixed/20'">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="n.read ? 'bg-surface-container text-secondary' : 'bg-primary-fixed text-primary'"><span class="material-symbols-outlined text-[18px]" x-text="n.icon"></span></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-body-md text-body-md text-on-surface" :class="n.read ? '' : 'font-semibold'" x-text="n.title"></span>
                            <span class="block font-body-sm text-body-sm text-secondary" x-text="n.body"></span>
                            <span class="mt-0.5 block font-label-sm text-label-sm text-outline" x-text="n.when"></span>
                        </span>
                        <span x-show="! n.read" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-primary" aria-label="Unread"></span>
                    </a>
                </li>
            </template>
            <li x-show="items.length === 0" class="px-space-md py-space-lg text-center font-body-md text-body-md text-secondary">
                <span class="material-symbols-outlined text-[28px] text-outline">notifications_off</span>
                <span class="mt-1 block">You are all caught up.</span>
            </li>
        </ul>

        <a href="{{ route('notifications.index') }}" class="block border-t border-outline-variant/40 px-space-md py-space-sm text-center font-label-md text-label-md font-semibold text-primary hover:bg-surface-container-low">See all notifications</a>
    </div>
</div>
