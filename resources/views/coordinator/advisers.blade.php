<x-app-layout>
    <x-slot name="title">Assign Advisers</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Capstone Coordinator · {{ $term?->label ?? config('academy.term_label') }}</div>
        <div class="mt-space-sm flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Assign <span class="text-primary">advisers</span></h1>
                <p class="mt-1 font-body-md text-body-md text-secondary">Pick the faculty adviser of each team. You can change it at any stage, even after the proposal is submitted. The new adviser joins the team chat right away.</p>
            </div>
            @if ($term)
                <span @class(['self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold', 'bg-amber-100 text-amber-900' => $unassigned > 0, 'bg-emerald-100 text-emerald-800' => $unassigned === 0])>{{ $unassigned > 0 ? $unassigned.' without an adviser' : 'Every team has an adviser' }}</span>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif

        @if (! $term)
            <div class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No teams yet this term. Teams appear here as students create them.</p>
        @elseif ($faculty->isEmpty())
            <div class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No faculty accounts exist yet, so there is nobody to assign.</div>
        @endif

        <ul class="mt-space-lg divide-y divide-outline-variant/40 border-y border-outline-variant/40">
            @foreach ($rows as $r)
                @php $team = $r['team']; $project = $r['project']; $adviser = $r['adviser']; @endphp
                <li class="flex flex-col gap-space-sm py-space-md lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <div class="flex items-center gap-space-sm">
                            <span @class(['h-2 w-2 shrink-0 rounded-full', 'bg-emerald-600' => $adviser, 'bg-amber-500' => ! $adviser])></span>
                            <span class="font-title-md text-[15px] font-semibold text-on-surface">{{ $team->alias }}</span>
                            @if ($project?->code)<span class="font-data-tabular text-data-tabular text-secondary">{{ $project->code }}</span>@endif
                        </div>
                        <div class="mt-0.5 pl-4 font-body-sm text-body-sm text-secondary">
                            {{ $project?->title ?: 'No title yet' }} · {{ $team->activeMembers->count() }} {{ \Illuminate\Support\Str::plural('member', $team->activeMembers->count()) }} · {{ $project?->status->label() ?? 'Draft' }}
                        </div>
                    </div>

                    <form method="POST" action="{{ route('advisers.update', $team) }}" class="flex flex-wrap items-center gap-space-xs pl-4 lg:pl-0">
                        @csrf
                        <label for="adviser-{{ $team->id }}" class="sr-only">Adviser for {{ $team->alias }}</label>
                        <select id="adviser-{{ $team->id }}" name="adviser_id" class="min-w-56 rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="">No adviser</option>
                            @foreach ($faculty as $f)
                                <option value="{{ $f->id }}" @selected($adviser?->id === $f->id)>{{ $f->name }} ({{ $load[$f->id] ?? 0 }} {{ ($load[$f->id] ?? 0) === 1 ? 'team' : 'teams' }})</option>
                            @endforeach
                        </select>
                        <button class="rounded-full bg-inverse-surface px-space-md py-1.5 font-label-md text-label-md text-inverse-on-surface transition-colors hover:bg-on-surface">{{ $adviser ? 'Change' : 'Assign' }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </div>
</x-app-layout>
