@php use App\Models\Team; @endphp

<x-app-layout>
    <x-slot name="title">My Team</x-slot>

    <div class="mx-auto w-full max-w-5xl space-y-space-lg p-space-lg">
        <div>
            <div class="mb-1 flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
                <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="font-semibold text-on-surface">My Team</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">My Team</h1>
            <p class="mt-0.5 font-body-md text-body-md text-secondary">A team has up to {{ Team::MAX_MEMBERS }} students and each takes one role. {{ $term?->label }}</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        @unless ($term)
            <div class="rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet. Your coordinator opens a term before teams can be created.</div>
        @elseif (! $team)
            <div class="grid grid-cols-1 gap-space-lg md:grid-cols-2">
                {{-- Create --}}
                <form method="POST" action="{{ route('student.team.store') }}" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    @csrf
                    <div class="flex items-center gap-space-xs"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-fixed text-primary"><span class="material-symbols-outlined">group_add</span></span><h2 class="font-headline-sm text-headline-sm text-on-surface">Create a team</h2></div>
                    <div>
                        <label for="alias" class="font-label-md text-label-md font-semibold text-on-surface">Team name</label>
                        <input id="alias" name="alias" value="{{ old('alias') }}" required maxlength="60" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label for="create-role" class="font-label-md text-label-md font-semibold text-on-surface">Your role</label>
                        <select id="create-role" name="role" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('role', 'pm') === $r->value)>{{ $r->label() }}</option>@endforeach
                        </select>
                    </div>
                    <button class="w-full rounded-lg bg-primary-container px-space-md py-space-sm font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary">Create team</button>
                </form>

                {{-- Join --}}
                <form method="POST" action="{{ route('student.team.join') }}" class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    @csrf
                    <div class="flex items-center gap-space-xs"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-secondary-container text-on-secondary-container"><span class="material-symbols-outlined">vpn_key</span></span><h2 class="font-headline-sm text-headline-sm text-on-surface">Join with a code</h2></div>
                    <div>
                        <label for="code" class="font-label-md text-label-md font-semibold text-on-surface">Join code</label>
                        <input id="code" name="code" value="{{ old('code') }}" required minlength="8" maxlength="8" autocomplete="off" placeholder="8 characters" class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-data-tabular text-data-tabular uppercase tracking-widest text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                        <p class="mt-1 font-body-sm text-body-sm text-outline">Ask the teammate who created the team.</p>
                    </div>
                    <div>
                        <label for="join-role" class="font-label-md text-label-md font-semibold text-on-surface">Your role</label>
                        <select id="join-role" name="role" required class="mt-1 w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }}</option>@endforeach
                        </select>
                    </div>
                    <button class="w-full rounded-lg bg-surface-container px-space-md py-space-sm font-label-md text-label-md font-semibold text-on-surface transition-colors hover:bg-surface-container-high">Join team</button>
                </form>
            </div>
        @else
            @php $count = $team->activeMembers->count(); @endphp
            <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
                <div class="space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:col-span-8">
                    <div class="flex items-center justify-between">
                        <div><h2 class="font-headline-sm text-headline-sm text-on-surface">{{ $team->alias }}</h2><p class="font-body-sm text-body-sm text-secondary">{{ $count }} of {{ Team::MAX_MEMBERS }} members</p></div>
                        <span @class(['rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold', 'bg-emerald-100 text-emerald-800' => $count >= Team::MIN_TO_PROPOSE, 'bg-amber-100 text-amber-900' => $count < Team::MIN_TO_PROPOSE])>{{ $count >= Team::MIN_TO_PROPOSE ? 'Ready to propose' : 'Needs '.(Team::MIN_TO_PROPOSE - $count).' more' }}</span>
                    </div>

                    <ul class="space-y-space-xs">
                        @foreach ($team->activeMembers as $m)
                            <li class="flex items-center gap-space-sm rounded-lg bg-surface-container-low p-space-sm">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-fixed font-label-md text-label-md font-semibold text-on-primary-fixed-variant">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span>
                                <div class="flex-1"><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}{{ $m->user_id === auth()->id() ? ' (you)' : '' }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }} · {{ $m->role->summary() }}</div></div>
                            </li>
                        @endforeach
                        @for ($i = $count; $i < Team::MAX_MEMBERS; $i++)
                            <li class="flex items-center gap-space-sm rounded-lg border border-dashed border-outline-variant p-space-sm"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface-container text-outline"><span class="material-symbols-outlined text-[18px]">person_add</span></span><span class="font-body-sm text-body-sm text-outline">Open seat</span></li>
                        @endfor
                    </ul>
                </div>

                <div class="space-y-space-lg lg:col-span-4">
                    <div class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        <h3 class="font-title-md text-title-md text-on-surface">Join code</h3>
                        <div class="rounded-lg bg-surface-container-low p-space-md text-center font-data-tabular text-3xl font-bold tracking-[0.3em] text-primary">{{ $team->join_code }}</div>
                        <p class="font-body-sm text-body-sm text-secondary">Share this with students who should join. It works only this term.</p>
                    </div>

                    <form method="POST" action="{{ route('student.team.role') }}" class="space-y-space-sm rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        @csrf @method('PATCH')
                        <h3 class="font-title-md text-title-md text-on-surface">My role</h3>
                        <select name="role" aria-label="My role" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            @foreach ($roles as $r)
                                <option value="{{ $r->value }}" @selected($me->role === $r) @disabled($r !== $me->role && in_array($r, $taken, true))>{{ $r->label() }}{{ $r !== $me->role && in_array($r, $taken, true) ? ' (taken)' : '' }}</option>
                            @endforeach
                        </select>
                        <button class="w-full rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-surface transition-colors hover:bg-surface-container-high">Change role</button>
                    </form>

                    <form method="POST" action="{{ route('student.team.leave') }}" class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                        @csrf @method('DELETE')
                        <button class="w-full rounded-lg px-space-md py-space-xs font-label-md text-label-md font-semibold text-error transition-colors hover:bg-error-container/40">Leave team</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
