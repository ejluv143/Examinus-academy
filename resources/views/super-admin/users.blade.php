<x-app-layout>
    <x-slot name="title">Accounts</x-slot>

    @php
        $field = 'rounded-lg border-0 bg-surface-container-lowest px-space-sm py-2 font-body-md text-body-md text-on-surface ring-1 ring-outline-variant focus:outline-none focus:ring-2 focus:ring-primary';
        $action = 'w-full rounded-lg px-space-sm py-2.5 text-left font-label-md text-label-md font-medium text-primary hover:bg-surface-container';
        $tabs = collect([['label' => 'Everyone', 'value' => null, 'count' => $byRole->sum()]])
            ->concat(collect($roles)->map(fn ($r) => ['label' => $r->label(), 'value' => $r->value, 'count' => $byRole[$r->value] ?? 0]));
    @endphp

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg" x-data="{ role: '{{ old('role', 'faculty') }}', adding: {{ $errors->hasAny(['name', 'email', 'password']) && old('name') !== null ? 'true' : 'false' }} }">
        <div class="flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Accounts</h1>
                <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Students and advisers register themselves. You create the other staff accounts here. Every change goes in the audit log.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-space-sm">
                <button type="button" @click="adding = ! adding" :aria-expanded="adding" class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium text-primary hover:bg-surface-container">New staff account</button>
                <button type="button" @click="role = 'coordinator'; adding = true" class="rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90">Add coordinator</button>
            </div>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <form x-show="adding" x-cloak x-transition.duration.200ms method="POST" action="{{ route('super-admin.users.store') }}" class="mt-space-lg rounded-2xl bg-surface-container-low p-space-md sm:p-space-lg">
            @csrf
            <h2 class="font-heading text-[18px] font-semibold text-on-surface">New staff account</h2>
            <p class="mt-1 font-body-md text-body-md text-secondary">They get an email to set their own password, then sign in.</p>
            <div class="mt-space-md grid grid-cols-1 gap-space-md md:grid-cols-3">
                <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Name<input name="name" value="{{ old('name') }}" required class="{{ $field }}"></label>
                <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Email<input type="email" name="email" value="{{ old('email') }}" required class="{{ $field }}"></label>
                <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Role
                    <select name="role" x-model="role" class="{{ $field }}">
                        @foreach ($roles as $r)@continue ($r === \App\Enums\UserRole::Student)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                    </select>
                </label>
            </div>
            <div class="mt-space-md flex gap-space-sm">
                <button class="rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90">Create account</button>
                <button type="button" @click="adding = false" class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium text-secondary hover:bg-surface-container">Cancel</button>
            </div>
        </form>

        {{-- The board: pick a role, then search inside it. --}}
        <section aria-label="Find an account" class="mt-space-lg rounded-2xl bg-board p-space-md text-on-board">
            <nav aria-label="Role" class="grid grid-cols-2 gap-space-xs sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($tabs as $tab)
                    @php($active = $role?->value === $tab['value'])
                    <a href="{{ route('super-admin.users.index', array_filter(['role' => $tab['value'], 'q' => $q, 'state' => $state])) }}" @if ($active) aria-current="page" @endif
                        class="rounded-t-xl rounded-b-[4px] px-space-md py-space-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white {{ $active ? 'bg-on-board text-board' : 'bg-board-seat/60 hover:bg-board-seat' }}">
                        <span class="block font-heading text-[22px] font-semibold leading-tight tabular-nums {{ $active ? '' : 'text-white' }}">{{ number_format($tab['count']) }}</span>
                        <span class="block font-body-md text-body-md">{{ $tab['label'] }}</span>
                    </a>
                @endforeach
            </nav>
            <form method="GET" role="search" class="mt-space-md flex flex-col gap-space-sm sm:flex-row">
                @if ($role)<input type="hidden" name="role" value="{{ $role->value }}">@endif
                <label class="flex-1"><span class="sr-only">Search</span><input type="search" name="q" value="{{ $q }}" placeholder="Name, email or student number" class="w-full rounded-lg border-0 bg-board-seat/60 px-space-md py-2 font-body-md text-body-md text-white placeholder:text-on-board-muted focus:outline-none focus:ring-2 focus:ring-white"></label>
                <label><span class="sr-only">State</span>
                    <select name="state" class="w-full rounded-lg border-0 bg-board-seat py-2 pl-space-md pr-10 font-body-md text-body-md text-white focus:outline-none focus:ring-2 focus:ring-white"><option value="">Any state</option><option value="active" @selected($state === 'active')>Active</option><option value="inactive" @selected($state === 'inactive')>Deactivated</option><option value="unverified" @selected($state === 'unverified')>Email not confirmed</option></select>
                </label>
                <button class="rounded-lg bg-on-board px-space-lg py-2 font-label-md text-label-md font-medium text-board hover:opacity-90">Search</button>
                @if ($q !== '' || $state)<a href="{{ route('super-admin.users.index', array_filter(['role' => $role?->value])) }}" class="self-center rounded px-space-sm py-2 font-label-md text-label-md text-on-board hover:underline">Clear</a>@endif
            </form>
        </section>

        {{-- The list scrolls inside its own box, so the board and the page links stay in view. --}}
        <ul tabindex="0" role="region" aria-label="Accounts" class="relative mt-space-md max-h-[62vh] divide-y divide-outline-variant/40 overflow-y-auto overscroll-contain pr-2 [scrollbar-width:thin] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            @forelse ($users as $u)
                @php($self = $u->is(auth()->user()))
                <li class="py-space-sm" x-data="{ pw: false, open: {{ $q !== '' && $users->count() === 1 ? 'true' : 'false' }} }">
                    <div class="flex items-center gap-space-md">
                        @if ($u->avatar_path)
                            <x-avatar :user="$u" size="h-10 w-10" />
                        @else
                            <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-t-xl rounded-b-[4px] text-[13px] font-semibold {{ $u->isActive() ? 'bg-board-seat text-on-board' : 'border border-dashed border-outline text-secondary' }}">{{ $u->initials() }}</span>
                        @endif
                        <div class="min-w-0 flex-1 md:grid md:grid-cols-[minmax(0,1fr)_14rem] md:items-center md:gap-space-md">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-space-sm gap-y-0.5">
                                    <span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $u->name }}</span>
                                    @if ($self)<span class="font-body-sm text-body-sm text-secondary">You</span>@endif
                                    @if (! $u->isActive())<span class="rounded bg-amber-100 px-2 py-0.5 font-body-sm text-body-sm font-medium text-amber-900">Deactivated</span>@endif
                                    @unless ($u->hasVerifiedEmail())<span class="rounded bg-rose-100 px-2 py-0.5 font-body-sm text-body-sm font-medium text-rose-800" title="They have not opened the confirmation link yet">Email not confirmed</span>@endunless
                                </div>
                                <div class="truncate font-body-sm text-body-sm text-secondary">{{ $u->email }}</div>
                            </div>
                            <div class="font-body-md text-body-md text-on-surface">{{ $u->role->label() }}@if ($u->extraRoles()), {{ collect($u->extraRoles())->map(fn ($e) => $e === 'faculty' ? 'adviser' : $e)->implode(', ') }}@endif
                                @if ($u->student_no)<span class="font-body-sm text-body-sm text-secondary md:block">{{ $u->student_no }}</span>@endif</div>
                        </div>
                        <button type="button" @click="open = true" aria-haspopup="dialog" aria-label="Manage {{ $u->name }}" class="shrink-0 rounded-lg px-space-md py-2 font-label-md text-label-md font-medium text-primary hover:bg-surface-container">Manage</button>
                    </div>

                    {{-- Floating card with everything that can be done to this account. --}}
                    <template x-teleport="body">
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms x-trap="open" @keydown.escape.window="open = false" @click.self="open = false" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/40 p-space-md" role="dialog" aria-modal="true" aria-labelledby="manage-title-{{ $u->id }}">
                            <div class="w-full max-w-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl">
                                <div class="flex items-start gap-space-md">
                                    <span aria-hidden="true" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-t-xl rounded-b-[4px] bg-board-seat font-semibold text-on-board">{{ $u->initials() }}</span>
                                    <div class="min-w-0 flex-1">
                                        <h3 id="manage-title-{{ $u->id }}" class="font-heading text-[18px] font-semibold leading-snug text-on-surface">{{ $u->name }}</h3>
                                        <p class="break-words font-body-sm text-body-sm text-secondary">{{ $u->email }}</p>
                                        @if ($u->student_no)<p class="font-body-sm text-body-sm text-secondary">{{ $u->student_no }}</p>@endif
                                    </div>
                                    <button type="button" @click="open = false" aria-label="Close" class="-mr-2 -mt-2 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-secondary hover:bg-surface-container"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span></button>
                                </div>

                                @if ($self)
                                    <p class="mt-space-lg font-body-md text-body-md text-secondary">Another super admin has to change your role or deactivate you.</p>
                                @else
                                    <form method="POST" action="{{ route('super-admin.users.update', $u) }}" class="mt-space-lg" x-data="{ role: '{{ $u->role->value }}' }">
                                        @csrf @method('PUT')
                                        <label for="role-{{ $u->id }}" class="font-label-md text-label-md text-secondary">Role</label>
                                        <div class="mt-1 flex gap-space-sm">
                                            <select id="role-{{ $u->id }}" name="role" x-model="role" class="{{ $field }} min-w-0 flex-1 pr-10">
                                                @foreach ($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach
                                            </select>
                                            <button class="shrink-0 rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90">Save role</button>
                                        </div>
                                        {{-- One coordinator account can also work as an adviser and sit on panels. Only a super admin sets this. --}}
                                        <fieldset x-show="role === 'coordinator'" x-cloak class="mt-space-sm flex items-center gap-space-md">
                                            <legend class="sr-only">Also works as</legend>
                                            <span class="font-body-md text-body-md text-secondary" aria-hidden="true">Also works as</span>
                                            @foreach (['faculty' => 'Adviser', 'panel' => 'Panel'] as $extra => $extraLabel)
                                                <label class="flex items-center gap-space-xs font-body-md text-body-md text-on-surface"><input type="checkbox" name="extra_roles[]" value="{{ $extra }}" @checked(in_array($extra, $u->extraRoles(), true)) class="rounded border-outline text-primary focus:ring-primary">{{ $extraLabel }}</label>
                                            @endforeach
                                        </fieldset>
                                    </form>
                                @endif

                                <div class="mt-space-lg border-t border-outline-variant/40 pt-space-sm">
                                    @if (! $u->hasVerifiedEmail() && $u->isActive())
                                        <form method="POST" action="{{ route('super-admin.users.verification', $u) }}">@csrf<button title="Send the confirmation link to {{ $u->email }} again" class="{{ $action }}">Resend confirmation</button></form>
                                    @endif
                                    <button type="button" @click="open = false; pw = true" class="{{ $action }}">Reset password</button>
                                    @if (! $self && $u->isActive() && $u->role !== \App\Enums\UserRole::SuperAdmin)
                                        <form method="POST" action="{{ route('super-admin.users.impersonate', $u) }}">@csrf<button title="Open the app as {{ $u->name }}, to see what they see" class="{{ $action }}">View as</button></form>
                                    @endif
                                    @unless ($self)
                                        {{-- The card closes first: it holds the keyboard focus, which the confirmation needs. --}}
                                        <form method="POST" action="{{ route('super-admin.users.toggle', $u) }}"
                                            @if ($u->isActive()) @submit.prevent="const form = $el; open = false; $dispatch('confirm-action', { title: 'Deactivate this account?', text: {{ Js::from($u->name.' is signed out everywhere and cannot sign in until you reactivate the account.') }}, confirm: 'Deactivate', icon: 'person_off', run: () => form.submit() })" @endif>@csrf<button class="{{ $action }} {{ $u->isActive() ? '!text-error' : '' }}">{{ $u->isActive() ? 'Deactivate' : 'Reactivate' }}</button></form>
                                    @endunless
                                </div>
                            </div>
                        </div>
                    </template>
                    {{-- Floating card for setting a new password, with a show/hide eye. --}}
                    <template x-teleport="body">
                        <div x-show="pw" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="pw = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-space-md" @click.self="pw = false" role="dialog" aria-modal="true" aria-labelledby="pw-title-{{ $u->id }}">
                            <form x-data="{ show: false }" method="POST" action="{{ route('super-admin.users.password', $u) }}" class="w-full max-w-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl">
                                @csrf @method('PUT')
                                <h3 id="pw-title-{{ $u->id }}" class="font-headline-sm text-headline-sm text-on-surface">Reset password</h3>
                                <p class="mt-1 font-body-sm text-body-sm text-secondary">Set a new password for {{ $u->name }} ({{ $u->email }}).</p>
                                <label for="pw-{{ $u->id }}" class="sr-only">New password for {{ $u->name }}</label>
                                <div class="relative mt-space-md">
                                    <input id="pw-{{ $u->id }}" x-bind:type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password" placeholder="New password" class="w-full rounded-lg border-0 bg-surface-container-low py-space-xs pl-space-sm pr-11 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                    <button type="button" @click="show = ! show" x-bind:aria-label="show ? 'Hide password' : 'Show password'" x-bind:aria-pressed="show" class="absolute inset-y-0 right-0 flex items-center px-3 text-secondary hover:text-on-surface">
                                        <svg x-show="! show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 8.2 7.36 5 12 5s8.58 3.2 9.96 6.68a1 1 0 0 1 0 .64C20.58 15.8 16.64 19 12 19s-8.58-3.2-9.96-6.68Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 0 0 2.84 2.84M9.88 5.09A9.7 9.7 0 0 1 12 5c4.64 0 8.58 3.2 9.96 6.68a1 1 0 0 1 0 .64 10.5 10.5 0 0 1-3.04 4.2M6.23 6.23A10.45 10.45 0 0 0 2.04 11.68a1 1 0 0 0 0 .64C3.42 15.8 7.36 19 12 19c1.7 0 3.3-.43 4.7-1.18"/></svg>
                                    </button>
                                </div>
                                <div class="mt-space-md flex justify-end gap-space-xs">
                                    <button type="button" @click="pw = false" class="rounded-full px-space-md py-1.5 font-label-md text-label-md font-semibold text-secondary hover:bg-surface-container">Cancel</button>
                                    <button class="rounded-full bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary">Set password</button>
                                </div>
                            </form>
                        </div>
                    </template>
                </li>
            @empty
                <li class="py-space-xl text-center font-body-md text-body-md text-secondary">No accounts match. Try another role, or clear the search.</li>
            @endforelse
        </ul>

        <div class="mt-space-lg">{{ $users->links() }}</div>
    </div>
</x-app-layout>
