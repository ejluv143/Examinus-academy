@php
    use App\Support\SampleReview as Sample;

    $doc = Sample::document();
    $threads = Sample::threads();
    $pct = (int) round($doc['addressed'] / $doc['total_comments'] * 100);
    $tones = [
        'error' => 'bg-error-container text-on-error-container',
        'open' => 'bg-secondary-container text-on-secondary-container',
        'resolved' => 'bg-surface-container text-primary',
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Document Review</x-slot>

    <div class="flex w-full flex-col"
        x-data="{
            filter: 'all',
            state: @js(collect($threads)->mapWithKeys(fn ($t) => [$t['id'] => ['mine' => $t['mine'], 'resolved' => $t['resolved']]])),
            get total() { return Object.keys(this.state).length },
            get mine() { return Object.values(this.state).filter(t => t.mine).length },
            get open() { return Object.values(this.state).filter(t => !t.resolved).length },
            get resolved() { return Object.values(this.state).filter(t => t.resolved).length },
            show(id) { const t = this.state[id]; return this.filter === 'all' || (this.filter === 'mine' && t.mine) || (this.filter === 'open' && !t.resolved) || (this.filter === 'resolved' && t.resolved) },
            toggle(id) { this.state[id].resolved = !this.state[id].resolved },
        }">

        {{-- Review header --}}
        <section class="z-30 flex flex-col gap-space-sm bg-surface-container-lowest px-space-lg py-space-md shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-space-md">
                <div class="flex min-w-0 flex-col">
                    <div class="flex flex-wrap items-center gap-space-xs font-label-sm text-label-sm text-on-surface-variant">
                        <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1 font-medium text-primary transition-colors hover:underline">
                            <span class="material-symbols-outlined text-[16px]">arrow_back</span> Back to projects
                        </a>
                        <span class="text-outline-variant">•</span>
                        <span class="rounded-full bg-secondary-container px-space-xs py-0.5 uppercase text-on-secondary-container">Current version</span>
                        <span class="text-outline-variant">•</span>
                        <span class="font-data-tabular text-outline">SHA-256: {{ $doc['hash'] }}…</span>
                        <span class="rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
                    </div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-space-sm">
                        <h1 class="truncate font-headline-sm text-headline-sm text-on-surface">{{ $doc['file'] }}</h1>
                        <span class="hidden items-center gap-1 font-body-sm text-body-sm text-on-surface-variant md:inline-flex">
                            <span class="material-symbols-outlined text-[16px] text-tertiary">folder_open</span>{{ $doc['project_code'] }} · {{ $doc['project_title'] }}
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs sm:gap-space-sm">
                    <button type="button" class="flex items-center gap-1 rounded-lg bg-surface-container px-space-sm py-1.5 font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container-high">
                        <span class="material-symbols-outlined text-[18px]">bookmark_add</span><span>Save draft comments</span>
                    </button>
                    <button type="button" class="flex items-center gap-1 rounded-lg bg-error-container px-space-sm py-1.5 font-label-md text-label-md text-on-error-container shadow-sm transition-colors hover:bg-error/20">
                        <span class="material-symbols-outlined text-[18px]">replay</span><span>Return for revision</span>
                    </button>
                    <button type="button" class="flex items-center gap-1 rounded-lg bg-primary px-space-md py-1.5 font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary-container">
                        <span class="material-symbols-outlined text-[18px]">verified</span><span>Endorse for defense</span>
                    </button>
                </div>
            </div>
            <div class="flex flex-col justify-between gap-space-xs pt-1 sm:flex-row sm:items-center">
                <div class="flex items-center gap-1.5 rounded-md bg-surface-container px-space-xs py-0.5 font-body-sm text-body-sm text-on-surface-variant">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-primary"></span>
                    <span>Reviewing as <strong class="font-semibold text-on-surface">{{ auth()->user()->name }}</strong> (Panel Chair)</span>
                </div>
                <div class="flex items-center gap-space-sm">
                    <span class="font-data-tabular text-body-sm text-on-surface-variant"><strong class="font-semibold text-primary">{{ $doc['addressed'] }} of {{ $doc['total_comments'] }}</strong> comments addressed • {{ $pct }}%</span>
                    <div class="h-2 w-36 overflow-hidden rounded-full bg-surface-container-high"><div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div></div>
                </div>
            </div>
        </section>

        {{-- Workspace --}}
        <div class="flex min-h-[calc(100vh-12rem)] w-full flex-col gap-0 bg-surface-container-low lg:flex-row">

            {{-- Left: structure --}}
            <aside class="z-20 flex w-full shrink-0 flex-col justify-between bg-surface-container-lowest p-space-md shadow-[1px_0_4px_rgba(0,0,0,0.03)] lg:w-72">
                <div class="space-y-space-md">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-2.5 top-2.5 text-[18px] text-outline">search</span>
                        <input type="text" placeholder="Search manuscript text..." class="w-full rounded-lg border-0 bg-surface-container-low py-1.5 pl-9 pr-3 font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>

                    <div class="space-y-1">
                        <label class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Document history</label>
                        <div class="relative">
                            <select class="w-full cursor-pointer appearance-none rounded-lg border-0 bg-surface-container-low py-1.5 pl-3 pr-8 font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                @foreach (Sample::versions() as $v)<option>{{ $v }}</option>@endforeach
                            </select>
                            <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-2 text-[18px] text-outline">expand_more</span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Manuscript index</span>
                            <span class="font-label-sm text-label-sm font-medium text-primary">{{ $doc['pages'] }} pages</span>
                        </div>
                        <div class="space-y-1 pt-1 font-body-sm text-body-sm">
                            @foreach (Sample::chapters() as [$label, $pages, $state, $openCount])
                                @if ($state === 'active')
                                    <div class="space-y-1 rounded-lg bg-surface-container p-space-xs">
                                        <button type="button" class="flex w-full items-center justify-between text-left font-semibold text-primary">
                                            <span class="truncate">{{ $label }} ({{ $pages }})</span>
                                            <span class="rounded-full bg-secondary-container px-1.5 py-0.5 font-label-sm text-label-sm text-on-secondary-container">{{ $openCount }} open</span>
                                        </button>
                                        <div class="space-y-1 pl-space-sm text-[13px] text-on-surface-variant">
                                            @foreach (Sample::sections() as [$sec, $current])
                                                <a href="#" @class(['block py-0.5 transition-colors hover:text-primary', '-mx-1 rounded bg-surface-container-high/60 px-1 font-semibold text-primary' => $current])>{{ $sec }}</a>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <button type="button" class="flex w-full items-center justify-between rounded-lg p-space-xs text-left text-on-surface-variant transition-colors hover:bg-surface-container">
                                        <span class="truncate">{{ $label }} ({{ $pages }})</span>
                                        @if ($state === 'done')
                                            <span class="material-symbols-outlined text-[18px] text-primary">check_circle</span>
                                        @elseif ($state === 'open')
                                            <span class="rounded-full bg-surface-container-high px-1.5 py-0.5 font-label-sm text-label-sm text-on-surface-variant">{{ $openCount }} open</span>
                                        @else
                                            <span class="material-symbols-outlined text-[18px] text-outline">radio_button_unchecked</span>
                                        @endif
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2 rounded-xl bg-surface-container-low p-space-sm">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm font-semibold uppercase text-on-surface">Reviewer rubric audit</span>
                            <span class="font-label-sm text-label-sm font-bold text-primary">{{ collect(Sample::rubric())->where(1, 'ok')->count() }} / {{ count(Sample::rubric()) }} done</span>
                        </div>
                        <div class="space-y-1.5 font-body-sm text-body-sm">
                            @foreach (Sample::rubric() as [$item, $st])
                                <div @class(['flex items-center justify-between', 'text-on-surface' => $st === 'ok', 'text-error' => $st === 'bad', 'text-on-surface-variant' => $st === 'unknown'])>
                                    <span>{{ $item }}</span>
                                    <span class="material-symbols-outlined text-[16px] {{ $st === 'ok' ? 'text-primary' : '' }} {{ $st === 'unknown' ? 'text-outline' : '' }}">{{ ['ok' => 'task_alt', 'bad' => 'priority_high', 'unknown' => 'help_outline'][$st] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Center: manuscript canvas (sample text; real PDF viewing comes in phase 3) --}}
            <div class="flex flex-1 flex-col items-center overflow-y-auto bg-surface-container p-space-md md:p-space-lg">
                <div class="sticky top-2 z-20 mb-space-lg flex w-full max-w-4xl flex-wrap items-center justify-between gap-space-xs rounded-xl bg-surface-container-lowest/95 p-space-xs shadow-md backdrop-blur-md">
                    <div class="flex items-center gap-1 font-label-md text-label-md text-on-surface-variant">
                        <button type="button" aria-label="First page" class="rounded p-1 text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">first_page</span></button>
                        <button type="button" aria-label="Previous page" class="rounded p-1 text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">chevron_left</span></button>
                        <span class="rounded bg-surface-container-low px-2 py-0.5 font-data-tabular text-body-sm font-semibold text-on-surface">Page {{ $doc['page'] }}</span>
                        <span class="font-body-sm text-body-sm text-outline">of {{ $doc['pages'] }}</span>
                        <button type="button" aria-label="Next page" class="rounded p-1 text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">chevron_right</span></button>
                        <button type="button" aria-label="Last page" class="rounded p-1 text-on-surface transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">last_page</span></button>
                    </div>
                    <div class="flex items-center gap-1 rounded-lg bg-surface-container-low p-0.5">
                        <button type="button" title="Select text" class="rounded bg-primary-container p-1 text-on-primary-container"><span class="material-symbols-outlined text-[18px]">arrow_selector_tool</span></button>
                        <button type="button" title="Highlight" class="rounded p-1 text-on-surface-variant transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">format_ink_highlighter</span></button>
                        <button type="button" title="Add comment" class="rounded p-1 text-on-surface-variant transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">add_comment</span></button>
                    </div>
                    <div class="flex items-center gap-1 text-on-surface-variant">
                        <button type="button" aria-label="Zoom out" class="rounded p-1 transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">remove</span></button>
                        <span class="px-1.5 font-data-tabular text-body-sm font-medium text-on-surface">100%</span>
                        <button type="button" aria-label="Zoom in" class="rounded p-1 transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">add</span></button>
                        <button type="button" title="Fit to width" class="ml-1 rounded p-1 transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">fit_screen</span></button>
                        <button type="button" title="Full screen" class="rounded p-1 transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px]">fullscreen</span></button>
                    </div>
                </div>

                <article class="relative mb-space-xl w-full max-w-4xl rounded-sm bg-surface-container-lowest p-8 text-on-surface shadow-xl selection:bg-secondary-container sm:p-14 md:p-16">
                    <div class="flex items-center justify-between border-b border-surface-container-high pb-4 font-label-sm text-label-sm uppercase tracking-widest text-outline">
                        <span>San Isidro College • School of Information Technology</span>
                        <span>{{ $doc['project_code'] }}</span>
                    </div>
                    <div class="my-6">
                        <span class="font-label-sm text-label-sm font-bold uppercase tracking-wider text-primary">Chapter 3: Methodology</span>
                        <h2 class="mt-1 font-headline-md text-headline-md font-bold text-on-surface">3.2 Secure Multi-Party Aggregation Protocol</h2>
                    </div>
                    <div class="grid grid-cols-1 gap-8 text-justify font-body-md text-body-md leading-relaxed md:grid-cols-2">
                        <div class="space-y-4">
                            <p>In this section we describe the execution flow for secure aggregation over distributed clinical clients. In traditional federated setups, local parameters are computed at each medical center and consolidated by a central orchestrator node.</p>
                            <div class="my-2 space-y-1 rounded-lg bg-surface-container-low p-3 text-left font-data-tabular text-body-sm">
                                <span class="font-bold text-primary">Definition 3.2 (Client sample partition):</span>
                                <p class="italic text-on-surface-variant">Let D_k be the local dataset of institutional node k, for k = 1 … K, with total instances N = n_1 + … + n_K.</p>
                            </div>
                            <div class="relative">
                                <p class="rounded bg-secondary-container/70 p-1.5 text-on-secondary-fixed">"We assume all client nodes maintain synchronous network connectivity without packet drop during gradient broadcast."</p>
                                <span class="absolute -right-2 -top-3 flex items-center gap-1 rounded-full bg-primary px-2 py-0.5 font-label-sm text-label-sm text-on-primary shadow-md"><span class="material-symbols-outlined text-[14px]">chat_bubble</span>Comment #7</span>
                            </div>
                            <p>The aggregation rounds iterate over t = 1 … T. At the end of each step, each client computes gradient estimates over mini-batches of its local data without revealing individual patient records to the coordination proxy.</p>
                        </div>
                        <div class="space-y-4">
                            <p>To protect parameter confidentiality, blinding vectors are added through secret sharing. However, privacy loss accumulates when assessed over long convergence loops:</p>
                            <div class="space-y-1 rounded-lg bg-error-container/40 p-3">
                                <div class="flex items-center gap-1 font-label-sm text-label-sm font-bold uppercase text-error"><span class="material-symbols-outlined text-[16px]">warning</span><span>Comment #10: privacy budget</span></div>
                                <p class="font-data-tabular text-body-sm font-semibold text-on-error-container">ε = 0.5 across 100 rounds without noise injection (σ = 0.0).</p>
                                <p class="text-xs text-on-error-container">The total privacy budget cannot remain constant across sequential composition without added noise.</p>
                            </div>
                            <p>Table 3.1 shows the baseline parameter bounds used in the initial simulations at the two partner institutions.</p>
                            <div class="space-y-2 rounded-lg bg-surface-container-low p-3">
                                <span class="font-label-sm text-label-sm font-semibold uppercase text-outline">Table 3.1: Differential privacy parameters</span>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left font-data-tabular text-body-sm">
                                        <thead><tr class="border-b border-surface-container-high text-outline"><th class="py-1">Param</th><th class="py-1">Site A</th><th class="py-1">Site B</th><th class="py-1">Bounds</th></tr></thead>
                                        <tbody class="text-on-surface">
                                            <tr><td class="py-1 font-semibold">Clip norm C</td><td class="py-1">1.20</td><td class="py-1">1.20</td><td class="py-1 text-primary">≤ 1.50</td></tr>
                                            <tr><td class="py-1 font-semibold">Noise σ</td><td class="py-1">0.85</td><td class="py-1">0.85</td><td class="py-1 text-error">Unverified</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-10 flex items-center justify-between border-t border-surface-container-high pt-10 font-data-tabular text-body-sm text-outline">
                        <span>Capstone defense dossier • {{ config('academy.term_label') }}</span>
                        <span class="font-bold text-on-surface">{{ $doc['page'] }}</span>
                    </div>
                </article>

                <div class="flex w-full max-w-4xl items-center justify-between pb-space-lg font-body-sm text-body-sm text-on-surface-variant">
                    <span>Sample page. The real PDF viewer arrives with the review feature.</span>
                    <button type="button" class="flex items-center gap-1 transition-colors hover:text-primary"><span class="material-symbols-outlined text-[16px]">file_download</span>Download PDF with reviewer notes</button>
                </div>
            </div>

            {{-- Right: comment threads --}}
            <aside class="z-20 flex w-full shrink-0 flex-col justify-between bg-surface-container-lowest p-space-md shadow-[-1px_0_4px_rgba(0,0,0,0.03)] lg:w-96">
                <div class="space-y-space-md overflow-y-auto pr-1">
                    <div class="space-y-space-xs">
                        <div class="flex items-center justify-between">
                            <h2 class="font-title-md text-title-md text-on-surface">Panel Review Threads</h2>
                            <span class="rounded-full bg-primary-container px-2 py-0.5 font-label-sm text-label-sm font-semibold text-on-primary"><span x-text="open"></span> active</span>
                        </div>
                        <div class="flex items-center gap-1 rounded-lg bg-surface-container-low p-1">
                            @foreach (['all' => ['All', 'total'], 'mine' => ['Mine', 'mine'], 'open' => ['Open', 'open'], 'resolved' => ['Resolved', 'resolved']] as $key => [$label, $count])
                                <button type="button" @click="filter = '{{ $key }}'"
                                    :class="filter === '{{ $key }}' ? 'bg-surface-container-lowest text-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                                    class="flex-1 rounded-md py-1 text-center font-label-sm text-label-sm">{{ $label }} (<span x-text="{{ $count }}"></span>)</button>
                            @endforeach
                        </div>
                        <div class="relative">
                            <select class="w-full cursor-pointer appearance-none rounded-lg border-0 bg-surface-container-low py-1.5 pl-3 pr-8 font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                <option>Filter: all panel members ({{ count(Sample::reviewers()) }} reviewers)</option>
                                @foreach (Sample::reviewers() as $rv)<option>{{ $rv }}</option>@endforeach
                            </select>
                            <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-2 text-[18px] text-outline">tune</span>
                        </div>
                    </div>

                    @foreach ($threads as $t)
                        <div x-show="show({{ $t['id'] }})" x-transition.opacity class="space-y-space-sm rounded-xl p-space-sm shadow-sm"
                            :class="state[{{ $t['id'] }}].resolved ? 'bg-surface-container-lowest opacity-90' : 'bg-surface-container-low'">
                            <div class="flex items-start justify-between gap-space-xs">
                                <div class="flex items-center gap-space-xs">
                                    <div class="flex h-7 w-7 items-center justify-center rounded-full bg-tertiary-container text-xs font-bold text-on-tertiary">{{ $t['initials'] }}</div>
                                    <div class="flex flex-col">
                                        <span class="font-label-md text-label-md font-semibold leading-tight text-on-surface">{{ $t['author'] }}</span>
                                        <span class="font-label-sm text-label-sm text-outline">{{ $t['role'] }} • Page {{ $t['page'] }} • {{ $t['when'] }}</span>
                                    </div>
                                </div>
                                <span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold uppercase"
                                    :class="state[{{ $t['id'] }}].resolved ? '{{ $tones['resolved'] }}' : '{{ $t['tone'] === 'resolved' ? $tones['open'] : $tones[$t['tone']] }}'"
                                    x-text="state[{{ $t['id'] }}].resolved ? 'Resolved' : '{{ $t['tone'] === 'resolved' ? 'Open note' : $t['badge'] }}'"></span>
                            </div>

                            @if ($t['quote'])
                                <blockquote class="rounded-lg border-l-2 border-primary bg-surface-container-lowest p-2 text-xs italic text-on-surface-variant">
                                    "{{ $t['quote'] }}"
                                    @if ($t['where'])<div class="mt-1 text-[10px] font-medium not-italic text-outline">Referenced on {{ $t['where'] }}</div>@endif
                                </blockquote>
                            @endif

                            <p class="font-body-sm text-body-sm text-on-surface">{{ $t['body'] }}</p>

                            @if ($t['reply'])
                                <div class="space-y-1.5 rounded-lg bg-surface-container-lowest p-space-xs">
                                    <div class="flex items-center justify-between font-label-sm text-label-sm text-outline">
                                        <div class="flex items-center gap-1.5">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-secondary-container text-[10px] font-bold text-on-secondary-container">{{ $t['reply']['initials'] }}</span>
                                            <span class="font-semibold text-on-surface">{{ $t['reply']['by'] }}</span><span>({{ $t['reply']['role'] }})</span>
                                        </div>
                                        <span>{{ $t['reply']['when'] }}</span>
                                    </div>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $t['reply']['body'] }}</p>
                                </div>
                            @endif

                            <div class="flex items-center justify-between pt-1 font-label-sm text-label-sm">
                                <button type="button" class="flex items-center gap-1 font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[16px]">reply</span>Reply</button>
                                <button type="button" @click="toggle({{ $t['id'] }})" class="rounded px-2 py-1 transition-colors"
                                    :class="state[{{ $t['id'] }}].resolved ? 'bg-surface-container text-on-surface hover:bg-surface-container-high' : 'bg-primary text-on-primary hover:bg-primary-container'"
                                    x-text="state[{{ $t['id'] }}].resolved ? 'Reopen thread' : 'Resolve thread'"></button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-space-sm space-y-space-xs pt-space-md">
                    <div class="flex items-center justify-between font-label-sm text-label-sm text-outline">
                        <span class="flex items-center gap-1 font-medium text-on-surface"><span class="material-symbols-outlined text-[16px] text-primary">edit_note</span>Add comment to page {{ $doc['page'] }}</span>
                    </div>
                    <div class="space-y-2 rounded-xl bg-surface-container-low p-2">
                        <textarea rows="3" placeholder="Type a panel observation, rubric critique, or conditional endorsement note..." class="w-full resize-none border-0 bg-transparent font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-0"></textarea>
                        <div class="flex items-center justify-between border-t border-surface-container-high pt-1">
                            <div class="flex items-center gap-1 text-outline">
                                @foreach (['format_bold' => 'Bold', 'format_italic' => 'Italic', 'code' => 'Code', 'rule' => 'Rubric indicator'] as $icon => $tip)
                                    <button type="button" title="{{ $tip }}" class="p-1 transition-colors hover:text-on-surface"><span class="material-symbols-outlined text-[16px]">{{ $icon }}</span></button>
                                @endforeach
                            </div>
                            <button type="button" class="flex items-center gap-1 rounded-lg bg-primary px-space-sm py-1 font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary-container"><span>Post comment</span><span class="material-symbols-outlined text-[16px]">send</span></button>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
