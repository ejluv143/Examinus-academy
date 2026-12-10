{{-- The coordinator's defense card, opened from the calendar: on an empty slot or a dragged team it schedules a new defense,
     on an existing defense it edits it (time, venue, kind, team, panel) or archives it.
     One panel picker: search, tick people, star the chair. Availability for the chosen time comes from panels.availability. --}}
@php
    $reopen = $errors->has('panel') && old('venue');
    $seed = [
        'open' => (bool) $reopen,
        'at' => old('scheduled_at', ''),
        'kind' => old('kind', array_key_first($kinds)),
        'venue' => old('venue', ''),
        'team' => old('team_id') ? (int) old('team_id') : null,
        'teams' => $teams->values()->all(),
        'kindKeys' => array_keys($kinds),
        'chair' => old('chair') ? (int) old('chair') : null,
        'members' => array_map('intval', array_filter((array) old('members', []))),
        'minutes' => $minutes,
        'url' => route('panels.availability'),
        'csrf' => csrf_token(),
        'need' => \App\Services\PanelService::MIN_MEMBERS,
        'max' => \App\Services\PanelService::MAX_PANEL,
    ];
@endphp

<div x-data="defenseComposer(@js($seed))" x-init="init()" @open-composer.window="show($event.detail)" @keydown.escape.window="close()" @resize.window="place()">
    <div x-show="open" x-cloak class="fixed inset-0 z-[75]"  @click="close()"></div>
    <form x-show="open" x-cloak x-ref="card" x-transition.opacity.duration.100ms method="POST" action="{{ route('panels.store') }}" @submit="submit($event)" role="dialog" :aria-label="edit ? 'Edit defense' : 'New defense'" :style="`left:${left}px; top:${top}px`" class="fixed z-[80] flex max-h-[calc(100dvh-1rem)] w-[26rem] max-w-[calc(100vw-1rem)] flex-col overflow-hidden rounded-[28px] bg-surface-container-lowest shadow-2xl ring-1 ring-outline-variant/30">
        @csrf
        <input type="hidden" name="return" value="schedule">
        <input type="hidden" name="chair" :value="chair ?? ''">
        <template x-for="id in members" :key="id"><input type="hidden" name="members[]" :value="id"></template>
        <input type="hidden" name="kind" :value="kind">

        {{-- The time is the hero of the card: tap it to change it. --}}
        <header class="relative shrink-0 overflow-hidden bg-gradient-to-br from-primary via-primary to-primary-container px-space-md pb-space-md pt-space-sm text-on-primary">
            <div class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative flex items-center justify-between">
                <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 font-label-sm text-label-sm font-semibold uppercase tracking-wider" x-text="edit ? 'Edit defense' : 'New defense'"></span>
                <button type="button" @click="close()" class="rounded-full p-1.5 text-on-primary/80 transition hover:bg-white/15 hover:text-on-primary" aria-label="Close"><span class="material-symbols-outlined text-[20px]">close</span></button>
            </div>
            <div class="relative mt-space-sm">
                <div class="font-heading text-[28px] font-semibold leading-tight tracking-tight" x-text="dayLabel()"></div>
                <div class="mt-0.5 flex items-center gap-2 font-body-md text-body-md text-on-primary/90">
                    <span class="material-symbols-outlined text-[18px]">schedule</span><span x-text="rangeLabel()"></span>
                    <span class="rounded-full bg-white/15 px-2 py-0.5 font-label-sm text-label-sm font-semibold">{{ $minutes }} min</span>
                    <span class="ml-auto inline-flex items-center gap-1 font-label-sm text-label-sm text-on-primary/70"><span class="material-symbols-outlined text-[16px]">edit_calendar</span>Change</span>
                </div>
                <input type="datetime-local" name="scheduled_at" x-model="at" @change="load()" @click="$el.showPicker?.()" required min="{{ now()->format('Y-m-d\TH:i') }}" aria-label="Date and time" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
            </div>
        </header>

        <div class="min-h-0 flex-1 space-y-space-md overflow-y-auto p-space-md">
            <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
            @if ($errors->any())<div role="alert" class="rounded-2xl bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

            {{-- Team --}}
            <div>
                <div class="mb-1 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Team</div>
                <div class="flex items-center gap-space-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl font-heading text-[18px] font-semibold transition-colors" :class="teamName() ? 'bg-primary text-on-primary' : 'bg-surface-container text-outline'" x-text="teamName() ? initial(teamName()) : '?'"></span>
                    <p x-show="edit && edit.teamLabel" class="min-w-0 flex-1 truncate font-title-md text-[18px] font-semibold text-on-surface" x-text="edit?.teamLabel"></p>
                    <div x-show="!(edit && edit.teamLabel)" class="relative min-w-0 flex-1">
                        <select name="team_id" x-model.number="team" @change="pickKind()" aria-label="Team" class="w-full rounded-2xl border-0 bg-surface-container-low px-space-md py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline transition focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary appearance-none pr-10">
                            <option value="">No team yet, assign later</option>
                            <template x-for="t in teamOptions()" :key="t.id"><option :value="t.id" :selected="t.id === team" x-text="'Team ' + t.alias + (t.project ? ' · ' + t.project : '')"></option></template>
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[20px] text-secondary">unfold_more</span>
                    </div>
                </div>
            </div>

            {{-- Kind --}}
            <div class="flex flex-wrap gap-1 rounded-2xl bg-surface-container p-1" role="radiogroup" aria-label="Kind">
                @foreach ($kinds as $k => $label)
                    <button type="button" role="radio" :aria-checked="kind === '{{ $k }}'" x-show="!track || track === '{{ str_starts_with($k, \App\Models\Defense::SYSTEM) ? 'system' : 'capstone' }}'" @click="if (!(edit && edit.locked)) kind = '{{ $k }}'" :disabled="edit && edit.locked" class="flex-1 rounded-xl px-3 py-1.5 font-label-md text-label-md transition" :class="kind === '{{ $k }}' ? 'bg-surface-container-lowest font-semibold text-primary shadow-sm' : 'text-secondary hover:text-on-surface'">{{ $label }}</button>
                @endforeach
            </div>

            {{-- Venue --}}
            <div>
                <div class="mb-1 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Venue</div>
                <div class="relative">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-secondary">location_on</span>
                    <input name="venue" x-model="venue" @input.debounce.400ms="load()" required maxlength="120" list="venue-options" placeholder="Conference Hall A" aria-label="Venue" class="w-full rounded-2xl border-0 bg-surface-container-low px-space-md py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline transition focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary pl-11">
                </div>
                <datalist id="venue-options">@foreach ($venues as $v)<option value="{{ $v }}">@endforeach</datalist>
                <span x-show="venueBusy" x-cloak class="mt-1 flex items-center gap-1 pl-1 font-body-sm text-body-sm text-amber-800"><span class="material-symbols-outlined text-[16px]">warning</span><span x-text="'Also used then: ' + venueBusy + '. You can still save.'"></span></span>
            </div>

            {{-- Panel: a summary with faces; it opens into the picker --}}
            <div class="overflow-hidden rounded-2xl bg-surface-container-low">
                <button type="button" @click="panelOpen = !panelOpen" :aria-expanded="panelOpen" class="flex w-full items-center gap-space-sm px-space-md py-2.5 text-left transition hover:bg-surface-container">
                    <span class="flex -space-x-2">
                        <template x-for="p in pickedPeople().slice(0, 4)" :key="p.id"><span class="flex h-8 w-8 items-center justify-center rounded-full font-label-sm text-label-sm font-bold ring-2 ring-surface-container-low" :class="p.id === chair ? 'bg-primary text-on-primary' : 'bg-primary-fixed text-primary'" :title="p.name" x-text="initial(p.name)"></span></template>
                        <span x-show="pickedPeople().length === 0" class="flex h-8 w-8 items-center justify-center rounded-full border border-dashed border-outline text-outline"><span class="material-symbols-outlined text-[18px]">add</span></span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-label-md text-label-md font-semibold text-on-surface" x-text="panelSummary()"></span>
                        <span class="flex items-center gap-1.5 font-body-sm text-body-sm" :class="ready() ? 'text-emerald-700' : 'text-amber-800'"><span class="h-1.5 w-1.5 rounded-full" :class="ready() ? 'bg-emerald-500' : 'bg-amber-500'"></span><span x-text="ready() ? 'Panel complete' : 'Needs a chair and ' + need + ' members. Can be finished later.'"></span></span>
                    </span>
                    <span class="material-symbols-outlined text-[20px] text-secondary" x-text="panelOpen ? 'expand_less' : 'expand_more'"></span>
                </button>
                <div x-show="panelOpen" x-cloak class="border-t border-outline-variant/30 p-space-sm">
                    <input type="search" x-model="q" placeholder="Search faculty" aria-label="Search faculty" class="w-full rounded-2xl border-0 bg-surface-container-low px-space-md py-2.5 font-body-md text-body-md text-on-surface placeholder:text-outline transition focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary !bg-surface-container-lowest !py-2">
                    <p x-show="!at" class="mt-1 pl-1 font-body-sm text-body-sm text-secondary">Pick a time to see who is free.</p>
                    <ul x-show="at" class="mt-1 max-h-40 overflow-y-auto">
                        <template x-for="p in shown()" :key="p.id">
                            <li class="flex items-center gap-space-sm rounded-xl px-space-xs py-1.5 transition hover:bg-surface-container-lowest" :class="p.busy && !isPicked(p.id) ? 'opacity-60' : ''">
                                <input type="checkbox" :id="'p' + p.id" :checked="isPicked(p.id)" :disabled="p.busy && !isPicked(p.id)" @change="toggle(p.id)" class="h-4 w-4 rounded-full border-outline text-primary focus:ring-primary">
                                <label :for="'p' + p.id" class="min-w-0 flex-1" :class="p.busy && !isPicked(p.id) ? 'cursor-not-allowed' : 'cursor-pointer'">
                                    <span class="block truncate font-label-md text-label-md font-medium text-on-surface" x-text="p.name"></span>
                                    <span class="block truncate font-body-sm text-body-sm" :class="p.busy ? 'text-amber-800' : 'text-secondary'" x-text="p.busy ? 'Busy: ' + p.busy : p.load + (p.load === 1 ? ' panel' : ' panels') + ' this term'"></span>
                                </label>
                                <button type="button" x-show="isPicked(p.id)" @click="setChair(p.id)" :aria-pressed="chair === p.id" :title="chair === p.id ? 'Chair' : 'Make chair'" class="flex items-center gap-1 rounded-full px-2 py-1 font-label-sm text-label-sm font-semibold transition-colors" :class="chair === p.id ? 'bg-primary text-on-primary' : 'text-secondary ring-1 ring-outline-variant hover:bg-surface-container'">
                                    <span class="material-symbols-outlined text-[16px]" :style="chair === p.id ? 'font-variation-settings: \'FILL\' 1' : ''">star</span><span x-text="chair === p.id ? 'Chair' : 'Make chair'"></span>
                                </button>
                            </li>
                        </template>
                        <li x-show="loading" class="px-space-xs py-space-sm font-body-sm text-body-sm text-secondary">Checking who is free…</li>
                        <li x-show="!loading && shown().length === 0" class="px-space-xs py-space-sm font-body-sm text-body-sm text-secondary">No faculty match.</li>
                    </ul>
                </div>
            </div>
        </div>

        <footer class="flex shrink-0 items-center justify-between gap-space-sm border-t border-outline-variant/30 bg-surface-container-lowest px-space-md py-space-sm">
            <button type="button" x-show="edit" x-cloak @click="archive()" class="inline-flex items-center gap-1 rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-error transition hover:bg-error-container/50" title="Keeps its panel and scores, and the team can be scheduled again"><span class="material-symbols-outlined text-[18px]">inventory_2</span><span x-text="archiving ? 'Confirm archive' : 'Archive'"></span></button>
            <span x-show="!edit"></span>
            <button class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-primary to-primary-container px-space-lg py-2.5 font-label-md text-label-md font-semibold text-on-primary shadow-md transition hover:shadow-lg disabled:opacity-50" :disabled="saving"><span class="material-symbols-outlined text-[18px]">check</span><span x-text="edit ? 'Save changes' : 'Schedule'"></span></button>
        </footer>
    </form>
</div>

<script>
    window.defenseComposer = (seed) => ({
            ...seed, q: '', people: [], venueBusy: null, loading: false, timer: null, left: 16, top: 16, anchor: null, panelOpen: false, track: null, edit: null, error: '', saving: false, archiving: false,
            init() { this.$watch('panelOpen', () => this.$nextTick(() => this.place())); if (this.open && this.at) { this.open = true; this.load(); this.$nextTick(() => this.place()); } },
            /** Open next to where the coordinator clicked (or centred when opened from the Create button). */
            show(d) {
                this.error = ''; this.archiving = false; this.q = '';
                this.edit = d.edit ?? null;
                if (this.edit) {
                    this.track = this.trackOf(this.edit.kind);
                    Object.assign(this, { at: this.edit.at, team: this.edit.team, kind: this.edit.kind, venue: this.edit.venue ?? '', chair: this.edit.chair, members: [...this.edit.members], panelOpen: true });
                } else {
                    this.track = d.track || null;
                    Object.assign(this, { at: d.at || '', team: d.team || null, venue: this.venue, chair: null, members: [], panelOpen: false });
                    this.pickKind();
                }
                this.anchor = d.x === undefined ? null : { x: d.x, y: d.y };
                this.open = true;
                this.load();
                this.$nextTick(() => this.place());
            },
            /** A team that already has a proposal hearing gets the next kind it lacks. */
            /** Teams that can still take this kind of defense; an existing slot only offers teams without one of its kind. */
            teamOptions() {
                if (this.edit) return this.teams.filter((t) => !t.done.includes(this.edit.kind));
                if (!this.track) return this.teams;
                const wanted = this.kindKeys.filter((k) => this.trackOf(k) === this.track);
                return this.teams.filter((t) => wanted.some((k) => !t.done.includes(k)));
            },
            trackOf(kind) { return kind.startsWith('system_') ? 'system' : 'capstone'; },
            async submit(ev) {
                if (!this.edit) return;
                ev.preventDefault();
                this.saving = true; this.error = '';
                try {
                    const res = await fetch(this.edit.url, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf }, body: JSON.stringify({ kind: this.kind, scheduled_at: this.at, venue: this.venue, team_id: this.team || null, chair: this.chair, members: this.members }) });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) { this.error = data.message || Object.values(data.errors || {})[0]?.[0] || 'The defense could not be saved.'; return; }
                    window.location.reload();
                } finally { this.saving = false; }
            },
            /** Two clicks: the first asks, the second archives (a real form post, so the page comes back with its message). */
            archive() {
                if (!this.archiving) { this.archiving = true; return; }
                const f = document.createElement('form');
                f.method = 'POST'; f.action = this.edit.archive;
                for (const [k, v] of [['_token', this.csrf], ['_method', 'DELETE']]) { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.append(i); }
                document.body.append(f); f.submit();
            },
            pickKind() {
                const t = this.teams.find((x) => x.id === this.team);
                const pool = this.kindKeys.filter((k) => !this.track || this.trackOf(k) === this.track);
                if (!this.edit) this.kind = (t ? pool.find((k) => !t.done.includes(k)) : null) ?? pool[0] ?? this.kind;
            },
            dayLabel() { return this.at ? new Date(this.at).toLocaleDateString(undefined, { weekday: 'long', month: 'short', day: 'numeric' }) : 'Pick a time'; },
            rangeLabel() {
                if (!this.at) return 'Tap to choose a date and time';
                const s = new Date(this.at), e = new Date(s.getTime() + this.minutes * 60000), f = (d) => d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
                return f(s) + ' – ' + f(e);
            },
            initial(name) { return (name || '?').replace(/^(Team|Dr\.|Prof\.)\s+/i, '').trim().charAt(0).toUpperCase(); },
            teamName() { const t = this.teams.find((x) => x.id === this.team); return this.edit?.teamLabel ?? (t ? 'Team ' + t.alias : null); },
            pickedPeople() { return [this.chair, ...this.members].filter(Boolean).map((id) => ({ id, name: this.people.find((p) => p.id === id)?.name ?? '?' })); },
            panelSummary() {
                if (!this.chair && this.members.length === 0) return 'Add panel';
                const name = (id) => this.people.find((p) => p.id === id)?.name ?? 'Someone';
                const rest = this.members.length;
                return (this.chair ? 'Chair: ' + name(this.chair) : 'No chair yet') + (rest ? ' · ' + rest + (rest === 1 ? ' member' : ' members') : '');
            },
            close() {
                if (! this.open) return;
                this.open = false;
                window.__defenseCal?.getEventById('draft')?.remove();
            },
            place() {
                const card = this.$refs.card;
                if (! card || ! this.open) return;
                const w = card.offsetWidth, h = card.offsetHeight, m = 8;
                const x = this.anchor ? this.anchor.x + 16 : (window.innerWidth - w) / 2;
                const y = this.anchor ? this.anchor.y - 48 : Math.max(m, (window.innerHeight - h) / 3);
                // Prefer the right of the click; flip to the left when there is no room.
                this.left = Math.max(m, x + w > window.innerWidth - m ? (this.anchor ? this.anchor.x - w - 16 : x) : x);
                this.top = Math.max(m, Math.min(y, window.innerHeight - h - m));
            },
            summary() {
                if (!this.at) return 'Choose a time.';
                const d = new Date(this.at);
                return d.toLocaleString(undefined, { weekday: 'long', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }) + ' · ' + this.minutes + ' minutes';
            },
            async load() {
                if (!this.at) return;
                this.loading = true;
                try {
                    const res = await fetch(this.url + '?' + new URLSearchParams({ at: this.at, venue: this.venue, ...(this.edit ? { ignore: this.edit.id } : {}) }), { headers: { Accept: 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        this.people = data.people;
                        this.venueBusy = data.venueBusy;
                        this.$nextTick(() => this.place());
                        // Someone already ticked who is now busy at the new time drops out of the panel.
                        const busy = new Set(data.people.filter((p) => p.busy).map((p) => p.id));
                        this.members = this.members.filter((id) => !busy.has(id));
                        if (this.chair && busy.has(this.chair)) this.chair = null;
                    }
                } finally { this.loading = false; }
            },
            shown() { const q = this.q.trim().toLowerCase(); return this.people.filter((p) => p.name.toLowerCase().includes(q)); },
            isPicked(id) { return this.chair === id || this.members.includes(id); },
            count() { return this.members.length + (this.chair ? 1 : 0); },
            ready() { return this.chair !== null && this.members.length >= this.need; },
            toggle(id) {
                if (this.isPicked(id)) { this.members = this.members.filter((m) => m !== id); if (this.chair === id) this.chair = null; return; }
                if (this.count() >= this.max) return;
                this.members.push(id);
            },
            setChair(id) {
                if (this.chair === id) { this.chair = null; this.members.push(id); return; }
                this.members = this.members.filter((m) => m !== id);
                if (this.chair) this.members.push(this.chair);
                this.chair = id;
            },
    });
</script>
