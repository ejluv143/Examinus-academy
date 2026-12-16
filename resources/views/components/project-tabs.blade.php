{{-- The project's header and tabs. Every page of a project (proposal, submissions, forms, documents, consultations, journal,
     peer evaluation, diagrams) opens under it, so a student works inside one project. --}}
@php
    $term = \App\Models\Term::viewing();
    $team = $term ? auth()->user()->currentTeam($term) : null;
    $project = $team ? app(\App\Services\ProjectService::class)->forTeam($team) : null;
    // Two groups: what the team produces, and how it is going. [label, icon, route, active-match, one-line help, tile colors]
    $groups = [
        'Work' => [
            ['Proposal', 'description', 'student.project.show', 'student.project.*', 'What you will build, for whom', 'bg-blue-100 text-blue-700'],
            ['Submissions', 'upload_file', 'student.submissions.index', 'student.submissions.*', 'Upload each deliverable as a version', 'bg-violet-100 text-violet-700'],
            ['Forms', 'fact_check', 'student.instruments.index', 'student.instruments.*', 'Test and research forms', 'bg-teal-100 text-teal-700'],
            ['Documents', 'article', 'student.documents.index', 'student.documents.*', 'Write and download your papers', 'bg-sky-100 text-sky-700'],
            ['Diagrams', 'account_tree', 'student.diagrams.index', 'student.diagrams.*', 'System diagrams for the panel', 'bg-indigo-100 text-indigo-700'],
        ],
        'Progress' => [
            ['Consultations', 'event_available', 'student.consultations.index', 'student.consultations.*', 'Log meetings with your adviser', 'bg-emerald-100 text-emerald-700'],
            ['Journal', 'edit_note', 'student.journal.index', 'student.journal.*', 'Notes on what you did each week', 'bg-amber-100 text-amber-700'],
            ['Peer review', 'reviews', 'student.peer-evaluation.index', 'student.peer-evaluation.*', 'Rate your teammates', 'bg-rose-100 text-rose-700'],
            ['Evaluation', 'grading', 'student.evaluation.index', 'student.evaluation.*', 'Panel scores, verdict and comments', 'bg-fuchsia-100 text-fuchsia-700'],
        ],
    ];
    $current = collect($groups)->flatten(1)->first(fn ($t) => request()->routeIs($t[3]));
@endphp
@if ($project)
    <div class="mx-auto w-full max-w-6xl px-space-lg pt-space-lg">
        <div class="rounded-[28px] bg-surface-container-lowest shadow-sm ring-1 ring-outline-variant/30">
            {{-- The project as a hero: its name large, the way a workspace would open --}}
            <div class="relative overflow-hidden rounded-t-[28px] bg-gradient-to-br from-primary via-primary to-primary-container px-space-lg pb-space-lg pt-space-md text-on-primary">
                <div class="pointer-events-none absolute -right-12 -top-16 h-52 w-52 rounded-full bg-white/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-20 left-1/3 h-40 w-40 rounded-full bg-white/5 blur-2xl"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-space-sm">
                    <a href="{{ route('student.projects.index') }}" class="inline-flex items-center gap-1 rounded-full bg-white/15 py-1 pl-2 pr-3 font-label-sm text-label-sm font-semibold text-on-primary transition hover:bg-white/25"><span class="material-symbols-outlined text-[16px]">arrow_back</span>All projects</a>
                    <span class="inline-flex items-center gap-1.5 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-on-primary/80"><span class="material-symbols-outlined text-[16px]">groups</span>Team {{ $team->alias }}</span>
                </div>
                <div class="relative mt-space-md flex flex-wrap items-center gap-x-space-md gap-y-space-xs">
                    <h2 class="min-w-0 max-w-full font-heading text-[30px] font-semibold leading-tight tracking-tight">{{ $project->title ?: 'Untitled proposal' }}</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 font-label-md text-label-md font-semibold"><span class="h-2 w-2 rounded-full bg-white"></span>{{ $project->status->label() }}</span>
                </div>
            </div>
            {{-- Where you are, and a menu of every section as cards (icon, name, one line), grouped Work and Progress --}}
            <div class="relative flex items-center justify-between gap-space-sm p-space-sm" x-data="{ open: false }" @keydown.escape.window="open = false">
                <div class="flex items-center gap-2 px-2 font-label-md text-label-md font-semibold text-on-surface">
                    @if ($current)<span class="material-symbols-outlined text-[20px] text-primary" style="font-variation-settings: 'FILL' 1">{{ $current[1] }}</span>{{ $current[0] }}@endif
                </div>
                <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" class="inline-flex items-center gap-1.5 rounded-full bg-primary px-4 py-2 font-label-md text-label-md font-semibold text-on-primary shadow-md transition hover:opacity-90"><span class="material-symbols-outlined text-[18px]">apps</span>Project sections<span class="material-symbols-outlined text-[18px] transition" :class="open && 'rotate-180'">expand_more</span></button>
                <div x-show="open" x-cloak x-transition.opacity @click.outside="open = false" class="absolute right-space-sm top-full z-30 mt-1 w-[min(44rem,calc(100vw-2rem))] rounded-2xl bg-surface-container-lowest p-space-md shadow-xl ring-1 ring-outline-variant/50">
                    @foreach ($groups as $group => $tabs)
                        <div class="px-1 pb-1 {{ $loop->first ? 'pt-0' : 'pt-3' }} font-label-sm text-[11px] font-semibold uppercase tracking-[0.14em] text-outline">{{ $group }}</div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($tabs as [$label, $icon, $route, $match, $help, $tile])
                                @php $on = request()->routeIs($match); @endphp
                                <a href="{{ route($route) }}" @if ($on) aria-current="page" @endif class="flex items-center gap-3 rounded-2xl p-2.5 ring-1 transition {{ $on ? 'bg-primary/5 ring-primary' : 'ring-outline-variant/50 hover:bg-surface-container-low' }}">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tile }}"><span class="material-symbols-outlined text-[22px]">{{ $icon }}</span></span>
                                    <span class="min-w-0"><span class="block font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="block truncate font-body-sm text-body-sm text-secondary">{{ $help }}</span></span>
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
