@php
    use App\Enums\ProjectStatus;

    $dots = ['draft' => 'bg-outline', 'proposed' => 'bg-blue-500', 'revision_requested' => 'bg-rose-500', 'approved_by_adviser' => 'bg-emerald-500'];
    $summary = [
        ['Teams', $rows->count(), 'groups'],
        ['Proposed', $statusCounts['proposed'] ?? 0, 'send'],
        ['Need revisions', $statusCounts['revision_requested'] ?? 0, 'rate_review'],
        ['Approved', $statusCounts['approved_by_adviser'] ?? 0, 'task_alt'],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Projects</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl"
        x-data="{ track: '{{ $startTrack }}', status: 'all', q: '', showPast: false, visible: {{ $rows->count() }},
            count() { this.$nextTick(() => { this.visible = [...this.$root.querySelectorAll('li[data-row]')].filter(r => r.style.display !== 'none').length }) },
            reset() { this.status = 'all'; this.q = ''; this.count() } }"
        x-effect="track; status; q; showPast; count()">

        {{-- Banner: the registry's title and the four counts --}}
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative">
                <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                    <span>Registry</span><span class="h-px w-6 bg-on-primary/40"></span><span>{{ $term?->label ?? config('academy.term_label') }}</span>
                </div>
                <h1 class="mt-space-sm font-heading text-[32px] font-semibold leading-[1.15] tracking-tight">Capstone Projects</h1>
                <p class="mt-space-xs font-body-md text-body-md text-on-primary/90">Every team's project, adviser and where it stands.</p>
            </div>
            <dl class="relative mt-space-lg grid grid-cols-2 gap-space-sm lg:grid-cols-4">
                @foreach ($summary as [$label, $n, $icon])
                    <div class="rounded-2xl bg-white/12 p-space-md ring-1 ring-white/20 backdrop-blur">
                        <div class="flex items-center justify-between"><dd class="font-heading text-[34px] font-semibold leading-none tracking-tight">{{ $n }}</dd><span class="material-symbols-outlined text-[24px] text-on-primary/70">{{ $icon }}</span></div>
                        <dt class="mt-space-sm font-label-md text-label-md font-semibold">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </header>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container" role="status">{{ session('status') }}</div>@endif
        @if ($errors->has('move'))<div class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container" role="alert">{{ $errors->first('move') }}</div>@endif

        @unless ($term)
            <div class="mt-space-xl rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">No term is open yet.</div>
        @elseif ($rows->isEmpty())
            <p class="mt-space-xl font-body-md text-body-md text-secondary">No teams to show yet. Teams appear here as students create them.</p>
        @else
            {{-- The two kinds of defense are kept apart: a team shows under each kind it is scheduled for. --}}
            <div role="tablist" aria-label="Defense" class="mt-space-xl inline-flex rounded-full bg-surface-container p-1">
                @foreach (['capstone' => ['Capstone defense', 'menu_book'], 'system' => ['System defense', 'terminal']] as $key => [$label, $icon])
                    <button type="button" role="tab" @click="track = '{{ $key }}'; status = 'all'" :aria-selected="track === '{{ $key }}'" class="inline-flex items-center gap-1.5 rounded-full px-space-md py-space-xs font-label-md text-label-md font-semibold transition-colors" :class="track === '{{ $key }}' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface hover:bg-surface-container-high'">
                        <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $label }} <span class="font-data-tabular text-data-tabular opacity-70">{{ $trackCounts[$key] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="mt-space-md flex flex-col gap-space-md lg:flex-row lg:items-center lg:justify-between">
                <nav class="flex flex-wrap gap-space-xs" aria-label="Status">
                    <button type="button" @click="status = 'all'" class="inline-flex items-center gap-1.5 rounded-full px-space-md py-space-xs font-label-md text-label-md font-semibold transition-colors" :class="status === 'all' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container-lowest text-on-surface ring-1 ring-outline-variant/50 hover:bg-surface-container'">
                        All <span class="font-data-tabular text-data-tabular opacity-70">{{ $rows->count() }}</span>
                    </button>
                    @foreach (ProjectStatus::cases() as $s)
                        <button type="button" @click="status = '{{ $s->value }}'" class="inline-flex items-center gap-1.5 rounded-full px-space-md py-space-xs font-label-md text-label-md font-semibold transition-colors" :class="status === '{{ $s->value }}' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container-lowest text-on-surface ring-1 ring-outline-variant/50 hover:bg-surface-container'">
                            <span class="h-2 w-2 rounded-full {{ $dots[$s->value] }}"></span>{{ $s->label() }} <span class="font-data-tabular text-data-tabular opacity-70">{{ $statusCounts[$s->value] ?? 0 }}</span>
                        </button>
                    @endforeach
                </nav>
                <label class="flex items-center gap-2 rounded-full bg-surface-container-lowest px-space-md py-space-xs text-outline ring-1 ring-outline-variant/50 focus-within:text-primary focus-within:ring-2 focus-within:ring-primary">
                    <span class="material-symbols-outlined text-[18px]">search</span>
                    <input type="search" x-model="q" placeholder="Search code, title, team or adviser" aria-label="Search projects" class="w-64 border-0 bg-transparent p-0 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-0">
                </label>
            </div>

            @php $pastCount = $rows->where('past', true)->count(); @endphp
            @if ($pastCount)
                <div class="mt-space-md flex items-center justify-between gap-space-sm rounded-xl bg-surface-container px-space-md py-space-xs">
                    <span class="font-body-md text-body-md text-secondary"><span class="material-symbols-outlined align-middle text-[18px]">inventory_2</span> {{ $pastCount }} {{ str('team')->plural($pastCount) }} whose defense date has passed {{ $pastCount === 1 ? 'is' : 'are' }} archived.</span>
                    <button type="button" @click="showPast = ! showPast" class="rounded-full px-space-sm py-1 font-label-md text-label-md font-semibold text-primary hover:bg-surface-container-high" x-text="showPast ? 'Hide past defenses' : 'Show past defenses'"></button>
                </div>
            @endif
            <ul class="mt-space-lg grid grid-cols-1 gap-space-md md:grid-cols-2">
                @foreach ($rows as $r)
                    @php
                        $team = $r['team']; $project = $r['project'];
                        $haystack = strtolower(($project?->code ?? '').' '.($project?->title ?? '').' '.$team->alias.' '.($r['adviser']?->name ?? '').' '.($r['lead']?->name ?? ''));
                        $bar = ['draft' => 'bg-outline-variant', 'proposed' => 'bg-blue-500', 'revision_requested' => 'bg-rose-500', 'approved_by_adviser' => 'bg-emerald-500'][$r['status']->value];
                    @endphp
                    <li data-row class="relative" data-text="{{ $haystack }}" x-show="{{ in_array('capstone', $r['tracks'], true) ? 'true' : 'false' }} && track === 'capstone' || {{ in_array('system', $r['tracks'], true) ? 'true' : 'false' }} && track === 'system' ? ((status === 'all' || status === '{{ $r['status']->value }}') && ($el.dataset.text.includes(q.trim().toLowerCase())) && (showPast || {{ $r['past'] ? 'false' : 'true' }})) : false">
                        <a href="{{ route('projects.show', $team) }}" class="group relative block h-full overflow-hidden rounded-2xl bg-surface-container-lowest p-space-md pt-space-lg ring-1 ring-outline-variant/40 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-primary/50">
                            <span class="absolute inset-x-0 top-0 h-1.5 {{ $bar }}"></span>
                            <div class="flex items-start justify-between gap-space-sm">
                                <div class="min-w-0">
                                    <div class="font-data-tabular text-data-tabular text-outline">{{ $project?->code ?? 'Not submitted yet' }}</div>
                                    <div class="mt-0.5 font-title-md text-[17px] font-semibold leading-snug text-on-surface transition-colors group-hover:text-primary">{{ $project?->title ?: 'Untitled proposal' }}</div>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 {{ $canMove && $moveTerms->isNotEmpty() ? 'mr-8' : '' }} font-label-sm text-label-sm font-semibold ring-1 ring-outline-variant/60"><span class="h-2 w-2 rounded-full {{ $dots[$r['status']->value] }}"></span>{{ $r['status']->label() }}</span>
                            </div>
                            @if ($r['systemKinds'])<p x-show="track === 'system'" class="mt-1 flex items-center gap-1 font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined text-[16px]">terminal</span>{{ implode(' · ', $r['systemKinds']) }}</p>@endif
                            @if ($project?->client)<p class="mt-1 flex items-center gap-1 font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined text-[16px]">apartment</span>{{ $project->client }}</p>@endif
                            <div class="mt-space-md flex items-center justify-between gap-space-sm border-t border-outline-variant/40 pt-space-sm">
                                <div class="flex min-w-0 items-center gap-space-sm">
                                    <div class="flex -space-x-2">
                                        @foreach ($team->activeMembers->take(4) as $m)
                                            <span title="{{ $m->user->name }}" class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-fixed font-label-sm text-label-sm font-bold text-primary ring-2 ring-surface-container-lowest">{{ mb_strtoupper(mb_substr($m->user->name, 0, 1)) }}</span>
                                        @endforeach
                                    </div>
                                    <div class="min-w-0">
                                        <div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $team->alias }}</div>
                                        <div class="truncate font-body-sm text-body-sm text-secondary">{{ $r['lead']?->name ?? 'No lead' }} · {{ $team->activeMembers->count() }} {{ \Illuminate\Support\Str::plural('member', $team->activeMembers->count()) }}</div>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    @if ($r['adviser'])
                                        <div class="font-label-md text-label-md text-on-surface">{{ $r['adviser']->name }}</div>
                                    @else
                                        <div class="font-label-md text-label-md text-amber-800">No adviser</div>
                                    @endif
                                    <div class="font-body-sm text-body-sm text-secondary">Adviser</div>
                                </div>
                            </div>
                        </a>
                        @if ($canMove && $moveTerms->isNotEmpty())
                            <div class="absolute right-2 top-4 z-10" x-data="{ open: false, to: null }" @keydown.escape.window="open = false; to = null" @click.outside="open = false; to = null">
                                <button type="button" @click="open = ! open; to = null" aria-label="Team options" :aria-expanded="open" class="rounded-full p-1.5 text-secondary hover:bg-surface-container"><span class="material-symbols-outlined text-[20px]">more_vert</span></button>
                                <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 mt-1 w-72 rounded-2xl bg-surface-container-lowest p-space-xs shadow-xl ring-1 ring-outline-variant/40">
                                    <div x-show="! to">
                                        <p class="px-space-sm pb-1 pt-space-xs font-label-sm text-label-sm uppercase tracking-wider text-outline">Move to term</p>
                                        @foreach ($moveTerms->groupBy('track') as $track => $list)
                                            <p class="px-space-sm pt-1 font-label-sm text-label-sm font-semibold text-secondary">{{ \App\Models\Term::TRACKS[$track] ?? $track }}</p>
                                            @foreach ($list as $t)
                                                <button type="button" @click="to = { id: {{ $t->id }}, label: @js($t->fullLabel()) }" class="block w-full rounded-lg px-space-sm py-1.5 text-left font-body-md text-body-md text-on-surface hover:bg-surface-container-low">{{ $t->label }}</button>
                                            @endforeach
                                        @endforeach
                                    </div>
                                    <form x-show="to" x-cloak method="POST" action="{{ route('projects.move', $team) }}" class="p-space-xs">
                                        @csrf
                                        <input type="hidden" name="term_id" :value="to?.id">
                                        <input type="hidden" name="track" :value="track">
                                        <p class="font-body-md text-body-md text-on-surface">Move <strong>{{ $team->alias }}</strong> to <strong x-text="to?.label"></strong>?</p>
                                        <p class="mt-1 font-body-sm text-body-sm text-secondary">Its project and defenses move with it. The team keeps its members.</p>
                                        <div class="mt-space-sm flex justify-end gap-space-xs">
                                            <button type="button" @click="to = null" class="rounded-full px-space-md py-1.5 font-label-md text-label-md font-semibold text-secondary hover:bg-surface-container">Back</button>
                                            <button class="rounded-full bg-primary px-space-md py-1.5 font-label-md text-label-md font-semibold text-on-primary hover:opacity-90">Move</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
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
