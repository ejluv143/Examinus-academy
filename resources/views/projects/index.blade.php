@php
    use App\Enums\ProjectStatus;

    $dots = ['draft' => 'bg-outline', 'proposed' => 'bg-blue-500', 'revision_requested' => 'bg-rose-500', 'approved_by_adviser' => 'bg-emerald-500'];
    $summary = [
        ['Teams', $rows->count()],
        ['Proposed', $statusCounts['proposed'] ?? 0],
        ['Need revisions', $statusCounts['revision_requested'] ?? 0],
        ['Approved', $statusCounts['approved_by_adviser'] ?? 0],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Projects</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl"
        x-data="{ status: 'all', q: '', visible: {{ $rows->count() }},
            count() { this.$nextTick(() => { this.visible = [...this.$root.querySelectorAll('li[data-row]')].filter(r => r.style.display !== 'none').length }) },
            reset() { this.status = 'all'; this.q = ''; this.count() } }"
        x-effect="status; q; count()">

        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-space-xs font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
            <span>Registry</span><span class="h-px w-6 bg-outline-variant"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
        </div>

        <div class="mt-space-sm flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-[1.2] tracking-tight text-on-surface">Capstone <span class="text-primary">Projects</span></h1>
                <p class="mt-space-xs font-body-md text-body-md text-secondary">Every team's project, adviser and where it stands.</p>
            </div>
            <dl class="flex gap-space-lg">
                @foreach ($summary as [$label, $n])
                    <div><dt class="font-label-sm text-label-sm text-outline">{{ $label }}</dt><dd class="font-heading text-[28px] font-light leading-none text-on-surface">{{ $n }}</dd></div>
                @endforeach
            </dl>
        </div>

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No teams to show yet. Teams appear here as students create them.</p>
        @else
            <div class="mt-space-xl flex flex-col gap-space-md border-b border-outline-variant/40 pb-space-sm lg:flex-row lg:items-end lg:justify-between">
                <nav class="flex flex-wrap gap-x-space-lg gap-y-space-xs" aria-label="Status">
                    <button type="button" @click="status = 'all'" class="relative pb-2 font-label-md text-label-md transition-colors" :class="status === 'all' ? 'font-medium text-on-surface' : 'text-secondary hover:text-on-surface'">
                        All <span class="ml-0.5 font-data-tabular text-data-tabular text-outline">{{ $rows->count() }}</span>
                        <span class="absolute inset-x-0 -bottom-[13px] h-0.5 rounded-full bg-primary" x-show="status === 'all'" x-cloak></span>
                    </button>
                    @foreach (ProjectStatus::cases() as $s)
                        <button type="button" @click="status = '{{ $s->value }}'" class="relative pb-2 font-label-md text-label-md transition-colors" :class="status === '{{ $s->value }}' ? 'font-semibold text-on-surface' : 'text-secondary hover:text-on-surface'">
                            {{ $s->label() }} <span class="ml-0.5 font-data-tabular text-data-tabular text-outline">{{ $statusCounts[$s->value] ?? 0 }}</span>
                            <span class="absolute inset-x-0 -bottom-[13px] h-0.5 rounded-full bg-primary" x-show="status === '{{ $s->value }}'" x-cloak></span>
                        </button>
                    @endforeach
                </nav>
                <label class="flex items-center gap-1.5 text-outline focus-within:text-primary">
                    <span class="material-symbols-outlined text-[18px]">search</span>
                    <input type="search" x-model="q" placeholder="Search code, title, team or adviser" aria-label="Search projects" class="w-64 border-0 border-b border-transparent bg-transparent px-0 py-1 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:border-primary focus:outline-none focus:ring-0">
                </label>
            </div>

            <ul class="divide-y divide-outline-variant/40">
                @foreach ($rows as $r)
                    @php
                        $team = $r['team']; $project = $r['project'];
                        $haystack = strtolower(($project?->code ?? '').' '.($project?->title ?? '').' '.$team->alias.' '.($r['adviser']?->name ?? '').' '.($r['lead']?->name ?? ''));
                    @endphp
                    <li data-row data-text="{{ $haystack }}" x-show="(status === 'all' || status === '{{ $r['status']->value }}') && ($el.dataset.text.includes(q.trim().toLowerCase()))">
                        <a href="{{ route('projects.show', $team) }}" class="group grid grid-cols-1 items-center gap-x-space-lg gap-y-space-xs py-space-md transition-colors hover:bg-surface-container-low/60 md:grid-cols-12">
                            <div class="md:col-span-5">
                                <div class="font-data-tabular text-data-tabular text-outline">{{ $project?->code ?? 'Not submitted yet' }}</div>
                                <div class="mt-0.5 font-title-md text-[15px] font-semibold leading-snug text-on-surface transition-colors group-hover:text-primary">{{ $project?->title ?: 'Untitled proposal' }}</div>
                            </div>
                            <div class="md:col-span-3">
                                <div class="font-label-md text-label-md font-semibold text-on-surface">{{ $team->alias }}</div>
                                <div class="font-body-sm text-body-sm text-secondary">{{ $r['lead']?->name ?? 'No lead' }} · {{ $team->activeMembers->count() }} {{ \Illuminate\Support\Str::plural('member', $team->activeMembers->count()) }}</div>
                            </div>
                            <div class="md:col-span-2">
                                @if ($r['adviser'])
                                    <div class="font-label-md text-label-md text-on-surface">{{ $r['adviser']->name }}</div><div class="font-body-sm text-body-sm text-secondary">Adviser</div>
                                @else
                                    <div class="font-label-md text-label-md text-amber-800">No adviser</div><div class="font-body-sm text-body-sm text-secondary">Adviser</div>
                                @endif
                            </div>
                            <div class="flex items-center justify-between md:col-span-2 md:justify-end md:gap-space-sm">
                                <span class="inline-flex items-center gap-1.5 font-label-md text-label-md text-on-surface"><span class="h-2 w-2 rounded-full {{ $dots[$r['status']->value] }}"></span>{{ $r['status']->label() }}</span>
                                <span class="material-symbols-outlined text-[18px] text-outline opacity-0 transition-opacity group-hover:opacity-100">arrow_forward</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div x-show="visible === 0" x-cloak class="py-space-xl text-center">
                <p class="font-body-md text-body-md text-secondary">No project matches these filters.</p>
                <button type="button" @click="reset()" class="mt-space-xs font-label-md text-label-md font-medium text-primary hover:underline">Clear filters</button>
            </div>
            <p class="mt-space-md font-label-sm text-label-sm text-outline" x-show="visible > 0"><span x-text="visible"></span> of {{ $rows->count() }} teams</p>
        @endunless
    </div>
</x-app-layout>
