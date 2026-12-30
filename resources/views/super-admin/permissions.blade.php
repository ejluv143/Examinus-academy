<x-app-layout>
    <x-slot name="title">Roles & Permissions</x-slot>

    @php($total = $groups->flatten()->count())

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <div class="flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Roles and permissions</h1>
                <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Choose what each staff role can open and do. Changes apply on the person's next page. Approving as a team's adviser and scoring as a panelist come from the assignment, not from here.</p>
            </div>
            <form method="POST" action="{{ route('super-admin.permissions.reset') }}" class="shrink-0" x-data x-ref="reset"
                @submit.prevent="$dispatch('confirm-action', { title: 'Reset every role?', text: 'Faculty, coordinators and admins go back to the default permissions.', confirm: 'Reset to defaults', icon: 'restart_alt', run: () => $refs.reset.submit() })">@csrf<button class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium text-error hover:bg-surface-container">Reset to defaults</button></form>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif

        {{-- A box's saved value is its defaultChecked, so "changed" is whatever differs from it. --}}
        <form method="POST" action="{{ route('super-admin.permissions.update') }}" class="mt-space-lg" x-data="{
            changed: 0,
            on: {},
            count() {
                const boxes = [...this.$root.querySelectorAll('input[type=checkbox]')];
                this.changed = boxes.filter((b) => b.checked !== b.defaultChecked).length;
                this.on = boxes.reduce((on, b) => ({ ...on, [b.dataset.role]: (on[b.dataset.role] ?? 0) + (b.checked ? 1 : 0) }), {});
            },
        }" x-init="count()" @change="count()" @reset="$nextTick(() => count())">
            @csrf @method('PUT')
            <table class="w-full border-separate border-spacing-0 font-body-md text-body-md">
                <thead class="sticky top-16 z-10">
                    <tr class="bg-board text-on-board">
                        <th scope="col" class="rounded-l-2xl px-space-md py-space-md text-left font-medium sm:px-space-lg">Permission</th>
                        @foreach ($roles as $r)
                            <th scope="col" class="w-[4.75rem] py-space-md text-center font-medium sm:w-32 {{ $loop->last ? 'max-md:rounded-r-2xl' : '' }}">
                                <span class="block text-[12px] text-white sm:text-[14px]">{{ $r->label() }}</span>
                                <span class="block font-body-sm text-body-sm font-normal text-on-board-muted"><span x-text="on['{{ $r->value }}']">{{ collect($matrix)->filter(fn ($row) => $row[$r->value])->count() }}</span> of {{ $total }}</span>
                            </th>
                        @endforeach
                        <th scope="col" class="hidden w-32 rounded-r-2xl py-space-md text-center font-medium md:table-cell"><span class="block text-white">Super Admin</span><span class="block font-body-sm text-body-sm font-normal text-on-board-muted">Fixed</span></th>
                    </tr>
                </thead>
                @foreach ($groups as $group => $perms)
                    <tbody>
                        <tr class="hover:!bg-transparent"><th scope="rowgroup" colspan="{{ count($roles) + 2 }}" class="pb-space-xs pt-space-lg text-left font-heading text-[18px] font-semibold text-on-surface sm:px-space-lg">{{ $group }}</th></tr>
                        @foreach ($perms as $p)
                            <tr>
                                <th scope="row" class="border-b border-outline-variant/40 py-space-sm pr-space-sm text-left font-normal sm:px-space-lg"><span class="block font-medium text-on-surface">{{ $p->label() }}</span><span class="hidden font-body-sm text-body-sm text-secondary sm:block">{{ $p->description() }}</span></th>
                                @foreach ($roles as $r)
                                    @php($differs = $matrix[$p->value][$r->value] !== in_array($p, \App\Enums\Permission::defaultsFor($r), true))
                                    <td class="border-b border-outline-variant/40 text-center">
                                        <label class="relative inline-flex cursor-pointer items-center justify-center p-space-sm">
                                            <input type="checkbox" name="grants[{{ $r->value }}][]" value="{{ $p->value }}" data-role="{{ $r->value }}" @checked($matrix[$p->value][$r->value]) aria-label="{{ $r->label() }}: {{ $p->label() }}{{ $differs ? ' (changed from the default)' : '' }}" class="h-6 w-6 rounded-md border-outline text-primary focus:ring-primary">
                                            @if ($differs)<span class="absolute right-0.5 top-0.5 h-2.5 w-2.5 rounded-full bg-amber-400" title="Changed from the default"></span>@endif
                                        </label>
                                    </td>
                                @endforeach
                                <td class="hidden border-b border-outline-variant/40 text-center md:table-cell">@if (in_array($p, $locked, true))<span class="material-symbols-outlined align-middle text-[20px] text-secondary" title="Always on" role="img" aria-label="Always on">lock</span>@else<span class="sr-only">Not available</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>

            <p class="mt-space-md flex flex-wrap gap-x-space-lg gap-y-space-xs font-body-sm text-body-sm text-secondary sm:px-space-lg">
                <span class="flex items-center gap-space-sm"><span class="h-2.5 w-2.5 rounded-full bg-amber-400" aria-hidden="true"></span>Changed from the default</span>
                <span>Students only have the student area. A super admin only has Reports, besides running the system.</span>
            </p>

            <div class="sticky bottom-space-md z-10 mt-space-lg flex flex-wrap items-center justify-between gap-space-sm rounded-2xl p-space-md transition-colors sm:px-space-lg" :class="changed ? 'bg-board text-white shadow-lg' : 'bg-surface-container text-secondary'">
                <span role="status" class="font-body-md text-body-md" x-text="changed ? changed + (changed === 1 ? ' unsaved change' : ' unsaved changes') : 'No unsaved changes'">No unsaved changes</span>
                <span class="flex gap-space-sm">
                    <button type="reset" x-show="changed" x-cloak class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium text-on-board hover:bg-board-seat/60">Discard</button>
                    <button :disabled="! changed" class="rounded-lg px-space-md py-2 font-label-md text-label-md font-medium" :class="changed ? 'bg-on-board text-board hover:opacity-90' : 'bg-surface-container-high text-secondary'">Save permissions</button>
                </span>
            </div>
        </form>
    </div>
</x-app-layout>
