<x-app-layout>
    <x-slot name="title">Accounts</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl" x-data="{ role: '{{ old('role', 'faculty') }}', adding: {{ $errors->hasAny(['name', 'email', 'password']) && old('name') !== null ? 'true' : 'false' }} }">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">User <span class="text-primary">accounts</span></h1>
                <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Create staff accounts, change roles, turn accounts off and reset passwords. Students register themselves. Every change is written to the audit log.</p>
            </div>
            <div class="flex flex-wrap gap-space-xs self-start">
                <button type="button" @click="role = 'coordinator'; adding = true" class="rounded-full bg-primary px-space-md py-2 font-label-md text-label-md font-semibold text-on-primary">Add coordinator</button>
                <button type="button" @click="adding = ! adding" class="rounded-full bg-inverse-surface px-space-md py-2 font-label-md text-label-md text-inverse-on-surface hover:bg-on-surface">New staff account</button>
            </div>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <form x-show="adding" x-cloak x-transition.duration.200ms method="POST" action="{{ route('super-admin.users.store') }}" class="mt-space-lg grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-md md:grid-cols-4">
            @csrf
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Name<input name="name" value="{{ old('name') }}" required class="rounded-lg border-0 bg-surface px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label>
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Email<input type="email" name="email" value="{{ old('email') }}" required class="rounded-lg border-0 bg-surface px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label>
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Role
                <select name="role" x-model="role" class="rounded-lg border-0 bg-surface px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    @foreach ($roles as $r)@continue ($r === \App\Enums\UserRole::Student)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                </select>
            </label>
            <p class="font-body-md text-body-md text-secondary md:self-end">They get an email to set their own password, then sign in.</p>
            <div class="md:col-span-4"><button class="rounded-full bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary">Create account</button></div>
        </form>

        <form method="GET" class="mt-space-lg flex flex-wrap items-end gap-space-sm">
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Search<input type="search" name="q" value="{{ $q }}" placeholder="Name, email or student no." class="min-w-64 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label>
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Role
                <select name="role" class="rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="">All</option>@foreach ($roles as $r)<option value="{{ $r->value }}" @selected($role === $r)>{{ $r->label() }}</option>@endforeach</select>
            </label>
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">State
                <select name="state" class="rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="">All</option><option value="active" @selected($state === 'active')>Active</option><option value="inactive" @selected($state === 'inactive')>Deactivated</option><option value="unverified" @selected($state === 'unverified')>Email not confirmed</option></select>
            </label>
            <button class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface hover:bg-on-surface">Filter</button>
        </form>

        {{-- The list scrolls inside its own box, so the filter bar and the page links stay in view. --}}
        <ul tabindex="0" role="region" aria-label="Accounts" class="mt-space-lg max-h-[62vh] divide-y divide-outline-variant/40 overflow-y-auto overscroll-contain border-y border-outline-variant/40 pr-2 [scrollbar-width:thin] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            @forelse ($users as $u)
                <li class="flex flex-col gap-space-sm py-space-md" x-data="{ pw: false }">
                    <div class="flex flex-col justify-between gap-space-sm lg:flex-row lg:items-center">
                        <div class="flex min-w-0 items-center gap-space-sm"><x-avatar :user="$u" size="h-9 w-9" />
                        <div class="min-w-0">
                            <div class="flex items-center gap-space-sm">
                                <span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $u->name }}</span>
                                @if (! $u->isActive())<span class="rounded-full bg-amber-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-amber-900">Deactivated</span>@endif
                                @unless ($u->hasVerifiedEmail())<span class="rounded-full bg-rose-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-rose-800" title="They have not opened the confirmation link yet">Email not confirmed</span>@endunless
                                @if ($u->is(auth()->user()))<span class="rounded-full bg-surface-container px-2 py-0.5 font-label-sm text-label-sm font-semibold text-secondary">You</span>@endif
                            </div>
                            <div class="font-body-sm text-body-sm text-secondary">{{ $u->email }}{{ $u->student_no ? ' · '.$u->student_no : '' }}</div>
                        </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-space-xs">
                            <form method="POST" action="{{ route('super-admin.users.update', $u) }}" class="flex flex-wrap items-center gap-space-xs" x-data="{ role: '{{ $u->role->value }}' }">
                                @csrf @method('PUT')
                                <label for="role-{{ $u->id }}" class="sr-only">Role of {{ $u->name }}</label>
                                <select id="role-{{ $u->id }}" name="role" x-model="role" @disabled($u->is(auth()->user())) class="rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-60">
                                    @foreach ($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach
                                </select>
                                {{-- One coordinator account can also work as an adviser and sit on panels. Only a super admin sets this. --}}
                                <fieldset x-show="role === 'coordinator'" x-cloak class="flex items-center gap-space-sm rounded-lg bg-surface-container-low px-space-sm py-1" @disabled($u->is(auth()->user()))>
                                    <legend class="sr-only">Also works as</legend>
                                    <span class="font-label-sm text-label-sm text-outline">Also</span>
                                    @foreach (['faculty' => 'Adviser', 'panel' => 'Panel'] as $extra => $extraLabel)
                                        <label class="flex items-center gap-1 font-label-md text-label-md text-on-surface"><input type="checkbox" name="extra_roles[]" value="{{ $extra }}" @checked(in_array($extra, $u->extraRoles(), true)) @disabled($u->is(auth()->user())) class="rounded border-outline-variant text-primary focus:ring-primary">{{ $extraLabel }}</label>
                                    @endforeach
                                </fieldset>
                                @unless ($u->is(auth()->user()))<button class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface hover:bg-on-surface">Save</button>@endunless
                            </form>
                            @if (! $u->hasVerifiedEmail() && $u->isActive())
                                <form method="POST" action="{{ route('super-admin.users.verification', $u) }}">@csrf<button title="Send the confirmation link to {{ $u->email }} again" class="rounded-full px-space-sm py-1.5 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container">Resend confirmation</button></form>
                            @endif
                            <button type="button" @click="pw = ! pw" class="rounded-full px-space-sm py-1.5 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container">Reset password</button>
                            @if (! $u->is(auth()->user()) && $u->isActive() && $u->role !== \App\Enums\UserRole::SuperAdmin)
                                <form method="POST" action="{{ route('super-admin.users.impersonate', $u) }}">@csrf<button title="Open the app as {{ $u->name }}, to see what they see" class="rounded-full px-space-sm py-1.5 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container">View as</button></form>
                            @endif
                            @unless ($u->is(auth()->user()))
                                <form method="POST" action="{{ route('super-admin.users.toggle', $u) }}">@csrf<button class="rounded-full px-space-sm py-1.5 font-label-md text-label-md font-semibold {{ $u->isActive() ? 'text-rose-700' : 'text-emerald-700' }} hover:bg-surface-container">{{ $u->isActive() ? 'Deactivate' : 'Reactivate' }}</button></form>
                            @endunless
                        </div>
                    </div>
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
                <li class="py-space-md font-body-md text-body-md text-secondary">No accounts match.</li>
            @endforelse
        </ul>

        <div class="mt-space-lg">{{ $users->links() }}</div>
    </div>
</x-app-layout>
