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

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg" x-data="liveLogs('{{ route('super-admin.logs.feed') }}')" x-init="start()">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Logs</h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Requests and errors from this server, as they happen. Passwords, tokens and query strings are never shown. The log starts over when the server restarts. Times are {{ $timezone }}.</p>

        <div class="mt-space-lg overflow-hidden rounded-2xl bg-board text-on-board">
            <div class="flex flex-col gap-space-sm p-space-md lg:flex-row lg:items-center">
                <div class="grid grid-cols-4 gap-1" role="group" aria-label="Show">
                    @foreach (['all' => 'All', 'error' => 'Errors', 'warning' => 'Warnings', 'request' => 'Requests'] as $value => $label)
                        <button type="button" @click="filter = '{{ $value }}'; restart()" :aria-pressed="filter === '{{ $value }}'" class="rounded-t-lg rounded-b-[4px] px-space-sm py-2 font-label-md text-label-md font-medium focus-visible:outline-2 focus-visible:outline-white sm:px-space-md" :class="filter === '{{ $value }}' ? 'bg-on-board text-board' : 'bg-board-seat/60 hover:bg-board-seat'">{{ $label }}</button>
                    @endforeach
                </div>
                <label class="flex-1"><span class="sr-only">Search logs</span><input type="search" x-model.debounce.400ms="q" @input.debounce.400ms="restart()" placeholder="Search logs" maxlength="100" class="w-full rounded-lg border-0 bg-board-seat/60 px-space-md py-2 font-body-md text-body-md text-white placeholder:text-on-board-muted focus:outline-none focus:ring-2 focus:ring-white"></label>
                <div class="flex flex-wrap gap-1 font-label-md text-label-md font-medium">
                    <button type="button" @click="toggle()" :aria-pressed="live" class="flex items-center gap-space-sm rounded-lg px-space-sm py-2 hover:bg-board-seat">
                        <span class="h-2 w-2 rounded-full" :class="live ? 'animate-pulse bg-emerald-300' : 'bg-board-line'"></span>
                        <span x-text="live ? 'Live tail' : 'Paused'">Live tail</span>
                    </button>
                    <button type="button" @click="wrap = ! wrap" :aria-pressed="wrap" class="rounded-lg px-space-sm py-2 hover:bg-board-seat" :class="wrap && 'bg-board-seat'">Wrap lines</button>
                    <button type="button" @click="clear()" class="rounded-lg px-space-sm py-2 hover:bg-board-seat">Clear</button>
                </div>
            </div>
            <div x-ref="box" @scroll.passive="onScroll()" class="h-[62vh] overflow-auto border-t border-board-seat px-space-sm py-space-sm font-mono text-[12.5px] leading-[1.55]" role="log" aria-live="off" aria-label="Application log">
                <template x-for="(e, i) in entries" :key="e.date + e.time + i">
                    <div>
                        <button type="button" @click="open = (open === i ? null : i)" class="flex w-full items-start gap-3 rounded px-1 py-0.5 text-left hover:bg-board-seat/40" :aria-expanded="open === i">
                            <span class="shrink-0 text-on-board-muted" x-text="e.time"></span>
                            <span class="w-[4.5rem] shrink-0 rounded px-1.5 text-center text-[10.5px] font-semibold" :class="badge(e)" x-text="e.level"></span>
                            <span class="min-w-0 flex-1" :class="[tone(e), wrap ? 'whitespace-pre-wrap break-all' : 'truncate']" x-text="e.message"></span>
                        </button>
                        <pre x-show="open === i && e.detail" x-cloak class="mb-1 overflow-x-auto whitespace-pre-wrap break-all rounded bg-black/30 p-2 text-[11.5px] text-slate-400" x-text="e.detail"></pre>
                    </div>
                </template>
                <p x-show="! entries.length && ! error" x-cloak class="px-1 py-space-lg text-center text-on-board-muted">Nothing logged yet. New requests appear here by themselves.</p>
                <p x-show="error" x-cloak class="px-1 py-space-sm text-rose-300" x-text="error"></p>
            </div>
            <div class="flex items-center justify-between border-t border-board-seat px-space-md py-space-sm font-body-sm text-body-sm text-on-board-muted">
                <span><span x-text="entries.length"></span> lines<span x-show="updated" x-cloak>, updated <span x-text="updated"></span></span></span>
                <span x-show="! stick" x-cloak><button type="button" class="text-sky-300 hover:underline" @click="stick = true; $refs.box.scrollTop = $refs.box.scrollHeight">Jump to latest</button></span>
            </div>
        </div>
    </div>
</x-app-layout>
