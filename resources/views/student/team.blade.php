@php use App\Models\Team; @endphp

<x-app-layout>
    <x-slot name="title">My Team</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="teamApp(@js($prefillCode))" x-init="load()">
        <section class="relative overflow-hidden rounded-2xl p-space-md hero text-on-surface shadow-sm ring-1 ring-outline-variant/40">
            <div class="pointer-events-none absolute -right-20 -top-20 h-56 w-56 rounded-full opacity-25 blur-3xl bg-primary-container"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full opacity-15 blur-3xl bg-tertiary-container"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-space-md">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-outline"><span>{{ $term?->label ?? 'No term is open yet' }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Team</span></div>
                    <h1 class="mt-1 font-heading text-[26px] font-semibold leading-[1.15] tracking-tight">
                        <template x-if="team"><span>My team, <span style="background: linear-gradient(90deg, var(--color-primary), var(--color-tertiary-container)); -webkit-background-clip:text; background-clip:text; color:transparent" x-text="team.alias"></span></span></template>
                        <template x-if="! team"><span>My team</span></template>
                    </h1>
                    <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">
                        <span x-show="team" x-cloak x-text="team ? (team.memberCount >= team.minToPropose ? 'You have enough members to propose. Fill the other seats whenever you like.' : 'You need ' + (team.minToPropose - team.memberCount) + ' more ' + (team.minToPropose - team.memberCount === 1 ? 'member' : 'members') + ' before the team can propose.') : ''"></span>
                        <span x-show="! team">A team has up to {{ Team::MAX_MEMBERS }} students and each takes one role.</span>
                    </p>
                </div>
                <div x-show="team" x-cloak class="flex items-center gap-space-sm rounded-2xl bg-surface-container-lowest px-space-md py-space-xs ring-1 ring-outline-variant/50">
                    <div class="text-right"><div class="font-label-sm text-[10px] uppercase tracking-[0.14em] text-outline">Join code</div><div class="font-data-tabular text-[22px] font-bold tracking-[0.25em] text-primary" x-text="team?.joinCode"></div></div>
                </div>
            </div>
        </section>

        <div x-show="status" x-cloak class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet. Your coordinator opens a term before teams can be created.</div>
        @else
            {{-- No team yet: create or join, side by side with a hairline between --}}
            <div x-show="loaded && ! team" x-cloak class="mt-space-xl grid grid-cols-1 gap-space-xl md:grid-cols-2 md:gap-0">
                <form @submit.prevent="create()" class="space-y-space-md md:pr-space-xl">
                    <div><div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Start fresh</div><h2 class="mt-1 font-heading text-[18px] font-semibold text-on-surface">Create a team</h2></div>
                    <div>
                        <label for="alias" class="font-label-md text-[13px] font-medium text-on-surface">Team name</label>
                        <input id="alias" x-model="alias" required minlength="3" maxlength="60" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label for="create-role" class="font-label-md text-[13px] font-medium text-on-surface">Your role</label>
                        <select id="create-role" x-model="createRole" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <template x-for="r in roles" :key="r.value"><option :value="r.value" x-text="r.label"></option></template>
                        </select>
                    </div>
                    <button :disabled="busy" class="rounded-lg bg-primary-container px-space-lg py-space-sm font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary disabled:opacity-60">Create team</button>
                </form>

                <form @submit.prevent="join()" class="space-y-space-md border-outline-variant/40 md:border-l md:pl-space-xl">
                    <div><div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Already have teammates</div><h2 class="mt-1 font-heading text-[18px] font-semibold text-on-surface">Join with a code</h2></div>
                    <div>
                        <label for="code" class="font-label-md text-[13px] font-medium text-on-surface">Join code</label>
                        <input id="code" x-model="code" required minlength="8" maxlength="8" autocomplete="off" placeholder="8 characters" @input="code = code.toUpperCase()" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary font-data-tabular tracking-[0.25em]">
                        <p class="mt-1 font-body-sm text-body-sm text-outline" x-text="fromLink ? 'Filled in from your invite link. Pick a role and join.' : 'Ask the teammate who created the team, or open their invite link.'"></p>
                    </div>
                    <div>
                        <label for="join-role" class="font-label-md text-[13px] font-medium text-on-surface">Your role</label>
                        <select id="join-role" x-model="joinRole" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="" disabled>Choose a role</option>
                            <template x-for="r in roles" :key="r.value"><option :value="r.value" x-text="r.label"></option></template>
                        </select>
                    </div>
                    <button :disabled="busy" class="rounded-lg bg-on-surface px-space-lg py-space-sm font-label-md text-label-md font-medium text-surface transition-opacity hover:opacity-90 disabled:opacity-60">Join team</button>
                </form>
            </div>

            {{-- In a team --}}
            <template x-if="team">
                <div>
                    {{-- Five seats, one per role --}}
                    <section class="mt-space-lg" aria-label="Seats">
                        <div class="flex items-baseline justify-between">
                            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Seats</h2>
                            <span class="rounded-full bg-primary-fixed px-3 py-0.5 font-data-tabular text-data-tabular font-semibold text-on-primary-fixed-variant" x-text="team.memberCount + ' of ' + team.maxMembers + ' filled'"></span>
                        </div>
                        <div class="mt-space-sm flex gap-[3px]" aria-hidden="true">
                            <template x-for="i in team.maxMembers" :key="'bar' + i"><span class="relative h-1.5 flex-1 rounded-full" :class="i <= team.memberCount ? 'bg-primary' : 'bg-surface-container-high'"><span x-show="i === team.minToPropose" class="absolute -right-px top-[-3px] h-3 w-0.5 rounded bg-on-surface/60"></span></span></template>
                        </div>
                        <p class="mt-1 font-body-sm text-body-sm text-outline" x-text="'The mark is where the team can propose (' + team.minToPropose + ' members).'"></p>

                        <ul class="mt-space-md grid grid-cols-2 gap-space-sm md:grid-cols-3 lg:grid-cols-5">
                            <template x-for="r in roles" :key="r.value">
                                <li x-data="{ m: null }" x-effect="m = team.members.find(x => x.role === r.value) ?? null" class="rounded-2xl p-space-sm text-center transition hover:-translate-y-0.5" :class="m ? 'bg-surface-container-lowest ring-1 ring-outline-variant/40 hover:shadow-lg' : 'border border-dashed border-outline-variant'">
                                    <template x-if="m">
                                        <div>
                                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full font-heading text-[18px] font-semibold text-white" :class="m.id === team.me.id ? 'ring-4 ring-primary/25' : ''" style="background: linear-gradient(135deg,#6366f1,#ec4899)" x-text="m.user.name.charAt(0).toUpperCase()"></span>
                                            <div class="mt-space-xs truncate font-label-md text-label-md font-semibold text-on-surface" x-text="m.user.name + (m.id === team.me.id ? ' (you)' : '')"></div>
                                        </div>
                                    </template>
                                    <template x-if="! m">
                                        <div>
                                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full border border-dashed border-outline-variant text-outline"><span class="material-symbols-outlined">add</span></span>
                                            <div class="mt-space-xs font-label-md text-label-md text-outline">Open seat</div>
                                        </div>
                                    </template>
                                    <div class="mx-auto mt-1 inline-block rounded-full px-2 py-0.5 font-label-sm text-[10px] uppercase tracking-[0.08em]" :class="m ? 'bg-primary-fixed text-on-primary-fixed-variant' : 'bg-surface-container text-outline'" x-text="r.label"></div>
                                    <p class="mx-auto mt-1 max-w-[12rem] font-body-sm text-[11px] leading-snug text-secondary" x-text="r.summary"></p>
                                </li>
                            </template>
                        </ul>
                    </section>

                    <div class="mt-space-lg grid grid-cols-1 gap-space-md md:grid-cols-12">
                        {{-- Invite --}}
                        <section class="rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 md:col-span-6">
                            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Invite teammates</h2>
                            <p class="mt-1 font-body-sm text-body-sm text-secondary">Share the code or the link. It works only this term.</p>
                            <div class="mt-space-sm rounded-2xl bg-primary-fixed/50 py-space-sm text-center font-data-tabular text-[28px] font-bold tracking-[0.3em] text-primary" x-text="team.joinCode" aria-label="Join code"></div>
                            <div class="mt-space-sm flex flex-col gap-space-xs sm:flex-row">
                                <input id="invite-url" readonly :value="inviteUrl()" aria-label="Invite link" onfocus="this.select()" class="min-w-0 flex-1 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface">
                                <button type="button" @click="copy()" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high" x-text="copied ? 'Copied' : 'Copy link'"></button>
                            </div>
                        </section>

                        {{-- My role and leaving --}}
                        <section class="space-y-space-lg rounded-3xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40 md:col-span-6">
                            <form @submit.prevent="changeRole()">
                                <h2 class="font-heading text-[18px] font-semibold text-on-surface">My role</h2>
                                <div class="mt-space-sm flex flex-col gap-space-xs sm:flex-row">
                                    <select x-model="myRole" aria-label="My role" class="min-w-0 flex-1 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                        <template x-for="r in roles" :key="r.value"><option :value="r.value" :selected="r.value === myRole" :disabled="r.value !== team.me.role && team.takenRoles.includes(r.value)" x-text="r.label + (r.value !== team.me.role && team.takenRoles.includes(r.value) ? ' (taken)' : '')"></option></template>
                                    </select>
                                    <button :disabled="busy || myRole === team.me.role" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high disabled:opacity-60">Update role</button>
                                </div>
                            </form>
                            <div>
                                <h2 class="font-label-md text-label-md font-semibold text-on-surface">Leave this team</h2>
                                <p class="mt-1 font-body-sm text-body-sm text-secondary">Your seat opens up for someone else. You can join again with the code.</p>
                                <button type="button" :disabled="busy" @click="leave()" class="mt-space-sm rounded-lg px-space-md py-space-xs font-label-md text-label-md font-medium text-error ring-1 ring-inset ring-error/30 transition-colors hover:bg-error-container/40" x-text="sureLeave ? 'Click again to leave' : 'Leave team'"></button>
                            </div>
                        </section>
                    </div>
                </div>
            </template>
        @endunless
    </div>

    <script>
        const TEAM_FIELDS = 'id alias joinCode memberCount maxMembers minToPropose takenRoles me { id role } members { id role roleLabel roleSummary user { id name } }';

        function teamApp(prefill) {
            return {
                team: null, roles: [], loaded: false, busy: false, status: '', error: '', copied: false, sureLeave: false,
                alias: '', createRole: 'pm', code: prefill || '', fromLink: !! prefill, joinRole: '', myRole: '',
                async load() {
                    try {
                        const d = await gql('{ teamRoles { value label summary } team { ' + TEAM_FIELDS + ' } }');
                        this.roles = d.teamRoles; this.setTeam(d.team); this.loaded = true;
                    } catch (e) { this.error = e.message; }
                },
                setTeam(t) { this.team = t; this.myRole = t?.me.role ?? ''; },
                async act(run, ok) {
                    this.busy = true; this.error = ''; this.status = '';
                    try { await run(); if (ok) this.status = ok; } catch (e) { this.error = e.message; }
                    this.busy = false;
                },
                create() { return this.act(async () => this.setTeam((await gql('mutation($a: String!, $r: String!) { createTeam(alias: $a, role: $r) { ' + TEAM_FIELDS + ' } }', { a: this.alias, r: this.createRole })).createTeam), 'Team created. Share the join code with your teammates.'); },
                join() { return this.act(async () => this.setTeam((await gql('mutation($c: String!, $r: String!) { joinTeam(code: $c, role: $r) { ' + TEAM_FIELDS + ' } }', { c: this.code, r: this.joinRole })).joinTeam), 'You joined the team.'); },
                changeRole() { return this.act(async () => this.setTeam((await gql('mutation($r: String!) { changeTeamRole(role: $r) { ' + TEAM_FIELDS + ' } }', { r: this.myRole })).changeTeamRole), 'Your role was updated.'); },
                leave() { if (! this.sureLeave) { this.sureLeave = true; setTimeout(() => this.sureLeave = false, 4000); return; } this.sureLeave = false; return this.act(async () => { await gql('mutation { leaveTeam }'); this.setTeam(null); }, 'You left the team.'); },
                inviteUrl() { return location.origin + location.pathname + '?code=' + this.team.joinCode; },
                copy() { navigator.clipboard.writeText(this.inviteUrl()).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); },
            };
        }
    </script>
</x-app-layout>
