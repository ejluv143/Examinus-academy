<x-app-layout>
    <x-slot name="title">Terms</x-slot>

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Academic <span class="text-primary">terms</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">The current term is where new teams are created and what every dashboard shows. Switching it does not delete anything from earlier terms.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <form method="POST" action="{{ route('super-admin.terms.store') }}" class="mt-space-lg flex flex-wrap items-end gap-space-sm rounded-xl bg-surface-container-low p-space-md">
            @csrf
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">School year<input name="school_year" value="{{ old('school_year') }}" placeholder="2026-2027" required class="rounded-lg border-0 bg-surface px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"></label>
            <label class="flex flex-col gap-1 font-label-md text-label-md text-secondary">Semester
                <select name="semester" class="rounded-lg border-0 bg-surface px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"><option value="1">Term 1</option><option value="2">Term 2</option></select>
            </label>
            <label class="flex items-center gap-space-xs pb-2 font-label-md text-label-md text-on-surface"><input type="checkbox" name="make_current" value="1" class="rounded"> Make it the current term</label>
            <button class="rounded-full bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary">Add term</button>
        </form>

        <ul class="mt-space-lg divide-y divide-outline-variant/40 border-y border-outline-variant/40">
            @forelse ($terms as $t)
                <li class="flex flex-col justify-between gap-space-sm py-space-md sm:flex-row sm:items-center">
                    <div>
                        <div class="flex items-center gap-space-sm"><span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $t->label }}</span>@if ($t->is_current)<span class="rounded-full bg-emerald-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-emerald-800">Current</span>@endif</div>
                        <div class="font-body-sm text-body-sm text-secondary">{{ $teams[$t->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('team', $teams[$t->id] ?? 0) }} · {{ $projects[$t->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('project', $projects[$t->id] ?? 0) }}</div>
                    </div>
                    @unless ($t->is_current)
                        <form method="POST" action="{{ route('super-admin.terms.current', $t) }}">@csrf<button class="rounded-full px-space-sm py-1.5 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container">Make current</button></form>
                    @endunless
                </li>
            @empty
                <li class="py-space-md font-body-md text-body-md text-secondary">No term yet. Add one so students can create teams.</li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
