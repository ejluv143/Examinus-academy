@php use App\Models\Team; @endphp

<x-app-layout>
    <x-slot name="title">My Team</x-slot>

    <div class="mx-auto w-full max-w-5xl space-y-space-lg p-space-lg" x-data="teamApp(@js($prefillCode))" x-init="load()">
        <div>
            <div class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="font-semibold text-on-surface">My Team</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">My Team</h1>
            <p class="mt-0.5 font-body-md text-body-md text-secondary">A team has up to {{ Team::MAX_MEMBERS }} students and each takes one role. {{ $term?->label }}</p>
        </div>

        <div x-show="status" x-cloak class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" x-text="status"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" x-text="error"></div>
        @if (session('status'))<div class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @unless ($term)
            <div class="rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet. Your coordinator opens a term before teams can be created.</div>
        @else
            {{-- No team yet: create or join --}}
            <div x-show="loaded && ! team" x-cloak class="grid grid-cols-1 gap-space-lg md:grid-cols-2">
                <form @submit.prevent="create()" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center gap-space-xs"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-fixed text-primary"><span class="material-symbols-outlined">group_add</span></span><h2 class="font-headline-sm text-headline-sm text-on-surface">Create a team</h2></div>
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
                    <button :disabled="busy" class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-primary shadow-sm transition-colors hover:bg-primary disabled:opacity-60">Create team</button>
                </form>

                <form @submit.prevent="join()" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center gap-space-xs"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-secondary-container text-on-secondary-container"><span class="material-symbols-outlined">vpn_key</span></span><h2 class="font-headline-sm text-headline-sm text-on-surface">Join with a code</h2></div>
                    <div>
                        <label for="code" class="font-label-md text-[13px] font-medium text-on-surface">Join code</label>
                        <input id="code" x-model="code" required minlength="8" maxlength="8" autocomplete="off" placeholder="8 characters" @input="code = code.toUpperCase()" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-data-tabular text-data-tabular uppercase tracking-widest text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                        <p class="mt-1 font-body-sm text-body-sm text-outline" x-text="fromLink ? 'Filled in from your invite link. Pick a role and join.' : 'Ask the teammate who created the team, or open their invite link.'"></p>
                    </div>
                    <div>
                        <label for="join-role" class="font-label-md text-[13px] font-medium text-on-surface">Your role</label>
                        <select id="join-role" x-model="joinRole" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="" disabled>Choose a role</option>
                            <template x-for="r in roles" :key="r.value"><option :value="r.value" x-text="r.label"></option></template>
                        </select>
                    </div>
                    <button :disabled="busy" class="w-full rounded-lg bg-surface-container px-space-md py-space-sm font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high disabled:opacity-60">Join team</button>
                </form>
            </div>

            {{-- In a team --}}
            <template x-if="team">
                <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
                    <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-8">
                        <div class="flex items-center justify-between">
                            <div><h2 class="font-headline-sm text-headline-sm text-on-surface" x-text="team.alias"></h2><p class="font-body-sm text-body-sm text-secondary" x-text="team.memberCount + ' of ' + team.maxMembers + ' members'"></p></div>
                            <span class="rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold" :class="team.memberCount >= team.minToPropose ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'" x-text="team.memberCount >= team.minToPropose ? 'Ready to propose' : 'Needs ' + (team.minToPropose - team.memberCount) + ' more'"></span>
                        </div>
                        <ul class="space-y-space-xs">
                            <template x-for="m in team.members" :key="m.id">
                                <li class="flex items-center gap-space-sm rounded-lg bg-surface-container-low p-space-sm">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-fixed font-label-md text-label-md font-semibold text-on-primary-fixed-variant" x-text="m.user.name.charAt(0).toUpperCase()"></span>
                                    <div class="flex-1"><div class="font-label-md text-label-md font-semibold text-on-surface" x-text="m.user.name + (m.id === team.me.id ? ' (you)' : '')"></div><div class="font-body-sm text-body-sm text-secondary" x-text="m.roleLabel + ' · ' + m.roleSummary"></div></div>
                                </li>
                            </template>
                            <template x-for="i in Math.max(0, team.maxMembers - team.memberCount)" :key="'open' + i">
                                <li class="flex items-center gap-space-sm rounded-lg border border-dashed border-outline-variant p-space-sm"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface-container text-outline"><span class="material-symbols-outlined text-[18px]">person_add</span></span><span class="font-body-sm text-body-sm text-outline">Open seat</span></li>
                            </template>
                        </ul>
                    </div>

                    <div class="space-y-space-lg lg:col-span-4">
                        <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                            <h3 class="font-title-md text-title-md text-on-surface">Join code</h3>
                            <div class="rounded-lg bg-surface-container-low p-space-md text-center font-data-tabular text-3xl font-bold tracking-[0.3em] text-primary" x-text="team.joinCode"></div>
                            <p class="font-body-sm text-body-sm text-secondary">Share this with students who should join. It works only this term.</p>
                            <div class="space-y-space-xs">
                                <input id="invite-url" readonly :value="inviteUrl()" aria-label="Invite link" onfocus="this.select()" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface">
                                <button type="button" @click="copy()" class="w-full rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high" x-text="copied ? 'Link copied' : 'Copy invite link'"></button>
                            </div>
                        </div>

                        <form @submit.prevent="changeRole()" class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                            <h3 class="font-title-md text-title-md text-on-surface">My role</h3>
                            <select x-model="myRole" aria-label="My role" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                <template x-for="r in roles" :key="r.value"><option :value="r.value" :selected="r.value === myRole" :disabled="r.value !== team.me.role && team.takenRoles.includes(r.value)" x-text="r.label + (r.value !== team.me.role && team.takenRoles.includes(r.value) ? ' (taken)' : '')"></option></template>
                            </select>
                            <button :disabled="busy" class="w-full rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high disabled:opacity-60">Change role</button>
                        </form>

                        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                            <button type="button" :disabled="busy" @click="leave()" class="w-full rounded-lg px-space-md py-space-xs font-label-md text-label-md font-medium text-error transition-colors hover:bg-error-container/40">Leave team</button>
                        </div>
                    </div>
                </div>
            </template>
        @endunless
    </div>

    <script>
        const TEAM_FIELDS = 'id alias joinCode memberCount maxMembers minToPropose takenRoles me { id role } members { id role roleLabel roleSummary user { id name } }';

        function teamApp(prefill) {
            return {
                team: null, roles: [], loaded: false, busy: false, status: '', error: '', copied: false,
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
                leave() { return this.act(async () => { await gql('mutation { leaveTeam }'); this.setTeam(null); }, 'You left the team.'); },
                inviteUrl() { return location.origin + location.pathname + '?code=' + this.team.joinCode; },
                copy() { navigator.clipboard.writeText(this.inviteUrl()).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); },
            };
        }
    </script>
</x-app-layout>
