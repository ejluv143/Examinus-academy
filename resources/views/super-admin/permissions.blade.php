<x-app-layout>
    <x-slot name="title">Roles & Permissions</x-slot>

    <div class="mx-auto w-full max-w-5xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Roles &amp; <span class="text-primary">permissions</span></h1>
                <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Choose what each staff role can open and do. Changes apply on the person's next page. Being a team's own adviser or a defense's panelist (approving, scoring) always comes from the assignment, not from here.</p>
            </div>
            <form method="POST" action="{{ route('super-admin.permissions.reset') }}" class="self-start">@csrf<button class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-rose-700 hover:bg-surface-container">Reset to defaults</button></form>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        <form method="POST" action="{{ route('super-admin.permissions.update') }}" class="mt-space-lg">
            @csrf @method('PUT')
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-y border-outline-variant/40 font-body-md text-body-md">
                    <thead>
                        <tr class="text-left font-label-md text-label-md text-secondary">
                            <th class="py-space-sm pr-space-md">Permission</th>
                            @foreach ($roles as $r)<th class="w-28 py-space-sm text-center">{{ $r->label() }}</th>@endforeach
                            <th class="w-28 py-space-sm text-center">Super Admin</th>
                        </tr>
                    </thead>
                    @foreach ($groups as $group => $perms)
                        <tbody class="divide-y divide-outline-variant/40 border-t border-outline-variant/40">
                            <tr><th colspan="{{ count($roles) + 2 }}" class="pt-space-md pb-space-xs text-left font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $group }}</th></tr>
                            @foreach ($perms as $p)
                                <tr>
                                    <td class="py-space-sm pr-space-md"><div class="font-medium text-on-surface">{{ $p->label() }}</div><div class="font-body-sm text-body-sm text-secondary">{{ $p->description() }}</div></td>
                                    @foreach ($roles as $r)
                                        <td class="py-space-sm text-center"><input type="checkbox" name="grants[{{ $r->value }}][]" value="{{ $p->value }}" @checked($matrix[$p->value][$r->value]) aria-label="{{ $r->label() }}: {{ $p->label() }}" class="h-5 w-5 rounded border-outline text-primary focus:ring-primary"></td>
                                    @endforeach
                                    <td class="py-space-sm text-center">@if (in_array($p, $locked, true))<span class="material-symbols-outlined text-[20px] text-emerald-700" title="Always on" aria-label="Always on">lock</span>@else<span class="text-outline" aria-label="Not available">—</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
            <p class="mt-space-sm font-body-sm text-body-sm text-secondary">Students always have the student area and nothing else. A super admin runs the system and is fixed.</p>
            <button class="mt-space-md rounded-full bg-primary px-space-lg py-2 font-label-md text-label-md font-semibold text-on-primary">Save permissions</button>
        </form>
    </div>
</x-app-layout>
