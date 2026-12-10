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
    <form x-show="open" x-cloak x-ref="card" x-transition.opacity.duration.100ms method="POST" action="{{ route('panels.store') }}" @submit="submit($event)" role="dialog" :aria-label="edit ? 'Edit defense' : 'New defense'" :style="`left:${left}px; top:${top}px`" class="fixed z-[80] max-h-[calc(100dvh-1rem)] w-[26rem] max-w-[calc(100vw-1rem)] overflow-y-auto rounded-3xl bg-surface-container-lowest p-space-md shadow-2xl ring-1 ring-outline-variant/40">
        @csrf
        <input type="hidden" name="return" value="schedule">
        <input type="hidden" name="chair" :value="chair ?? ''">
        <template x-for="id in members" :key="id"><input type="hidden" name="members[]" :value="id"></template>
        <input type="hidden" name="kind" :value="kind">

        <div class="flex items-center justify-between text-outline">
            <span class="material-symbols-outlined text-[20px]">drag_handle</span>
            <button type="button" @click="close()" class="rounded-full p-1.5 hover:bg-surface-container" aria-label="Close"><span class="material-symbols-outlined text-[20px]">close</span></button>
        </div>

        {{-- Like Google's "Add title": the team is the title of a defense. --}}
        <p x-show="edit && edit.teamLabel" class="mt-1 border-b-2 border-primary px-1 pb-1 font-heading text-[22px] text-on-surface" x-text="edit?.teamLabel"></p>
        <select x-show="!(edit && edit.teamLabel)" name="team_id" x-model.number="team" @change="pickKind()" aria-label="Team" class="mt-1 w-full border-0 border-b-2 border-primary bg-transparent px-1 pb-1 pt-0 font-heading text-[22px] text-on-surface focus:outline-none focus:ring-0" :class="team ? '' : 'text-outline'">
            <option value="">Add team</option>
            <template x-for="t in teamOptions()" :key="t.id"><option :value="t.id" :selected="t.id === team" x-text="'Team ' + t.alias + (t.project ? ' · ' + t.project : '')"></option></template>
        </select>

        <div x-show="error" x-cloak role="alert" class="mt-space-sm rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
        @if ($errors->any())<div role="alert" class="mt-space-sm rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div class="mt-space-sm flex flex-wrap gap-1" role="radiogroup" aria-label="Kind">
            @foreach ($kinds as $k => $label)
                <button type="button" role="radio" :aria-checked="kind === '{{ $k }}'" @click="if (!(edit && edit.locked)) kind = '{{ $k }}'" :disabled="edit && edit.locked" class="rounded-lg px-3 py-1.5 font-label-md text-label-md transition-colors" :class="kind === '{{ $k }}' ? 'bg-primary-fixed font-semibold text-on-primary-fixed' : 'text-secondary hover:bg-surface-container'">{{ $label }}</button>
            @endforeach
        </div>

        <div class="mt-space-sm space-y-0.5">
            <div class="flex items-start gap-space-sm">
                <span class="material-symbols-outlined mt-2 text-[22px] text-secondary">schedule</span>
                <div class="min-w-0 flex-1">
                    <input type="datetime-local" name="scheduled_at" x-model="at" @change="load()" required min="{{ now()->format('Y-m-d\TH:i') }}" aria-label="Date and time" class="w-full rounded-lg border-0 bg-transparent px-space-sm py-2 font-body-md text-body-md text-on-surface placeholder:text-on-surface focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary hover:bg-surface-container-low">
                    <p class="pl-2 font-body-sm text-body-sm text-secondary" x-text="summary()"></p>
                </div>
            </div>

            <div class="flex items-start gap-space-sm">
                <span class="material-symbols-outlined mt-2 text-[22px] text-secondary">location_on</span>
                <div class="min-w-0 flex-1">
                    <input name="venue" x-model="venue" @input.debounce.400ms="load()" required maxlength="120" list="venue-options" placeholder="Add venue" aria-label="Venue" class="w-full rounded-lg border-0 bg-transparent px-space-sm py-2 font-body-md text-body-md text-on-surface placeholder:text-on-surface focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary hover:bg-surface-container-low">
                    <datalist id="venue-options">@foreach ($venues as $v)<option value="{{ $v }}">@endforeach</datalist>
                    <span x-show="venueBusy" x-cloak class="flex items-center gap-1 pl-2 font-body-sm text-body-sm text-amber-800"><span class="material-symbols-outlined text-[16px]">warning</span><span x-text="'Also used then: ' + venueBusy + '. You can still save.'"></span></span>
                </div>
            </div>

            {{-- The panel is one row that opens into the picker, like "Add guests". --}}
            <div class="flex items-start gap-space-sm">
                <span class="material-symbols-outlined mt-2 text-[22px] text-secondary">group</span>
                <div class="min-w-0 flex-1">
                    <button type="button" @click="panelOpen = !panelOpen" :aria-expanded="panelOpen" class="flex w-full items-center justify-between rounded-lg px-space-sm py-2 text-left font-body-md text-body-md text-on-surface hover:bg-surface-container-low">
                        <span x-text="panelSummary()"></span>
                        <span class="material-symbols-outlined text-[20px] text-secondary" x-text="panelOpen ? 'expand_less' : 'expand_more'"></span>
                    </button>
                    <div x-show="panelOpen" x-cloak>
                        <input type="search" x-model="q" placeholder="Search faculty" aria-label="Search faculty" class="w-full rounded-lg border-0 bg-transparent px-space-sm py-2 font-body-md text-body-md text-on-surface placeholder:text-on-surface focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary hover:bg-surface-container-low">
                        <p x-show="!at" class="pl-2 font-body-sm text-body-sm text-secondary">Pick a time to see who is free.</p>
                        <ul x-show="at" class="mt-1 max-h-36 divide-y divide-outline-variant/30 overflow-y-auto rounded-lg ring-1 ring-outline-variant/40">
                            <template x-for="p in shown()" :key="p.id">
                                <li class="flex items-center gap-space-sm px-space-sm py-1.5" :class="p.busy && !isPicked(p.id) ? 'bg-surface-container-low opacity-70' : ''">
                                    <input type="checkbox" :id="'p' + p.id" :checked="isPicked(p.id)" :disabled="p.busy && !isPicked(p.id)" @change="toggle(p.id)" class="h-4 w-4 rounded border-outline text-primary focus:ring-primary">
                                    <label :for="'p' + p.id" class="min-w-0 flex-1" :class="p.busy && !isPicked(p.id) ? 'cursor-not-allowed' : 'cursor-pointer'">
                                        <span class="block truncate font-label-md text-label-md font-medium text-on-surface" x-text="p.name"></span>
                                        <span class="block truncate font-body-sm text-body-sm" :class="p.busy ? 'text-amber-800' : 'text-secondary'" x-text="p.busy ? 'Busy: ' + p.busy : p.load + (p.load === 1 ? ' panel' : ' panels') + ' this term'"></span>
                                    </label>
                                    <button type="button" x-show="isPicked(p.id)" @click="setChair(p.id)" :aria-pressed="chair === p.id" :title="chair === p.id ? 'Chair' : 'Make chair'" class="flex items-center gap-1 rounded-full px-2 py-1 font-label-sm text-label-sm font-semibold transition-colors" :class="chair === p.id ? 'bg-primary text-on-primary' : 'text-secondary ring-1 ring-outline-variant hover:bg-surface-container'">
                                        <span class="material-symbols-outlined text-[16px]" :style="chair === p.id ? 'font-variation-settings: \'FILL\' 1' : ''">star</span><span x-text="chair === p.id ? 'Chair' : 'Make chair'"></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="loading" class="px-space-sm py-space-sm font-body-sm text-body-sm text-secondary">Checking who is free…</li>
                            <li x-show="!loading && shown().length === 0" class="px-space-sm py-space-sm font-body-sm text-body-sm text-secondary">No faculty match.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-[22px] text-secondary">timer</span>
                <p class="px-space-sm py-2 font-body-md text-body-md text-secondary">{{ $minutes }} minutes. The panel can be finished later.</p>
            </div>
        </div>

        <div class="sticky bottom-0 -mx-space-md -mb-space-md mt-space-sm flex items-center justify-between gap-space-sm bg-surface-container-lowest px-space-md pb-space-md pt-space-xs">
            <button type="button" x-show="edit" x-cloak @click="archive()" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-error hover:bg-error-container/50" x-text="archiving ? 'Confirm archive' : 'Archive'" title="Keeps its panel and scores, and the team can be scheduled again"></button>
            <span x-show="!edit"></span>
            <button class="rounded-full bg-primary px-space-lg py-2 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-opacity hover:opacity-90 disabled:opacity-50" :disabled="saving">Save</button>
        </div>
    </form>
</div>

<script>
    window.defenseComposer = (seed) => ({
            ...seed, q: '', people: [], venueBusy: null, loading: false, timer: null, left: 16, top: 16, anchor: null, panelOpen: false, edit: null, error: '', saving: false, archiving: false,
            init() { this.$watch('panelOpen', () => this.$nextTick(() => this.place())); if (this.open && this.at) { this.open = true; this.load(); this.$nextTick(() => this.place()); } },
            /** Open next to where the coordinator clicked (or centred when opened from the Create button). */
            show(d) {
                this.error = ''; this.archiving = false; this.q = '';
                this.edit = d.edit ?? null;
                if (this.edit) {
                    Object.assign(this, { at: this.edit.at, team: this.edit.team, kind: this.edit.kind, venue: this.edit.venue ?? '', chair: this.edit.chair, members: [...this.edit.members], panelOpen: true });
                } else {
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
                const kind = this.edit ? this.edit.kind : null;
                return kind ? this.teams.filter((t) => !t.done.includes(kind)) : this.teams;
            },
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
                if (t && !this.edit) this.kind = this.kindKeys.find((k) => !t.done.includes(k)) ?? this.kind;
            },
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
