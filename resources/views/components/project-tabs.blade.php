{{-- The project's header and tabs. Every page of a project (proposal, submissions, forms, documents, consultations, journal,
     peer evaluation, diagrams) opens under it, so a student works inside one project. --}}
@php
    $term = \App\Models\Term::viewing();
    $team = $term ? auth()->user()->currentTeam($term) : null;
    $project = $team ? app(\App\Services\ProjectService::class)->forTeam($team) : null;
    $tabs = [
        ['Proposal', 'description', 'student.project.show', 'student.project.*'],
        ['Submissions', 'upload_file', 'student.submissions.index', 'student.submissions.*'],
        ['Forms', 'fact_check', 'student.instruments.index', 'student.instruments.*'],
        ['Documents', 'article', 'student.documents.index', 'student.documents.*'],
        ['Consultations', 'event_available', 'student.consultations.index', 'student.consultations.*'],
        ['Journal', 'edit_note', 'student.journal.index', 'student.journal.*'],
        ['Peer review', 'reviews', 'student.peer-evaluation.index', 'student.peer-evaluation.*'],
        ['Diagrams', 'account_tree', 'student.diagrams.index', 'student.diagrams.*'],
    ];
@endphp
@if ($project)
    <div class="mx-auto w-full max-w-6xl px-space-lg pt-space-lg">
        <div class="overflow-hidden rounded-[28px] bg-surface-container-lowest shadow-sm ring-1 ring-outline-variant/30">
            {{-- The project as a hero: its name large, the way a workspace would open --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-primary via-primary to-primary-container px-space-lg pb-space-lg pt-space-md text-on-primary">
                <div class="pointer-events-none absolute -right-12 -top-16 h-52 w-52 rounded-full bg-white/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-20 left-1/3 h-40 w-40 rounded-full bg-white/5 blur-2xl"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-space-sm">
                    <a href="{{ route('student.projects.index') }}" class="inline-flex items-center gap-1 rounded-full bg-white/15 py-1 pl-2 pr-3 font-label-sm text-label-sm font-semibold text-on-primary transition hover:bg-white/25"><span class="material-symbols-outlined text-[16px]">arrow_back</span>All projects</a>
                    <span class="inline-flex items-center gap-1.5 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-on-primary/80"><span class="material-symbols-outlined text-[16px]">groups</span>Team {{ $team->alias }}</span>
                </div>
                <div class="relative mt-space-md flex flex-wrap items-center gap-x-space-md gap-y-space-xs">
                    <h2 class="min-w-0 max-w-full font-heading text-[30px] font-semibold leading-tight tracking-tight">{{ $project->title ?: 'Untitled proposal' }}</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 font-label-md text-label-md font-semibold"><span class="h-2 w-2 rounded-full bg-white"></span>{{ $project->status->label() }}</span>
                    @php $evalOn = request()->routeIs('student.evaluation.*'); @endphp
                    <a href="{{ route('student.panel-comments') }}" target="_blank" class="ml-auto inline-flex items-center gap-1.5 rounded-full bg-white/15 px-4 py-2 font-label-md text-label-md font-semibold text-on-primary transition hover:bg-white/25"><span class="material-symbols-outlined text-[18px]">forum</span>Panel comments</a>
                    <a href="{{ route('student.evaluation.index') }}" @if ($evalOn) aria-current="page" @endif class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 font-label-md text-label-md font-semibold transition {{ $evalOn ? 'bg-white text-primary shadow-md' : 'bg-white/15 text-on-primary hover:bg-white/25' }}"><span class="material-symbols-outlined text-[18px]" @if ($evalOn) style="font-variation-settings: 'FILL' 1" @endif>grading</span>Evaluation</a>
                </div>
            </div>
            {{-- A dock of pills: one row that spreads across the card; scrolls sideways on narrow screens instead of orphaning a tab --}}
            <nav aria-label="Project" class="flex flex-nowrap justify-between gap-1 overflow-x-auto p-space-sm [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($tabs as [$label, $icon, $route, $match])
                    @php $on = request()->routeIs($match); @endphp
                    <a href="{{ route($route) }}" @if ($on) aria-current="page" @endif class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-2 font-label-md text-label-md transition {{ $on ? 'bg-primary font-semibold text-on-primary shadow-md' : 'text-secondary hover:bg-surface-container hover:text-on-surface' }}"><span class="material-symbols-outlined text-[18px]" @if ($on) style="font-variation-settings: 'FILL' 1" @endif>{{ $icon }}</span>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </div>
@endif
