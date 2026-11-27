@php use App\Models\Team; @endphp

<x-app-layout>
    <x-slot name="title">My Team</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="teamApp(@js($prefillCode))" x-init="load()">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline"><span>{{ $term?->label ?? 'No term is open yet' }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Team</span></div>

        <div class="mt-space-sm">
            <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">
                <template x-if="team"><span>My team, <span class="text-primary" x-text="team.alias"></span></span></template>
                <template x-if="! team"><span>My team</span></template>
            </h1>
            <p class="mt-space-xs max-w-2xl font-body-md text-body-md text-secondary">
                <span x-show="team" x-cloak x-text="team ? (team.memberCount >= team.minToPropose ? 'You have enough members to propose. Fill the other seats whenever you like.' : 'You need ' + (team.minToPropose - team.memberCount) + ' more ' + (team.minToPropose - team.memberCount === 1 ? 'member' : 'members') + ' before the team can propose.') : ''"></span>
                <span x-show="! team">A team has up to {{ Team::MAX_MEMBERS }} students and each takes one role.</span>
            </p>
        </div>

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
                    <section class="mt-space-xl" aria-label="Seats">
                        <div class="flex items-baseline justify-between">
                            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Seats</h2>
                            <span class="font-data-tabular text-data-tabular text-secondary" x-text="team.memberCount + ' of ' + team.maxMembers + ' filled'"></span>
                        </div>
                        <div class="mt-space-sm flex gap-[3px]" aria-hidden="true">
                            <template x-for="i in team.maxMembers" :key="'bar' + i"><span class="relative h-1.5 flex-1 rounded-full" :class="i <= team.memberCount ? 'bg-primary' : 'bg-surface-container-high'"><span x-show="i === team.minToPropose" class="absolute -right-px top-[-3px] h-3 w-0.5 rounded bg-on-surface/60"></span></span></template>
                        </div>
                        <p class="mt-1 font-body-sm text-body-sm text-outline" x-text="'The mark is where the team can propose (' + team.minToPropose + ' members).'"></p>

                        <ul class="mt-space-lg grid grid-cols-2 gap-space-lg md:grid-cols-3 lg:grid-cols-5">
                            <template x-for="r in roles" :key="r.value">
                                <li x-data="{ m: null }" x-effect="m = team.members.find(x => x.role === r.value) ?? null" class="text-center">
                                    <template x-if="m">
                                        <div>
                                            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full font-heading text-[22px] font-semibold" :class="m.id === team.me.id ? 'bg-primary text-on-primary ring-4 ring-primary/20' : 'bg-primary-fixed text-on-primary-fixed-variant'" x-text="m.user.name.charAt(0).toUpperCase()"></span>
                                            <div class="mt-space-sm font-label-md text-label-md font-semibold text-on-surface" x-text="m.user.name + (m.id === team.me.id ? ' (you)' : '')"></div>
                                        </div>
                                    </template>
                                    <template x-if="! m">
                                        <div>
                                            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-dashed border-outline-variant text-outline"><span class="material-symbols-outlined">add</span></span>
                                            <div class="mt-space-sm font-label-md text-label-md text-outline">Open seat</div>
                                        </div>
                                    </template>
                                    <div class="mt-0.5 font-label-sm text-label-sm uppercase tracking-[0.1em]" :class="m ? 'text-primary' : 'text-outline'" x-text="r.label"></div>
                                    <p class="mx-auto mt-1 max-w-[12rem] font-body-sm text-[12px] leading-snug text-secondary" x-text="r.summary"></p>
                                </li>
                            </template>
                        </ul>
                    </section>

                    <div class="mt-space-xl grid grid-cols-1 gap-x-space-xl gap-y-space-lg border-t border-outline-variant/40 pt-space-lg md:grid-cols-12">
                        {{-- Invite --}}
                        <section class="md:col-span-6">
                            <h2 class="font-heading text-[18px] font-semibold text-on-surface">Invite teammates</h2>
                            <p class="mt-1 font-body-sm text-body-sm text-secondary">Share the code or the link. It works only this term.</p>
                            <div class="mt-space-md font-data-tabular text-[32px] font-bold tracking-[0.3em] text-primary" x-text="team.joinCode" aria-label="Join code"></div>
                            <div class="mt-space-sm flex flex-col gap-space-xs sm:flex-row">
                                <input id="invite-url" readonly :value="inviteUrl()" aria-label="Invite link" onfocus="this.select()" class="min-w-0 flex-1 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface">
                                <button type="button" @click="copy()" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high" x-text="copied ? 'Copied' : 'Copy link'"></button>
                            </div>
                        </section>

                        {{-- My role and leaving --}}
                        <section class="space-y-space-lg md:col-span-6 md:border-l md:border-outline-variant/40 md:pl-space-xl">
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
