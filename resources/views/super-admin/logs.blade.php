<x-app-layout>
    <x-slot name="title">Logs</x-slot>

    <script>
        window.liveLogs = (feedUrl) => ({
            entries: [], offset: null, live: true, filter: 'all', q: '', wrap: false, open: null, timer: null, busy: false, error: '', updated: '', stick: true,
            start() {
                this.pull();
                document.addEventListener('visibilitychange', () => { if (! document.hidden && this.live) this.pull(); });
            },
            restart() { this.entries = []; this.offset = null; this.open = null; this.pull(); },
            toggle() { this.live = ! this.live; if (this.live) this.pull(); else clearTimeout(this.timer); },
            clear() { this.entries = []; this.open = null; },
            async pull() {
                clearTimeout(this.timer);
                if (this.busy) return;
                this.busy = true;
                try {
                    const params = new URLSearchParams({ filter: this.filter, q: this.q });
                    if (this.offset !== null) params.set('offset', this.offset);
                    const response = await fetch(feedUrl + '?' + params, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                    if (! response.ok) throw new Error(response.status === 429 ? 'Too many requests. Pausing for a moment.' : 'The log feed returned ' + response.status + '.');
                    const data = await response.json();
                    this.entries = (this.offset === null || data.reset) ? data.entries : this.entries.concat(data.entries).slice(-1000);
                    this.offset = data.offset;
                    this.error = '';
                    this.updated = new Date().toLocaleTimeString();
                    this.$nextTick(() => { if (this.stick) this.$refs.box.scrollTop = this.$refs.box.scrollHeight; });
                } catch (e) {
                    this.error = e.message || 'Could not read the log.';
                } finally {
                    this.busy = false;
                    if (this.live) this.timer = setTimeout(() => this.pull(), this.error ? 5000 : 2000);
                }
            },
            onScroll() { const b = this.$refs.box; this.stick = b.scrollTop + b.clientHeight >= b.scrollHeight - 24; },
            badge(e) { return { ERROR: 'bg-rose-500/20 text-rose-300', CRITICAL: 'bg-rose-500/20 text-rose-300', ALERT: 'bg-rose-500/20 text-rose-300', EMERGENCY: 'bg-rose-500/20 text-rose-300', WARNING: 'bg-amber-500/20 text-amber-300' }[e.level] || 'bg-slate-500/20 text-slate-300'; },
            tone(e) { return e.level === 'ERROR' || e.level === 'CRITICAL' ? 'text-rose-200' : (e.level === 'WARNING' ? 'text-amber-200' : 'text-slate-200'); },
        });
    </script>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="liveLogs('{{ route('super-admin.logs.feed') }}')" x-init="start()">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Live <span class="text-primary">logs</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Requests and errors from this server, as they happen. Query strings, tokens and passwords are never shown. The file is capped in size, and it restarts when the server restarts. Times are {{ $timezone }}.</p>

        <div class="mt-space-lg flex flex-wrap items-center gap-space-sm">
            <label class="sr-only" for="log-filter">Show</label>
            <select id="log-filter" x-model="filter" @change="restart()" class="rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                <option value="all">All logs</option>
                <option value="error">Errors</option>
                <option value="warning">Warnings</option>
                <option value="request">Requests</option>
            </select>

            <div class="relative min-w-64 flex-1">
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-outline">search</span>
                <label class="sr-only" for="log-search">Search logs</label>
                <input id="log-search" type="search" x-model.debounce.400ms="q" @input.debounce.400ms="restart()" placeholder="Search logs" maxlength="100" class="w-full rounded-lg border-0 bg-surface-container-low py-space-xs pl-10 pr-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
            </div>

            <button type="button" @click="toggle()" :aria-pressed="live" class="inline-flex items-center gap-2 rounded-lg px-space-md py-space-xs font-label-md text-label-md font-semibold" :class="live ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-container-low text-on-surface'">
                <span class="h-2 w-2 rounded-full" :class="live ? 'animate-pulse bg-emerald-500' : 'bg-outline'"></span>
                <span x-text="live ? 'Live tail' : 'Paused'"></span>
            </button>
            <button type="button" @click="wrap = ! wrap" :aria-pressed="wrap" class="rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface">Wrap lines</button>
            <button type="button" @click="clear()" class="rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface">Clear</button>
        </div>

        <div class="mt-space-sm overflow-hidden rounded-xl bg-[#0d1117] ring-1 ring-black/10">
            <div x-ref="box" @scroll.passive="onScroll()" class="h-[62vh] overflow-auto px-space-sm py-space-xs font-mono text-[12.5px] leading-[1.55]" role="log" aria-live="off" aria-label="Application log">
                <template x-for="(e, i) in entries" :key="e.date + e.time + i">
                    <div>
                        <button type="button" @click="open = (open === i ? null : i)" class="flex w-full items-start gap-3 rounded px-1 py-0.5 text-left hover:bg-white/5" :aria-expanded="open === i">
                            <span class="shrink-0 text-slate-500" x-text="e.time"></span>
                            <span class="w-[4.5rem] shrink-0 rounded px-1.5 text-center text-[10.5px] font-semibold uppercase tracking-wide" :class="badge(e)" x-text="e.level"></span>
                            <span class="min-w-0 flex-1" :class="[tone(e), wrap ? 'whitespace-pre-wrap break-all' : 'truncate']" x-text="e.message"></span>
                        </button>
                        <pre x-show="open === i && e.detail" x-cloak class="mb-1 ml-[7.5rem] overflow-x-auto whitespace-pre-wrap break-all rounded bg-black/30 p-2 text-[11.5px] text-slate-400" x-text="e.detail"></pre>
                    </div>
                </template>
                <p x-show="! entries.length && ! error" x-cloak class="px-1 py-space-lg text-center text-slate-500">Nothing logged yet. New requests appear here by themselves.</p>
                <p x-show="error" x-cloak class="px-1 py-space-sm text-rose-300" x-text="error"></p>
            </div>
            <div class="flex items-center justify-between border-t border-white/10 px-space-sm py-1.5 font-label-sm text-label-sm text-slate-500">
                <span><span x-text="entries.length"></span> lines<span x-show="updated" x-cloak> &middot; updated <span x-text="updated"></span></span></span>
                <span x-show="! stick" x-cloak><button type="button" class="text-sky-300 hover:underline" @click="stick = true; $refs.box.scrollTop = $refs.box.scrollHeight">Jump to latest</button></span>
            </div>
        </div>
    </div>
</x-app-layout>
