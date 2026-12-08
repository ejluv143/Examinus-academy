@php
    $dots = ['draft' => 'bg-outline', 'proposed' => 'bg-blue-500', 'revision_requested' => 'bg-rose-500', 'approved_by_adviser' => 'bg-emerald-500'];
    $started = $uploads->filter(fn ($u) => $u[1])->count();
    $docsWaiting = $project?->documents->where('status', 'submitted')->count() ?? 0;
    $formsWaiting = $instruments->filter(fn ($i) => ! $i->review || ! $i->review->reviewed_at)->count();
    $journalsWaiting = $journalEntries->filter(fn ($e) => ! $e->isLocked())->count();
    $finalReady = (bool) $project?->readyForFinalDefense();
    $stateStyle = ['done' => 'bg-emerald-500 text-white', 'active' => 'bg-primary text-on-primary', 'waiting' => 'bg-surface-container-high text-secondary'];
@endphp

<x-app-layout>
    <x-slot name="title">{{ $team->alias }}</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All projects</a>

        @if (session('status'))<div class="mt-space-md rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-md rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        {{-- Header: a banner with the team, the project and where it stands --}}
        <header class="relative mt-space-md overflow-hidden rounded-3xl bg-gradient-to-br from-primary via-primary to-primary-container p-space-lg text-on-primary shadow-sm">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-col justify-between gap-space-md lg:flex-row lg:items-start">
                <div class="max-w-3xl">
                    <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.16em] text-on-primary/80">
                        <span>{{ $project?->code ?? 'Not submitted yet' }}</span><span class="h-px w-6 bg-on-primary/40"></span><span>Team {{ $team->alias }}</span>
                    </div>
                    <h1 class="mt-space-xs font-heading text-[30px] font-semibold leading-tight tracking-tight">{{ $project?->title ?: 'Untitled proposal' }}</h1>
                    @if ($project?->client)<p class="mt-1 flex items-center gap-1.5 font-body-md text-body-md text-on-primary/85"><span class="material-symbols-outlined text-[18px]">apartment</span>Client: {{ $project->client }}</p>@endif
                    @if ($project?->category)<p class="mt-1 font-body-md text-body-md text-on-primary/85">{{ $project->category->label() }}</p>@endif
                </div>
                <span class="inline-flex items-center gap-2 self-start rounded-full bg-white/15 px-3 py-1.5 font-label-md text-label-md font-semibold ring-1 ring-white/30 backdrop-blur"><span class="h-2 w-2 rounded-full {{ $dots[$status->value] }}"></span>{{ $status->label() }}</span>
            </div>
            @if ($fullView)
                <div class="relative mt-space-lg flex flex-wrap gap-x-space-lg gap-y-space-xs font-body-sm text-body-sm text-on-primary/85">
                    <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">supervisor_account</span>{{ $adviser?->name ?? 'No adviser yet' }}</span>
                    <span class="inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">groups</span>{{ $team->activeMembers->count() }} of {{ \App\Models\Team::MAX_MEMBERS }} members</span>
                    @if ($finalReady)<span class="inline-flex items-center gap-1.5 font-semibold text-on-primary"><span class="material-symbols-outlined text-[18px]">event_available</span>Ready for defense schedule</span>@endif
                </div>
            @endif
        </header>

        @if ($fullView)
        {{-- The adviser and the coordinator work from tabs: one job at a time. --}}
        @php $firstStep = collect($milestones)->first(fn ($m) => $m['anchor'] !== 'proposal')['step'] ?? 2; @endphp
        <div x-data="{ tab: sessionStorage.getItem('project-tab-{{ $team->id }}') || 'overview', step: {{ $firstStep }}, view: null, open(t, s = null) { this.tab = t; sessionStorage.setItem('project-tab-{{ $team->id }}', t); if (s) this.step = s; this.view = null; this.$nextTick(() => this.$refs.tabs.scrollIntoView({ behavior: 'smooth', block: 'start' })); } }" x-init="if (['proposal','files','forms','diagrams','journals'].includes(location.hash.slice(1))) tab = location.hash.slice(1)">
            <nav x-ref="tabs" class="sticky top-0 z-30 -mx-space-xs mt-space-lg flex gap-1 overflow-x-auto rounded-2xl bg-surface-container-lowest/90 p-1.5 shadow-sm ring-1 ring-outline-variant/40 backdrop-blur" aria-label="Project sections" role="tablist">
                @foreach ([['overview', 'Overview', 'dashboard', 0], ['proposal', 'Proposal', 'description', $canDecide ? 1 : 0], ['files', 'Files', 'folder_open', $docsWaiting], ['forms', 'Forms', 'fact_check', $formsWaiting], ['diagrams', 'Diagrams', 'account_tree', 0], ['journals', 'Journals', 'edit_note', $journalsWaiting]] as [$key, $label, $icon, $count])
                    <button type="button" role="tab" @click="open('{{ $key }}')" :aria-selected="tab === '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface hover:bg-surface-container'" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-space-md py-space-xs font-label-md text-label-md font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $label }}
                        @if ($count > 0)<span class="rounded-full px-1.5 text-[11px] font-bold leading-5" :class="tab === '{{ $key }}' ? 'bg-white/25 text-on-primary' : 'bg-amber-100 text-amber-900'">{{ $count }}</span>@endif
                    </button>
                @endforeach
            </nav>

            {{-- Overview --}}
            <div x-show="tab === 'overview'" role="tabpanel" class="mt-space-lg grid grid-cols-1 gap-x-space-xl gap-y-space-lg lg:grid-cols-12">
                <div class="space-y-space-lg lg:col-span-8">
                    @php $needs = collect([
                        $canDecide ? ['rule', 'The proposal is waiting for your decision', 'proposal', null] : null,
                        $docsWaiting > 0 ? ['upload_file', $docsWaiting.' '.str('file')->plural($docsWaiting).' to review', 'files', null] : null,
                        $formsWaiting > 0 ? ['fact_check', $formsWaiting.' '.str('form')->plural($formsWaiting).' not reviewed yet', 'forms', null] : null,
                        $finalReady ? ['event_available', 'The final manuscript is approved. The coordinator can schedule the defense.', 'files', 4] : null,
                    ])->filter(); @endphp
                    <section class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" aria-label="Needs your action">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Needs your action</h2>
                        @if ($needs->isEmpty())
                            <p class="mt-space-xs flex items-center gap-2 font-body-md text-body-md text-secondary"><span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>Nothing is waiting for you on this project.</p>
                        @else
                            <ul class="mt-space-sm space-y-space-xs">
                                @foreach ($needs as [$icon, $text, $tabKey, $stepNo])
                                    <li><button type="button" @click="open('{{ $tabKey }}'{{ $stepNo ? ', '.$stepNo : '' }})" class="group flex w-full items-center gap-space-sm rounded-xl bg-amber-50 px-space-md py-space-sm text-left ring-1 ring-amber-200 transition hover:bg-amber-100"><span class="material-symbols-outlined text-[22px] text-amber-700">{{ $icon }}</span><span class="font-label-md text-label-md font-semibold text-amber-950">{{ $text }}</span><span class="material-symbols-outlined ml-auto text-[20px] text-amber-700 transition-transform group-hover:translate-x-0.5">arrow_forward</span></button></li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <section aria-label="Capstone milestones">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Milestones</h2>
                        <ol class="mt-space-sm space-y-space-xs">
                            @foreach ($milestones as $m)
                                <li>
                                    <button type="button" @click="{{ $m['anchor'] === 'proposal' ? "open('proposal')" : "open('files', ".$m['step'].')' }}" class="group flex w-full items-start gap-space-md rounded-2xl bg-surface-container-lowest p-space-md text-left ring-1 ring-outline-variant/40 transition hover:ring-primary/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-label-md text-label-md font-bold {{ $stateStyle[$m['state']] }}">@if ($m['state'] === 'done')<span class="material-symbols-outlined text-[20px]">check</span>@else{{ $m['step'] }}@endif</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-label-md text-label-md font-semibold text-on-surface group-hover:text-primary">{{ $m['title'] }}</span>
                                            <span class="block font-body-sm text-body-sm text-secondary">{{ $m['codes'] }}</span>
                                        </span>
                                        <span class="shrink-0 font-body-sm text-body-sm font-semibold {{ $m['state'] === 'done' ? 'text-emerald-700' : ($m['state'] === 'active' ? 'text-primary' : 'text-secondary') }}">{{ $m['step'] === 4 && $finalReady ? 'Ready for defense schedule' : ($m['state'] === 'done' ? 'Done' : ($m['state'] === 'active' ? $m['done'].' of '.$m['total'].' files' : 'Not started')) }}</span>
                                        <span class="material-symbols-outlined shrink-0 text-[20px] text-outline transition-transform group-hover:translate-x-0.5 group-hover:text-primary">arrow_forward</span>
                                    </button>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                </div>
                <aside class="space-y-space-lg lg:col-span-4">
                {{-- Team --}}
                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Team <span class="font-body-md text-body-md text-secondary">{{ $team->activeMembers->count() }} of {{ \App\Models\Team::MAX_MEMBERS }}</span></h2>
                    <ul class="mt-space-sm space-y-space-sm">
                        @foreach ($team->activeMembers as $m)
                            @php $j = $journals->get($m->id); @endphp
                            <li>
                                <div class="flex items-baseline justify-between gap-space-sm"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}</span><span class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</span></div>
                                <div class="font-body-sm text-body-sm text-outline">{{ $m->user->student_no }} · {{ $j ? $j->entries.' journal '.\Illuminate\Support\Str::plural('entry', $j->entries).', last week of '.\Illuminate\Support\Carbon::parse($j->latest)->format('M j') : 'No journal entries yet' }}</div>
                            </li>
                        @endforeach
                    </ul>
                </section>
                </aside>
            </div>

            {{-- Proposal --}}
            <div x-show="tab === 'proposal'" x-cloak role="tabpanel" class="mt-space-lg grid grid-cols-1 gap-x-space-xl gap-y-space-lg lg:grid-cols-12">
                <div class="space-y-space-xl lg:col-span-8">
                {{-- Proposal --}}
                <section id="proposal" class="scroll-mt-24">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Proposal</h2>
                    <p class="mt-1 font-body-sm text-body-sm text-secondary">What the team wrote, as the student sees it.</p>
                    @php
                        $flagged = $status === \App\Enums\ProjectStatus::RevisionRequested ? ($project?->revision_sections ?? []) : [];
                        $fields = [
                            ['title', 'Project title', $project?->title],
                            ['client', 'Client', $project?->client],
                        ];
                        $long = [['scope', 'Scope of the study'], ['limitations', 'Limitations']];
                    @endphp
                    <dl class="mt-space-sm divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
                        @foreach ($fields as [$key, $label, $value])
                            <div class="grid grid-cols-1 gap-1 px-space-md py-space-sm md:grid-cols-12">
                                <dt class="font-label-sm text-label-sm uppercase tracking-wider text-outline md:col-span-3">{{ $label }}@if (in_array($key, $flagged, true))<span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold normal-case tracking-normal text-rose-800">Sent back</span>@endif</dt>
                                <dd class="font-body-md text-body-md text-on-surface md:col-span-9">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                        @foreach ($long as [$field, $label])
                            <div class="grid grid-cols-1 gap-1 px-space-md py-space-sm md:grid-cols-12">
                                <dt class="font-label-sm text-label-sm uppercase tracking-wider text-outline md:col-span-3">{{ $label }}@if (in_array($field, $flagged, true))<span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold normal-case tracking-normal text-rose-800">Sent back</span>@endif</dt>
                                <dd class="rich-text md:col-span-9">@if (filled($project?->{$field})){{ \App\Support\Markdown::html($project->{$field}) }}@else<span class="text-secondary">—</span>@endif</dd>
                            </div>
                        @endforeach
                    </dl>

                </section>
                </div>
                <aside class="space-y-space-lg lg:col-span-4">
                @if ($canDecide)
                    <section class="rounded-xl bg-surface-container-low p-space-md">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Your decision</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">Leave a comment for the team, then approve the proposal or ask for a revision.</p>
                        <form method="POST" action="{{ route('projects.decide', $team) }}" class="mt-space-sm space-y-space-sm">
                            @csrf
                            <div>
                                <label for="note" class="font-label-md text-[13px] font-medium text-on-surface">Comment</label>
                                <textarea id="note" name="note" rows="4" maxlength="2000" placeholder="e.g. The title is too broad. Name the system and the place it is used." class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('note') }}</textarea>
                            </div>
                            <fieldset>
                                <legend class="font-label-md text-[13px] font-medium text-on-surface">For a revision: which parts?</legend>
                                <div class="mt-1 flex flex-wrap gap-x-space-md gap-y-1">
                                    @foreach (\App\Models\Project::REVISION_SECTIONS as $key => $label)
                                        <label class="inline-flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface"><input type="checkbox" name="sections[]" value="{{ $key }}" @checked(in_array($key, old('sections', []), true)) class="rounded border-outline-variant text-primary focus:ring-primary">{{ $label }}</label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div class="flex flex-wrap gap-space-xs">
                                <button name="decision" value="approve" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Approve</button>
                                <button name="decision" value="revise" class="rounded-lg bg-error px-space-md py-space-xs font-label-md text-label-md font-medium text-on-error transition-opacity hover:opacity-90">Request revision</button>
                            </div>
                        </form>
                    </section>
                @endif
                @if (! $canDecide && $project && in_array($status, [\App\Enums\ProjectStatus::RevisionRequested, \App\Enums\ProjectStatus::ApprovedByAdviser], true) && $project->isAdvisedBy(auth()->user()) && \App\Support\FacultyMode::isAdviser(auth()->user()))
                    <section class="rounded-xl bg-surface-container-low p-space-md">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Your decision</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">
                            @if ($status === \App\Enums\ProjectStatus::RevisionRequested)
                                You sent this back. The Approve and Request revision buttons come back when the team submits it again.
                            @else
                                You approved this proposal. It is locked.
                            @endif
                        </p>
                    </section>
                @endif
                @if ($project?->review_note && $status === \App\Enums\ProjectStatus::ApprovedByAdviser)
                    <section class="rounded-xl bg-emerald-50 p-space-md ring-1 ring-emerald-200">
                        <h2 class="font-label-md text-label-md font-semibold text-emerald-900">Approved with a comment</h2>
                        <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-emerald-900">{{ $project->review_note }}</p>
                    </section>
                @endif
                @if (($project?->review_note || $project?->revision_sections) && $status === \App\Enums\ProjectStatus::RevisionRequested)
                    <section class="rounded-xl bg-rose-50 p-space-md ring-1 ring-rose-200">
                        <h2 class="font-label-md text-label-md font-semibold text-rose-900">Sent back for revision</h2>
                        @if ($project->revision_sections)<p class="mt-1 font-body-md text-body-md font-semibold text-rose-900">Revise: {{ collect($project->revision_sections)->map(fn ($k) => \App\Models\Project::REVISION_SECTIONS[$k] ?? $k)->implode(', ') }}</p>@endif
                        @if ($project->review_note)<p class="mt-1 whitespace-pre-line font-body-md text-body-md text-rose-900">{{ $project->review_note }}</p>@endif
                    </section>
                @endif
                {{-- Adviser --}}
                @unless (\App\Support\FacultyMode::isAdviser(auth()->user()))
                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Adviser</h2>
                    @if ($adviser)
                        <p class="mt-space-sm font-title-md text-[15px] font-semibold text-on-surface">{{ $adviser->name }}</p>
                        <p class="font-body-sm text-body-sm text-secondary">{{ $adviser->email }}</p>
                    @else
                        <p class="mt-space-sm font-body-md text-body-md text-amber-800">No adviser yet.</p>
                    @endif
                    @if ($canAssign)<a href="{{ route('advisers.index') }}" class="mt-space-xs inline-block font-label-md text-label-md font-semibold text-primary hover:underline">{{ $adviser ? 'Change adviser' : 'Assign an adviser' }}</a>@endif
                </section>
                @endunless
                </aside>
            </div>

            {{-- Files --}}
            <div x-show="tab === 'files'" x-cloak role="tabpanel" class="mt-space-lg" aria-label="Files from the team">
                <div class="flex flex-wrap gap-space-xs" role="group" aria-label="Choose a step">
                    @foreach ($milestones as $m)
                        @if ($m['anchor'] !== 'proposal')
                            <button type="button" @click="step = {{ $m['step'] }}; view = null" :class="step === {{ $m['step'] }} ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high'" class="rounded-full px-space-md py-space-xs font-label-md text-label-md font-semibold transition-colors">{{ $m['title'] }}</button>
                        @endif
                    @endforeach
                </div>
                <div class="mt-space-xs">
            {{-- The team's files for a step, opened on this page in the same workspace as Document Reviews (title, download, comments). --}}
            @foreach ($milestones as $m)
                @if ($m['anchor'] !== 'proposal')
                    @php
                        $stepFiles = collect($m['files'])->map(fn ($f) => ['title' => $f[0]->title(), 'id' => $f[1]?->id, 'name' => $f[1]?->original_name, 'url' => $f[1] ? route('reviews.show', ['version' => $f[1], 'embed' => 1]) : null])->values();
                        $firstId = $stepFiles->firstWhere('id', '!=', null)['id'] ?? null;
                    @endphp
                    <div id="milestone-files-{{ $m['step'] }}" x-show="step === {{ $m['step'] }}" x-cloak x-data="{ full: false, files: @js($stepFiles), cur: @js($firstId), current() { return this.files.find(f => f.id === this.cur); } }"
                        @keydown.escape.window="full = false" x-effect="document.body.style.overflow = full ? 'hidden' : ''" x-init="$watch('full', v => $refs.frame?.contentWindow?.postMessage({ panelFull: v }, location.origin))"
                        :class="full ? 'fixed inset-0 z-[60] flex flex-col overflow-hidden bg-surface p-space-sm' : 'mt-space-md rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40'" aria-label="{{ $m['title'] }}: files from the team">
                        <div class="flex flex-wrap items-center justify-between gap-space-sm">
                            <label class="flex items-center gap-space-xs font-label-md text-label-md text-secondary">
                                <span>File</span>
                                <select x-model.number="cur" @change="$refs.frame && current() && ($refs.frame.src = current().url)" class="max-w-[26rem] rounded-lg border-0 bg-surface-container-low py-space-xs pl-space-sm pr-8 font-label-md text-label-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                    <template x-for="(f, n) in files" :key="n"><option :value="f.id" :disabled="! f.id" :selected="f.id === cur" x-text="f.title + (f.id ? ' · ' + f.name : ' (not uploaded yet)')"></option></template>
                                </select>
                            </label>
                            <button type="button" x-show="cur" @click="full = ! full" :aria-pressed="full" class="inline-flex items-center gap-1 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary hover:opacity-90"><span class="material-symbols-outlined text-[18px]" x-text="full ? 'fullscreen_exit' : 'fullscreen'"></span><span x-text="full ? 'Exit full screen' : 'Full screen'"></span></button>
                        </div>
                        <p x-show="! cur" class="mt-space-sm font-body-md text-body-md text-secondary">The team has not uploaded any of these files yet.</p>
                        <template x-if="tab === 'files' && step === {{ $m['step'] }} && cur">
                            <iframe :src="current().url" x-ref="frame" @load="$refs.frame.contentWindow.postMessage({ panelFull: full }, location.origin)" title="The team's file, with comments" :class="full ? 'min-h-0 flex-1' : 'h-[85vh]'" class="mt-space-xs w-full rounded-lg border-0 bg-surface"></iframe>
                        </template>
                    </div>
                @endif
            @endforeach
                </div>
            </div>

            {{-- Forms --}}
            <div x-show="tab === 'forms'" x-cloak role="tabpanel" class="mt-space-lg" aria-label="Test and research forms">
                @if ($instruments->isEmpty())
                    <p class="rounded-2xl bg-surface-container-lowest p-space-lg font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40">The team has not shared any test or research forms yet.</p>
                @else
                    <ul class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                        @foreach ($instruments as $i)
                            <li class="flex flex-col justify-between rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                <div>
                                    <div class="flex items-start justify-between gap-space-sm">
                                        <h3 class="font-label-md text-label-md font-semibold text-on-surface">{{ $i->title }}</h3>
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 font-label-sm text-label-sm font-semibold {{ $i->review?->reviewed_at ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $i->review ? $i->review->label().($i->review->total !== null ? ' · '.rtrim(rtrim(number_format($i->review->total, 2), '0'), '.').' / 100' : '') : 'Not reviewed yet' }}</span>
                                    </div>
                                    <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $i->typeLabel() }} · {{ $i->isUpload() ? 'uploaded file '.$i->original_name : 'filled in the app' }} · shared {{ $i->finalized_at?->diffForHumans() }}</p>
                                </div>
                                <div class="mt-space-md flex flex-wrap items-center gap-x-space-md gap-y-1">
                                    @can('review', $i)<a href="{{ route('instrument-reviews.show', $i) }}" class="inline-flex items-center gap-1 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary hover:opacity-90"><span class="material-symbols-outlined text-[16px]">fact_check</span>Test and score</a>@endcan
                                    <a href="{{ route('instruments.review', $i) }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">forum</span>Comments</a>
                                    @if ($i->isUpload())
                                        <a href="{{ route('instruments.file', $i) }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">download</span>Download</a>
                                    @else
                                        <a href="{{ route('instruments.print', $i) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">print</span>Open / print</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Diagrams --}}
            <div x-show="tab === 'diagrams'" x-cloak role="tabpanel" class="mt-space-lg" aria-label="Diagrams">
                @if ($diagrams->isEmpty())
                    <p class="rounded-2xl bg-surface-container-lowest p-space-lg font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40">The team has not drawn any diagrams yet.</p>
                @else
                    <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Diagrams</h2><a href="{{ route('diagrams.index', ['team' => $team->id]) }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Open full size</a></div>
                    <div class="mt-space-sm grid grid-cols-1 gap-space-md lg:grid-cols-2">
                        @foreach ($diagrams as $d)
                            <figure x-data="{ svg: '', problem: '' }" x-init="academyDiagram(@js($d->source)).then(s => svg = s).catch(e => problem = e.message)" class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                <figcaption class="font-label-md text-label-md font-semibold text-on-surface">{{ $d->title }} <span class="font-body-sm text-body-sm font-normal text-outline">· edited by {{ $d->editor->name }}, {{ $d->updated_at->diffForHumans() }}</span></figcaption>
                                <div class="mt-space-sm overflow-auto [&_svg]:mx-auto [&_svg]:h-auto [&_svg]:max-w-full"><div x-show="svg" x-html="svg"></div><p x-show="problem" x-cloak x-text="problem" class="font-body-sm text-body-sm text-rose-600"></p></div>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Journals --}}
            <div x-show="tab === 'journals'" x-cloak role="tabpanel" class="mt-space-lg" aria-label="Progress journals">
                @if ($journalEntries->isEmpty())
                    <p class="rounded-2xl bg-surface-container-lowest p-space-lg font-body-md text-body-md text-secondary ring-1 ring-outline-variant/40">No journal entries yet.</p>
                @else
                    <p class="font-body-sm text-body-sm text-secondary">Each member's weekly entries (D19). Acknowledging an entry locks it so it can no longer be changed.</p>
                    <ul class="mt-space-sm space-y-space-sm">
                        @foreach ($journalEntries as $e)
                            <li class="rounded-2xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                                <div class="flex flex-wrap items-center justify-between gap-space-sm">
                                    <div><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $e->member->user->name }}</span><span class="font-body-sm text-body-sm text-secondary"> · {{ $e->member->role->label() }}</span></div>
                                    <span class="font-data-tabular text-data-tabular text-secondary">Week of {{ $e->week_of->format('M j, Y') }} · {{ rtrim(rtrim(number_format($e->hours, 1), '0'), '.') }} h</span>
                                </div>
                                <div class="rich-text mt-space-xs">{{ \App\Support\Markdown::html($e->body) }}</div>
                                <div class="mt-space-xs">
                                    @if ($e->isLocked())
                                        <span class="inline-flex items-center gap-1 font-label-md text-label-md text-emerald-700"><span class="material-symbols-outlined text-[16px]">check_circle</span>Acknowledged {{ $e->adviser_ack_at->diffForHumans() }}</span>
                                    @elseif ($project && $project->isAdvisedBy(auth()->user()))
                                        <form method="POST" action="{{ route('journals.acknowledge', $e) }}">@csrf<button class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface transition-colors hover:bg-surface-container-high">Acknowledge</button></form>
                                    @else
                                        <span class="font-label-md text-label-md text-amber-800">Not acknowledged yet</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        @else
            {{-- A panel member reads the team's work right here: each button opens it below, on this page. --}}
            <div x-data="{ tab: null }" class="mt-space-xl">
                <nav class="grid grid-cols-1 gap-space-md {{ $panel['score'] ? 'md:grid-cols-2 xl:grid-cols-4' : 'md:grid-cols-3' }}" aria-label="The team's work for the defense">
                    @foreach ($panel['tabs'] as $t)
                        <button type="button" @if ($t['ready']) @click="tab = (tab === '{{ $t['key'] }}' ? null : '{{ $t['key'] }}')" :aria-expanded="tab === '{{ $t['key'] }}'" aria-controls="panel-{{ $t['key'] }}" @else disabled aria-disabled="true" @endif
                            class="group flex w-full items-center gap-space-md rounded-xl p-space-md text-left ring-1 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $t['ready'] ? 'bg-surface-container-lowest ring-outline-variant/40 hover:bg-surface-container-low hover:ring-primary/50' : 'cursor-not-allowed bg-surface-container-low opacity-70 ring-outline-variant/30' }}"
                            @if ($t['ready']) :class="tab === '{{ $t['key'] }}' ? '!bg-surface-container-low !ring-2 !ring-primary' : ''" @endif>
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $t['ready'] ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-secondary' }}"><span class="material-symbols-outlined text-[26px]">{{ $t['icon'] }}</span></span>
                            <span class="min-w-0"><span class="block font-label-md text-label-md font-semibold text-on-surface">{{ $t['label'] }}</span><span class="block truncate font-body-sm text-body-sm text-secondary">{{ $t['stat'] }}</span></span>
                            @if ($t['ready'])<span class="material-symbols-outlined ml-auto text-[22px] text-outline transition" :class="tab === '{{ $t['key'] }}' ? 'rotate-180 text-primary' : ''">expand_more</span>@endif
                        </button>
                    @endforeach
                    @if ($panel['score'])
                        <button type="button" @click="tab = (tab === 'score' ? null : 'score')" :aria-expanded="tab === 'score'" aria-controls="panel-score"
                            class="group flex w-full items-center gap-space-md rounded-xl bg-surface-container-lowest p-space-md text-left ring-1 ring-outline-variant/40 transition hover:bg-surface-container-low hover:ring-primary/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary" :class="tab === 'score' ? '!bg-surface-container-low !ring-2 !ring-primary' : ''">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[26px]">grading</span></span>
                            <span class="min-w-0"><span class="block font-label-md text-label-md font-semibold text-on-surface">Score sheet</span><span class="block truncate font-body-sm text-body-sm text-secondary">{{ $panel['score']['stat'] }}</span></span>
                            <span class="material-symbols-outlined ml-auto text-[22px] text-outline transition" :class="tab === 'score' ? 'rotate-180 text-primary' : ''">expand_more</span>
                        </button>
                    @endif
                </nav>

                {{-- The score sheet: the same form as the Score Sheets page, opened here and loaded only when it is opened. --}}
                @if ($panel['score'])
                    <section id="panel-score" x-show="tab === 'score'" x-cloak x-data="{ loaded: false }" x-effect="if (tab === 'score') loaded = true" class="mt-space-md overflow-hidden rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40" aria-label="Score sheet">
                        <template x-if="loaded"><iframe src="{{ $panel['score']['url'] }}?embed=1" title="Score sheet" class="h-[85vh] w-full bg-surface-container-lowest"></iframe></template>
                    </section>
                @endif

                {{-- The submitted document with its comments: the same workspace as Document Reviews, opened here, loaded only when it is opened. --}}
                @if ($panel['version'])
                    @php
                        $pv = $panel['version'];
                    @endphp
                    <section id="panel-doc" x-show="tab === 'doc'" x-cloak x-data="{ full: false, files: @js($panel['files']), cur: @js($pv->id),
                                chapters: { 'Research Subject': 'Chapters 1–3', 'Capstone 1': 'Chapter 4', 'Capstone 2': 'Chapters 1–5' },
                                groups() { const g = []; for (const f of this.files) { let x = g.find(y => y.stage === f.stage); if (! x) g.push(x = { stage: f.stage, items: [] }); x.items.push(f); } return g; },
                                current() { return this.files.find(f => f.id === this.cur); } }" @keydown.escape.window="full = false" x-effect="document.body.style.overflow = full ? 'hidden' : ''" x-init="$watch('full', v => $refs.frame?.contentWindow?.postMessage({ panelFull: v }, location.origin))"
                        :class="full ? 'fixed inset-0 z-[60] flex flex-col overflow-hidden bg-surface p-space-sm' : 'mt-space-md rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40'" aria-label="The submitted document">
                        {{-- Files by stage, as on the student's Submissions page. The workspace inside shows the title, download and comments. --}}
                        <div class="flex flex-wrap items-center justify-between gap-space-sm">
                            <label class="flex items-center gap-space-xs font-label-md text-label-md text-secondary">
                                <span>File</span>
                                <select x-model.number="cur" @change="$refs.frame.src = current().url" class="max-w-[22rem] rounded-lg border-0 bg-surface-container-low py-space-xs pl-space-sm pr-8 font-label-md text-label-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                    <template x-for="g in groups()" :key="g.stage"><optgroup :label="g.stage + (chapters[g.stage] ? ' · ' + chapters[g.stage] : '')"><template x-for="f in g.items" :key="f.id"><option :value="f.id" :selected="f.id === cur" x-text="f.code + ' · ' + f.title"></option></template></optgroup></template>
                                </select>
                            </label>
                            <button type="button" @click="full = ! full" :aria-pressed="full" class="inline-flex items-center gap-1 rounded-lg bg-primary px-space-md py-space-xs font-label-md text-label-md font-semibold text-on-primary hover:opacity-90"><span class="material-symbols-outlined text-[18px]" x-text="full ? 'fullscreen_exit' : 'fullscreen'"></span><span x-text="full ? 'Exit full screen' : 'Full screen'"></span></button>
                        </div>
                        <template x-if="tab === 'doc'">
                            <iframe src="{{ route('reviews.show', ['version' => $pv, 'embed' => 1]) }}" x-ref="frame" @load="$refs.frame.contentWindow.postMessage({ panelFull: full }, location.origin)" title="{{ $pv->original_name }}, with comments" :class="full ? 'min-h-0 flex-1' : 'h-[85vh]'" class="mt-space-xs w-full rounded-lg border-0 bg-surface"></iframe>
                        </template>
                    </section>
                @endif

                {{-- The test and research results --}}
                @if ($instruments->isNotEmpty())
                    <section id="panel-results" x-show="tab === 'results'" x-cloak aria-label="Test and research results">
                        @include('projects._results', ['instruments' => $instruments, 'resultScores' => $resultScores])
                    </section>
                @endif

                {{-- The system diagram, drawn here with zoom --}}
                @if ($panel['diagrams'])
                    <section id="panel-diagram" x-show="tab === 'diagram'" x-cloak class="mt-space-md rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40" aria-label="System diagram"
                        x-data="{ list: @js($panel['diagrams']), i: 0, svg: '', problem: '', zoom: 1, x: 0, y: 0, drag: null, loaded: -1,
                            get d() { return this.list[this.i]; },
                            async draw() { if (this.loaded === this.i) return; this.loaded = this.i; this.svg = ''; this.problem = ''; this.fit(); try { this.svg = await academyDiagram(this.d.source); } catch (e) { this.problem = e.message; } },
                            fit() { this.zoom = 1; this.x = 0; this.y = 0; },
                            zoomTo(next, px, py) { next = Math.min(8, Math.max(0.5, next)); const k = next / this.zoom; this.x = px - (px - this.x) * k; this.y = py - (py - this.y) * k; this.zoom = next; },
                            wheel(e) { const r = e.currentTarget.getBoundingClientRect(); this.zoomTo(this.zoom * Math.exp(-e.deltaY / 700), e.clientX - r.left, e.clientY - r.top); },
                            step(f) { const r = this.$refs.frame.getBoundingClientRect(); this.zoomTo(this.zoom * f, r.width / 2, r.height / 2); } }"
                        x-effect="if (tab === 'diagram') draw()">
                        <div class="flex flex-wrap items-center justify-between gap-space-sm">
                            <div class="min-w-0"><h2 class="font-headline-sm text-headline-sm text-on-surface" x-text="d.title"></h2><p class="font-body-sm text-body-sm text-secondary" x-text="d.kind + (d.by ? ' · edited by ' + d.by : '') + (d.at ? ' · ' + d.at : '')"></p></div>
                            <div class="flex items-center gap-space-sm">
                                <template x-if="list.length > 1"><div class="flex flex-wrap gap-1" role="group" aria-label="Choose a diagram"><template x-for="(item, n) in list" :key="item.id"><button type="button" @click="i = n; draw()" class="rounded-full px-3 py-1 font-label-md text-label-md font-semibold" :class="i === n ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high'" x-text="item.title"></button></template></div></template>
                                <div x-show="svg" class="flex items-center gap-1 rounded-lg bg-surface-container-low p-0.5" role="group" aria-label="Zoom">
                                    <button type="button" @click="step(0.8)" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-container" aria-label="Zoom out"><span class="material-symbols-outlined text-[18px]">remove</span></button>
                                    <span class="w-12 text-center font-data-tabular text-data-tabular text-secondary" x-text="Math.round(zoom * 100) + '%'"></span>
                                    <button type="button" @click="step(1.25)" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-container" aria-label="Zoom in"><span class="material-symbols-outlined text-[18px]">add</span></button>
                                    <button type="button" @click="fit()" class="rounded-md px-2 py-1 font-label-md text-label-md font-medium text-on-surface hover:bg-surface-container">Fit</button>
                                </div>
                            </div>
                        </div>
                        <div x-ref="frame" @wheel.prevent="wheel($event)" @mousedown.prevent="drag = { x: $event.clientX - x, y: $event.clientY - y }" @mousemove.window="if (drag) { x = $event.clientX - drag.x; y = $event.clientY - drag.y }" @mouseup.window="drag = null" @dblclick="fit()" :class="drag ? 'cursor-grabbing' : 'cursor-grab'" class="relative mt-space-sm h-[70vh] overflow-hidden rounded-lg bg-surface-container-low">
                            <div x-show="svg" x-html="svg" :style="`transform: translate(${x}px, ${y}px) scale(${zoom}); transform-origin: 0 0`" class="h-full [&_svg]:h-full [&_svg]:w-full [&_svg]:!max-w-none"></div>
                            <p x-show="svg" class="pointer-events-none absolute bottom-2 left-1/2 -translate-x-1/2 rounded-full bg-on-surface/70 px-3 py-1 font-body-sm text-[12px] text-surface">Scroll to zoom · drag to move · double-click to fit</p>
                            <p x-show="problem" x-cloak x-text="problem" class="p-space-md font-body-sm text-body-sm text-rose-600"></p>
                            <p x-show="! svg && ! problem" class="p-space-md font-body-sm text-body-sm text-secondary">Drawing the diagram…</p>
                        </div>
                    </section>
                @endif
            </div>
        @endif

        {{-- The adviser and the coordinator follow the whole project. A panel member reads the three things above and nothing else. --}}
        @if ($fullView)
        {{-- Latest file --}}
        @if ($latestUpload && ! \App\Support\FacultyMode::isAdviser(auth()->user()))
            <section class="mt-space-xl flex flex-col justify-between gap-space-sm rounded-xl bg-surface-container-low p-space-md md:flex-row md:items-center" aria-label="Latest upload">
                <div class="min-w-0">
                    <div class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Latest upload</div>
                    <div class="mt-0.5 truncate font-label-md text-label-md font-semibold text-on-surface">{{ $latestUpload->original_name }}</div>
                    <div class="font-body-sm text-body-sm text-secondary">{{ $latestUpload->document->deliverable->value }} · v{{ $latestUpload->number }} · {{ $latestUpload->humanSize() }} · {{ $latestUpload->uploader->name }}, {{ $latestUpload->created_at->diffForHumans() }} · SHA-256 {{ substr($latestUpload->sha256, 0, 8) }}…</div>
                </div>
                <a href="{{ route('projects.download', $latestUpload) }}" class="flex shrink-0 items-center gap-1 rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary"><span class="material-symbols-outlined text-[18px]">download</span>Download</a>
            </section>
        @endif

        <div class="mt-space-xl grid grid-cols-1 gap-x-space-xl gap-y-space-xl lg:grid-cols-12">
            <div class="space-y-space-xl lg:col-span-8">

                {{-- Proposal --}}
                <section id="proposal" class="scroll-mt-24">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Proposal</h2>
                    <p class="mt-1 font-body-sm text-body-sm text-secondary">What the team wrote, as the student sees it.</p>
                    @php
                        $flagged = $status === \App\Enums\ProjectStatus::RevisionRequested ? ($project?->revision_sections ?? []) : [];
                        $fields = [
                            ['title', 'Project title', $project?->title],
                            ['client', 'Client', $project?->client],
                        ];
                        $long = [['scope', 'Scope of the study'], ['limitations', 'Limitations']];
                    @endphp
                    <dl class="mt-space-sm divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
                        @foreach ($fields as [$key, $label, $value])
                            <div class="grid grid-cols-1 gap-1 px-space-md py-space-sm md:grid-cols-12">
                                <dt class="font-label-sm text-label-sm uppercase tracking-wider text-outline md:col-span-3">{{ $label }}@if (in_array($key, $flagged, true))<span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold normal-case tracking-normal text-rose-800">Sent back</span>@endif</dt>
                                <dd class="font-body-md text-body-md text-on-surface md:col-span-9">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                        @foreach ($long as [$field, $label])
                            <div class="grid grid-cols-1 gap-1 px-space-md py-space-sm md:grid-cols-12">
                                <dt class="font-label-sm text-label-sm uppercase tracking-wider text-outline md:col-span-3">{{ $label }}@if (in_array($field, $flagged, true))<span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold normal-case tracking-normal text-rose-800">Sent back</span>@endif</dt>
                                <dd class="rich-text md:col-span-9">@if (filled($project?->{$field})){{ \App\Support\Markdown::html($project->{$field}) }}@else<span class="text-secondary">—</span>@endif</dd>
                            </div>
                        @endforeach
                        @foreach ([['Framework or language', $project?->tech_framework, '—'], ['Database', $project?->tech_database, '—'], ['IoT controllers', $project?->tech_controllers, 'Not used'], ['Sensors', $project?->tech_sensors, 'Not used']] as [$label, $value, $none])
                            <div class="grid grid-cols-1 gap-1 px-space-md py-space-sm md:grid-cols-12">
                                <dt class="font-label-sm text-label-sm uppercase tracking-wider text-outline md:col-span-3">{{ $label }}@if (in_array('technology', $flagged, true))<span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold normal-case tracking-normal text-rose-800">Sent back</span>@endif</dt>
                                <dd class="font-body-md text-body-md text-on-surface md:col-span-9">{{ $value ?: $none }}</dd>
                            </div>
                        @endforeach
                    </dl>

                </section>


                {{-- Activity --}}
                {{-- The adviser works from Form Reviews and the journals; the forms list and the activity log stay with the coordinator. --}}
                @unless (\App\Support\FacultyMode::isAdviser(auth()->user()))
                @if ($instruments->isNotEmpty())
                    <section id="forms" aria-label="Test and research forms" class="scroll-mt-24">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Test &amp; research forms</h2>
                        <ul class="mt-space-sm divide-y divide-outline-variant/40 rounded-xl bg-surface-container-lowest ring-1 ring-outline-variant/40">
                            @foreach ($instruments as $i)
                                <li class="flex flex-col justify-between gap-space-xs p-space-md md:flex-row md:items-center">
                                    <div class="min-w-0">
                                        <div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $i->title }}</div>
                                        <div class="font-body-sm text-body-sm text-secondary">{{ $i->typeLabel() }} · {{ $i->isUpload() ? 'uploaded file '.$i->original_name : 'filled in the app' }} · shared {{ $i->finalized_at?->diffForHumans() }} · <span class="font-semibold">{{ $i->review ? $i->review->label() : 'Not reviewed yet' }}{{ $i->review?->total !== null ? ' · '.rtrim(rtrim(number_format($i->review->total, 2), '0'), '.').' / 100' : '' }}</span></div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-space-md">
                                    <a href="{{ route('instruments.review', $i) }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">forum</span>Review</a>
                                    @can('review', $i)<a href="{{ route('instrument-reviews.show', $i) }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">fact_check</span>Test and score</a>@endcan
                                    @if ($i->isUpload())
                                        <a href="{{ route('instruments.file', $i) }}" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">download</span>Download</a>
                                    @else
                                        <a href="{{ route('instruments.print', $i) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">print</span>Open / print</a>
                                    @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                @endunless
            </div>

            <aside class="space-y-space-xl lg:col-span-4">
                @if ($canDecide)
                    <section class="rounded-xl bg-surface-container-low p-space-md">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Your decision</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">Leave a comment for the team, then approve the proposal or ask for a revision.</p>
                        <form method="POST" action="{{ route('projects.decide', $team) }}" class="mt-space-sm space-y-space-sm">
                            @csrf
                            <div>
                                <label for="note" class="font-label-md text-[13px] font-medium text-on-surface">Comment</label>
                                <textarea id="note" name="note" rows="4" maxlength="2000" placeholder="e.g. The title is too broad. Name the system and the place it is used." class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('note') }}</textarea>
                            </div>
                            <fieldset>
                                <legend class="font-label-md text-[13px] font-medium text-on-surface">For a revision: which parts?</legend>
                                <div class="mt-1 flex flex-wrap gap-x-space-md gap-y-1">
                                    @foreach (\App\Models\Project::REVISION_SECTIONS as $key => $label)
                                        <label class="inline-flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface"><input type="checkbox" name="sections[]" value="{{ $key }}" @checked(in_array($key, old('sections', []), true)) class="rounded border-outline-variant text-primary focus:ring-primary">{{ $label }}</label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div class="flex flex-wrap gap-space-xs">
                                <button name="decision" value="approve" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Approve</button>
                                <button name="decision" value="revise" class="rounded-lg bg-error px-space-md py-space-xs font-label-md text-label-md font-medium text-on-error transition-opacity hover:opacity-90">Request revision</button>
                            </div>
                        </form>
                    </section>
                @endif
                @if (! $canDecide && $project && in_array($status, [\App\Enums\ProjectStatus::RevisionRequested, \App\Enums\ProjectStatus::ApprovedByAdviser], true) && $project->isAdvisedBy(auth()->user()) && \App\Support\FacultyMode::isAdviser(auth()->user()))
                    <section class="rounded-xl bg-surface-container-low p-space-md">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Your decision</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">
                            @if ($status === \App\Enums\ProjectStatus::RevisionRequested)
                                You sent this back. The Approve and Request revision buttons come back when the team submits it again.
                            @else
                                You approved this proposal. It is locked.
                            @endif
                        </p>
                    </section>
                @endif
                @if ($project?->review_note && $status === \App\Enums\ProjectStatus::ApprovedByAdviser)
                    <section class="rounded-xl bg-emerald-50 p-space-md ring-1 ring-emerald-200">
                        <h2 class="font-label-md text-label-md font-semibold text-emerald-900">Approved with a comment</h2>
                        <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-emerald-900">{{ $project->review_note }}</p>
                    </section>
                @endif
                @if (($project?->review_note || $project?->revision_sections) && $status === \App\Enums\ProjectStatus::RevisionRequested)
                    <section class="rounded-xl bg-rose-50 p-space-md ring-1 ring-rose-200">
                        <h2 class="font-label-md text-label-md font-semibold text-rose-900">Sent back for revision</h2>
                        @if ($project->revision_sections)<p class="mt-1 font-body-md text-body-md font-semibold text-rose-900">Revise: {{ collect($project->revision_sections)->map(fn ($k) => \App\Models\Project::REVISION_SECTIONS[$k] ?? $k)->implode(', ') }}</p>@endif
                        @if ($project->review_note)<p class="mt-1 whitespace-pre-line font-body-md text-body-md text-rose-900">{{ $project->review_note }}</p>@endif
                    </section>
                @endif

                {{-- Adviser --}}
                @unless (\App\Support\FacultyMode::isAdviser(auth()->user()))
                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Adviser</h2>
                    @if ($adviser)
                        <p class="mt-space-sm font-title-md text-[15px] font-semibold text-on-surface">{{ $adviser->name }}</p>
                        <p class="font-body-sm text-body-sm text-secondary">{{ $adviser->email }}</p>
                    @else
                        <p class="mt-space-sm font-body-md text-body-md text-amber-800">No adviser yet.</p>
                    @endif
                    @if ($canAssign)<a href="{{ route('advisers.index') }}" class="mt-space-xs inline-block font-label-md text-label-md font-semibold text-primary hover:underline">{{ $adviser ? 'Change adviser' : 'Assign an adviser' }}</a>@endif
                </section>
                @endunless

                {{-- Team --}}
                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Team <span class="font-body-md text-body-md text-secondary">{{ $team->activeMembers->count() }} of {{ \App\Models\Team::MAX_MEMBERS }}</span></h2>
                    <ul class="mt-space-sm space-y-space-sm">
                        @foreach ($team->activeMembers as $m)
                            @php $j = $journals->get($m->id); @endphp
                            <li>
                                <div class="flex items-baseline justify-between gap-space-sm"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $m->user->name }}</span><span class="font-body-sm text-body-sm text-secondary">{{ $m->role->label() }}</span></div>
                                <div class="font-body-sm text-body-sm text-outline">{{ $m->user->student_no }} · {{ $j ? $j->entries.' journal '.\Illuminate\Support\Str::plural('entry', $j->entries).', last week of '.\Illuminate\Support\Carbon::parse($j->latest)->format('M j') : 'No journal entries yet' }}</div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Panel and defense</h2>
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">Not scheduled yet. Panels and defense dates come with the defense screens.</p>
                </section>
            </aside>
        </div>

        @if ($diagrams->isNotEmpty() && ! \App\Support\FacultyMode::isAdviser(auth()->user()))
            <section class="mt-space-xl" aria-label="Diagrams">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Diagrams</h2><a href="{{ route('diagrams.index', ['team' => $team->id]) }}" class="font-label-md text-label-md font-semibold text-primary hover:underline">Open full size</a></div>
                <div class="mt-space-sm grid grid-cols-1 gap-space-md lg:grid-cols-2">
                    @foreach ($diagrams as $d)
                        <figure x-data="{ svg: '', problem: '' }" x-init="academyDiagram(@js($d->source)).then(s => svg = s).catch(e => problem = e.message)" class="rounded-xl bg-surface-container-lowest p-space-md ring-1 ring-outline-variant/40">
                            <figcaption class="font-label-md text-label-md font-semibold text-on-surface">{{ $d->title }} <span class="font-body-sm text-body-sm font-normal text-outline">· edited by {{ $d->editor->name }}, {{ $d->updated_at->diffForHumans() }}</span></figcaption>
                            <div class="mt-space-sm overflow-auto [&_svg]:mx-auto [&_svg]:h-auto [&_svg]:max-w-full"><div x-show="svg" x-html="svg"></div><p x-show="problem" x-cloak x-text="problem" class="font-body-sm text-body-sm text-rose-600"></p></div>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
        @endif
    </div>
</x-app-layout>
