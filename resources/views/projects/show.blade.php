@php
    $dots = ['draft' => 'bg-outline', 'proposed' => 'bg-blue-500', 'revision_requested' => 'bg-rose-500', 'approved_by_adviser' => 'bg-emerald-500'];
    $started = $uploads->filter(fn ($u) => $u[1])->count();
@endphp

<x-app-layout>
    <x-slot name="title">{{ $team->alias }}</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All projects</a>

        @if (session('status'))<div class="mt-space-md rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-md rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        {{-- Header --}}
        <div class="mt-space-md flex flex-col justify-between gap-space-md lg:flex-row lg:items-end">
            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-x-space-sm font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">
                    <span>{{ $project?->code ?? 'Not submitted yet' }}</span><span class="h-px w-6 bg-outline-variant"></span><span>Team {{ $team->alias }}</span>
                </div>
                <h1 class="mt-space-xs font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">{{ $project?->title ?: 'Untitled proposal' }}</h1>
                @if ($project?->category)<p class="mt-1 font-body-md text-body-md text-secondary">{{ $project->category->label() }}</p>@endif
            </div>
            <span class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold ring-1 ring-outline-variant/60 lg:self-end"><span class="h-2 w-2 rounded-full {{ $dots[$status->value] }}"></span>{{ $status->label() }}</span>
        </div>

        {{-- Milestones --}}
        <section class="mt-space-xl" aria-label="Capstone milestones">
            <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Milestones</h2><span class="font-label-sm text-label-sm text-outline">Research Subject → Capstone 1 → Capstone 2</span></div>
            <ol class="mt-space-sm grid grid-cols-2 gap-1 md:grid-cols-3 xl:grid-cols-6">
                @foreach ($milestones as $m)
                    <li class="border-t-2 pt-space-sm {{ ['done' => 'border-emerald-500', 'active' => 'border-primary', 'waiting' => 'border-outline-variant'][$m['state']] }}">
                        <div class="font-data-tabular text-data-tabular text-outline">Step {{ $m['step'] }} · {{ $m['codes'] }}</div>
                        <div class="mt-0.5 font-label-md text-label-md font-semibold text-on-surface">{{ $m['title'] }}</div>
                        <div class="font-body-sm text-body-sm {{ $m['state'] === 'done' ? 'text-emerald-700' : ($m['state'] === 'active' ? 'text-primary' : 'text-secondary') }}">
                            {{ $m['state'] === 'done' ? 'Done' : ($m['state'] === 'active' ? $m['done'].' of '.$m['total'].' files' : 'Not started') }}
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Latest file --}}
        @if ($latestUpload)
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
                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Proposal</h2>
                    @if ($project && $project->isComplete())
                        <dl class="mt-space-sm space-y-space-md">
                            @foreach ([['scope', 'Scope of the study'], ['limitations', 'Limitations'], ['plan', 'Design and development plan']] as [$field, $label])
                                <div><dt class="font-label-sm text-label-sm uppercase tracking-wider text-outline">{{ $label }}</dt><dd class="rich-text mt-0.5">{{ \App\Support\Markdown::html($project->{$field}) }}</dd></div>
                            @endforeach
                        </dl>
                    @else
                        <p class="mt-space-sm font-body-md text-body-md text-secondary">The team has not finished the proposal yet.</p>
                    @endif
                </section>

                {{-- Deliverables --}}
                <section>
                    <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Deliverables</h2><span class="font-data-tabular text-data-tabular text-secondary">{{ $started }} of {{ $uploads->count() }} files started</span></div>
                    <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                        @foreach ($uploads as [$d, $latest, $versions])
                            <li class="flex items-center gap-space-md py-space-sm">
                                <span class="w-10 shrink-0 font-data-tabular text-data-tabular font-semibold text-outline">{{ $d->value }}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-label-md text-label-md font-semibold text-on-surface">{{ $d->title() }}</div>
                                    <div class="font-body-sm text-body-sm text-secondary">
                                        @if ($latest)v{{ $latest->number }} · {{ $latest->original_name }} · {{ $latest->humanSize() }} · {{ $latest->uploader->name }}, {{ $latest->created_at->format('M j, Y') }}@else Not submitted @endif
                                    </div>
                                </div>
                                @if ($latest)<a href="{{ route('projects.download', $latest) }}" class="flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">download</span>Download</a>@endif
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Activity --}}
                <section>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Activity</h2>
                    @if ($events->isEmpty())
                        <p class="mt-space-sm font-body-md text-body-md text-secondary">Nothing has happened yet.</p>
                    @else
                        <ol class="relative mt-space-sm space-y-space-md border-l border-outline-variant/60 pl-space-lg">
                            @foreach ($events as $e)
                                <li class="relative">
                                    <span class="absolute -left-[31px] top-1.5 h-2.5 w-2.5 rounded-full bg-primary ring-4 ring-surface"></span>
                                    <p class="font-body-md text-body-md text-on-surface"><span class="font-semibold">{{ $e->actor?->name ?? 'System' }}</span> {{ \App\Support\EventLabels::for($e) }}</p>
                                    <p class="font-body-sm text-body-sm text-outline">{{ $e->created_at->format('M j, Y g:i A') }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            <aside class="space-y-space-xl lg:col-span-4">
                @if ($canDecide)
                    <section x-data="{ revise: false }" class="rounded-xl bg-surface-container-low p-space-md">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Your decision</h2>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">The proposal is submitted. Approve it, or send it back with what to change.</p>
                        <form method="POST" action="{{ route('projects.decide', $team) }}" class="mt-space-sm space-y-space-xs">
                            @csrf
                            <div x-show="revise" x-cloak>
                                <label for="note" class="font-label-md text-[13px] font-medium text-on-surface">What should the team change?</label>
                                <textarea id="note" name="note" rows="4" maxlength="2000" :required="revise" class="mt-1 w-full rounded-lg border-0 bg-surface-container-lowest px-space-sm py-space-sm font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('note') }}</textarea>
                            </div>
                            <div class="flex flex-wrap gap-space-xs">
                                <button x-show="! revise" name="decision" value="approve" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md font-medium text-on-primary transition-colors hover:bg-primary">Approve</button>
                                <button x-show="! revise" type="button" @click="revise = true" class="rounded-lg bg-surface-container-lowest px-space-md py-space-xs font-label-md text-label-md font-medium text-on-surface ring-1 ring-outline-variant/60 transition-colors hover:bg-surface-container">Request revision</button>
                                <button x-show="revise" x-cloak name="decision" value="revise" class="rounded-lg bg-error px-space-md py-space-xs font-label-md text-label-md font-medium text-on-error transition-opacity hover:opacity-90">Send back</button>
                                <button x-show="revise" x-cloak type="button" @click="revise = false" class="px-space-md py-space-xs font-label-md text-label-md text-secondary hover:text-on-surface">Cancel</button>
                            </div>
                        </form>
                    </section>
                @endif
                @if ($project?->review_note && $status === \App\Enums\ProjectStatus::RevisionRequested)
                    <section class="rounded-xl bg-rose-50 p-space-md ring-1 ring-rose-200">
                        <h2 class="font-label-md text-label-md font-semibold text-rose-900">Sent back for revision</h2>
                        <p class="mt-1 whitespace-pre-line font-body-md text-body-md text-rose-900">{{ $project->review_note }}</p>
                    </section>
                @endif

                {{-- Adviser --}}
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

        @if ($consultationLog)
            <section class="mt-space-xl" aria-label="Consultations and attendance">
                <div class="flex flex-wrap items-baseline justify-between gap-space-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Consultations and attendance</h2>
                    @if ($adviser && $adviser->is(auth()->user()))
                        <span class="flex gap-space-sm"><a href="{{ route('consultations.export', [$team, 'csv']) }}" data-no-loader class="font-label-md text-label-md font-semibold text-primary hover:underline">Export CSV</a><a href="{{ route('consultations.export', [$team, 'pdf']) }}" data-no-loader class="font-label-md text-label-md font-semibold text-primary hover:underline">Export PDF</a></span>
                    @endif
                </div>
                @include('partials.consultation-log', ['log' => $consultationLog, 'live' => $liveConsultation])
            </section>
        @endif

        @if ($diagrams->isNotEmpty())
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
    </div>
</x-app-layout>
