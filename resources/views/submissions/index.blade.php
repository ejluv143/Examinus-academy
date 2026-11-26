@php
    use App\Support\SampleSubmissions as Sample;

    $rows = Sample::rows();
    $counts = Sample::stageCounts($rows);
    $project = Sample::project();
    $required = collect($rows)->filter(fn ($r) => $r[4] !== 'not_due');
    $accepted = $required->filter(fn ($r) => in_array($r[4], ['accepted', 'received'], true))->count();
    $pct = (int) round($accepted / max(1, $required->count()) * 100);
@endphp

<x-app-layout>
    <x-slot name="title">Submissions</x-slot>

    <div class="relative w-full space-y-space-lg overflow-hidden px-space-md py-space-lg lg:px-space-xl"
        x-data="{ stage: 'all', q: '', drawer: false, visible: {{ count($rows) }},
            count() { this.$nextTick(() => { this.visible = [...this.$root.querySelectorAll('tbody tr[data-row]')].filter(r => r.style.display !== 'none').length }) } }"
        x-effect="stage; q; count()"
        @keydown.escape.window="drawer = false">

        <div class="pointer-events-none absolute -top-40 right-20 -z-10 h-96 w-96 rounded-full bg-primary-container/10 blur-3xl"></div>

        {{-- Breadcrumb --}}
        <div class="flex flex-col gap-space-xs sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-space-xs font-label-sm text-label-sm text-on-surface-variant">
                <a href="{{ route('dashboard') }}" class="transition-colors hover:text-primary">Academy</a>
                <span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
                <a href="{{ route('capstone.show') }}" class="transition-colors hover:text-primary">My Capstone</a>
                <span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
                <span class="font-semibold text-primary">Submissions</span>
            </div>
            <span class="self-start rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container sm:self-auto">Sample data</span>
        </div>

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <div class="pointer-events-none absolute right-0 top-0 h-full w-80 bg-gradient-to-l from-surface-container-high/30 via-transparent to-transparent"></div>
            <div class="flex flex-col justify-between gap-space-lg xl:flex-row xl:items-center">
                <div class="flex max-w-3xl flex-col space-y-space-xs">
                    <div class="flex flex-wrap items-center gap-space-xs">
                        <span class="rounded-full bg-secondary-container px-space-xs py-0.5 font-label-sm text-label-sm font-semibold tracking-wide text-on-secondary-container">{{ $project['code'] }}</span>
                        <span class="rounded-full bg-surface-container px-space-xs py-0.5 font-label-sm text-label-sm font-semibold text-primary">{{ $project['course'] }}</span>
                        <span class="rounded-full bg-surface-container-high px-space-xs py-0.5 font-label-sm text-label-sm text-on-surface">{{ config('academy.term_label') }}</span>
                    </div>
                    <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Submissions</h1>
                    <p class="flex flex-wrap items-center gap-space-xs font-body-md text-body-md text-on-surface-variant">
                        <span class="material-symbols-outlined text-[18px] text-primary">verified_user</span>
                        <span>{{ $project['title'] }} • Team <strong class="font-medium text-on-surface">{{ $project['group'] }}</strong> • Adviser: {{ $project['adviser'] }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs xl:justify-end">
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px] text-primary">menu_book</span><span>Capstone guidelines</span></button>
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container-low px-space-md py-space-xs font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container"><span class="material-symbols-outlined text-[18px] text-tertiary">folder_zip</span><span>Download all (.zip)</span></button>
                    <a href="#upload-zone" class="flex items-center gap-space-xs rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-md transition-all hover:bg-primary"><span class="material-symbols-outlined text-[18px]">cloud_upload</span><span>Upload deliverable</span></a>
                </div>
            </div>

            <div class="mt-space-lg grid grid-cols-1 gap-space-md rounded-lg bg-surface-container-low/60 p-space-md pt-space-md md:grid-cols-2 lg:grid-cols-4">
                <div class="flex items-start gap-space-sm">
                    <div class="rounded-lg bg-primary-fixed p-space-xs text-on-primary-fixed"><span class="material-symbols-outlined text-[24px]">flag</span></div>
                    <div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Current stage</span><span class="font-title-md text-title-md text-on-surface">{{ $project['course'] }}</span><span class="font-body-sm text-body-sm text-on-surface-variant">Development stage</span></div>
                </div>
                <div class="flex items-start gap-space-sm">
                    <div class="rounded-lg bg-error-container p-space-xs text-on-error-container"><span class="material-symbols-outlined text-[24px]">alarm</span></div>
                    <div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Next due</span><span class="font-title-md text-title-md text-on-surface">D13 · Prototype 3</span><span class="font-data-tabular text-data-tabular text-secondary">March 14 (set by the adviser)</span></div>
                </div>
                <div class="flex items-start gap-space-sm">
                    <div class="rounded-lg bg-secondary-fixed p-space-xs text-on-secondary-fixed"><span class="material-symbols-outlined text-[24px]">task_alt</span></div>
                    <div class="flex w-full flex-col pr-space-xs">
                        <div class="flex items-center justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Accepted</span><span class="font-data-tabular text-data-tabular font-bold text-primary">{{ $pct }}%</span></div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-surface-container-highest"><div class="h-full rounded-full bg-primary-container" style="width: {{ $pct }}%"></div></div>
                        <span class="mt-0.5 font-body-sm text-body-sm text-on-surface-variant">{{ $accepted }} of {{ $required->count() }} items so far</span>
                    </div>
                </div>
                <div class="flex items-start gap-space-sm">
                    <div class="rounded-lg bg-surface-container-highest p-space-xs text-primary"><span class="material-symbols-outlined text-[24px]">pending_actions</span></div>
                    <div class="flex flex-col"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Review queue</span><span class="font-title-md text-title-md text-on-surface">1 with the adviser</span><span class="font-body-sm text-body-sm font-medium text-primary">D12 · v2.4</span></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-space-lg xl:grid-cols-12">
            {{-- Main column --}}
            <div class="flex flex-col space-y-space-lg xl:col-span-8">

                {{-- Stage tabs --}}
                <div class="flex items-center gap-space-xs overflow-x-auto rounded-xl bg-surface-container-low p-1">
                    @foreach (['all' => 'All deliverables'] + Sample::STAGES as $key => $label)
                        <button type="button" @click="stage = '{{ $key }}'"
                            :class="stage === '{{ $key }}' ? 'bg-primary-container text-on-primary-container shadow-sm' : 'text-secondary hover:bg-surface-container-high/60 hover:text-on-surface'"
                            class="whitespace-nowrap rounded-lg px-space-md py-space-xs font-label-md text-label-md transition-all">{{ $label }} ({{ $counts[$key] }})</button>
                    @endforeach
                </div>

                {{-- Upload --}}
                <section id="upload-zone" class="flex scroll-mt-24 flex-col space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-[22px] text-primary">publish</span>
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Upload a Deliverable</h2>
                    </div>
                    <div class="grid grid-cols-1 gap-space-sm md:grid-cols-3">
                        <div class="flex flex-col space-y-1">
                            <label class="font-label-sm text-label-sm font-medium text-secondary">Deliverable</label>
                            <select class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                @foreach (Sample::uploadable() as $opt)<option>{{ $opt }}</option>@endforeach
                            </select>
                        </div>
                        <div class="flex flex-col space-y-1">
                            <label class="font-label-sm text-label-sm font-medium text-secondary">Submitted by</label>
                            <select class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                                @foreach (Sample::authors() as $opt)<option>{{ $opt }}</option>@endforeach
                            </select>
                        </div>
                        <div class="flex flex-col space-y-1">
                            <label class="font-label-sm text-label-sm font-medium text-secondary">Note for the adviser (optional)</label>
                            <input type="text" placeholder="What changed in this version?" class="w-full rounded-lg border-0 bg-surface-container-low px-space-sm py-space-xs font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                    </div>
                    <div class="group flex cursor-pointer flex-col items-center justify-center rounded-xl bg-surface-container-low/40 p-space-xl text-center transition-colors hover:bg-surface-container-low">
                        <div class="mb-space-sm flex h-14 w-14 items-center justify-center rounded-full bg-primary-container/10 text-primary shadow-sm transition-transform group-hover:scale-110"><span class="material-symbols-outlined text-[32px]">upload_file</span></div>
                        <p class="font-title-md text-title-md text-on-surface">Drag and drop your manuscript or source files</p>
                        <p class="mt-1 max-w-lg font-body-sm text-body-sm text-on-surface-variant">Accepted: <strong class="font-medium text-on-surface">PDF, DOCX, ZIP</strong>, up to 50 MB each. Every upload becomes a new version, and your adviser is notified.</p>
                        <button type="button" class="mt-space-md flex items-center gap-space-xs rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-all hover:bg-primary"><span class="material-symbols-outlined text-[18px]">folder_open</span><span>Browse files</span></button>
                    </div>
                    <div class="flex items-center gap-space-sm rounded-lg bg-surface-container-high/40 p-space-sm text-on-surface">
                        <span class="material-symbols-outlined text-[20px] text-tertiary">security</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant"><strong>On upload:</strong> the file type and size are checked, and a SHA-256 fingerprint is stored so a version can never be changed silently.</span>
                    </div>
                </section>

                {{-- Registry --}}
                <section class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                    <div class="flex flex-col justify-between gap-space-sm bg-surface-container-lowest p-space-md sm:flex-row sm:items-center">
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface">Deliverables Register</h2>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Your team's record of D1 to D19 for the adviser and panel</p>
                        </div>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-2.5 top-2 text-[16px] text-outline">search</span>
                            <input type="text" x-model.debounce.150ms="q" placeholder="Filter by code or name..." class="w-56 rounded-lg border-0 bg-surface-container-low py-1 pl-8 pr-space-sm font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                    </div>
                    <div class="w-full overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="h-10 bg-surface-container-low/70 font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                                    <th class="px-space-md py-space-xs">Deliverable</th><th class="px-space-sm py-space-xs">Version</th><th class="px-space-sm py-space-xs">Stage</th><th class="px-space-sm py-space-xs">Submitted by</th><th class="px-space-sm py-space-xs">Status</th><th class="px-space-md py-space-xs text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="font-body-sm text-body-sm">
                                @foreach ($rows as [$code, $name, $note, $stage, $status, $ver, $by, $when, $icon, $action])
                                    @php [$sLabel, $sClass, $sIcon] = Sample::STATUSES[$status]; @endphp
                                    <tr data-row data-text="{{ mb_strtolower($code.' '.$name.' '.$note.' '.$by) }}" class="group transition-colors hover:bg-surface-container-low/40"
                                        x-show="(stage === 'all' || stage === '{{ $stage }}') && $el.dataset.text.includes(q.trim().toLowerCase())">
                                        <td class="px-space-md py-space-sm">
                                            <div class="flex items-start gap-space-sm">
                                                <div class="mt-0.5 shrink-0 rounded-lg bg-primary-fixed p-space-xs text-primary"><span class="material-symbols-outlined text-[20px]">{{ $icon }}</span></div>
                                                <div class="flex min-w-0 flex-col">
                                                    <span class="truncate font-title-md text-title-md text-on-surface"><span class="mr-1 font-data-tabular text-data-tabular font-bold text-primary">{{ $code }}</span>{{ $name }}</span>
                                                    <span class="font-body-sm text-body-sm text-secondary">{{ $note }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-space-sm py-space-sm font-data-tabular text-data-tabular font-semibold text-on-surface">{{ $ver }}</td>
                                        <td class="whitespace-nowrap px-space-sm py-space-sm"><span class="rounded-full bg-secondary-fixed px-space-xs py-0.5 font-label-sm text-label-sm font-semibold text-on-secondary-fixed">{{ Sample::STAGES[$stage] }}</span></td>
                                        <td class="whitespace-nowrap px-space-sm py-space-sm">
                                            <div class="flex items-center gap-space-xs">
                                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-surface-container-high text-[10px] font-bold text-primary">{{ Sample::initials($by) }}</span>
                                                <div class="flex flex-col"><span class="font-label-md text-label-md text-on-surface">{{ $by }}</span><span class="font-data-tabular text-[11px] text-outline">{{ $when }}</span></div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-space-sm py-space-sm">
                                            <span class="inline-flex items-center gap-1 rounded-full px-space-xs py-0.5 font-label-sm text-label-sm font-semibold {{ $sClass }}"><span class="material-symbols-outlined text-[14px]">{{ $sIcon }}</span>{{ $sLabel }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-space-md py-space-sm text-right">
                                            <div class="flex items-center justify-end gap-space-xs">
                                                @if ($action)
                                                    <a href="{{ $code === 'D12' ? route('reviews.show') : '#' }}" @class(['rounded px-space-sm py-1 font-label-sm text-label-sm transition-all', 'bg-primary-container text-on-primary shadow-sm hover:bg-primary' => $code === 'D12', 'bg-surface-container text-on-surface hover:bg-surface-container-high' => $code !== 'D12'])>{{ $action }}</a>
                                                @endif
                                                @if ($code === 'D12')
                                                    <button type="button" @click="drawer = true" title="Version history" class="rounded p-1 text-secondary transition-colors hover:bg-surface-container hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">history</span></button>
                                                @endif
                                                @if ($status !== 'not_due' && $status !== 'received' && $status !== 'partial')
                                                    <button type="button" title="Download" class="rounded p-1 text-secondary transition-colors hover:bg-surface-container hover:text-on-surface"><span class="material-symbols-outlined text-[18px]">download</span></button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr x-show="visible === 0" x-cloak>
                                    <td colspan="6" class="px-4 py-10 text-center font-body-md text-body-md text-on-surface-variant">No deliverables match.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-surface-container-low/40 p-space-md">
                        <span class="font-body-sm text-body-sm text-secondary">Showing <span class="font-semibold text-on-surface" x-text="visible"></span> of {{ count($rows) }} deliverables. Capstone 2 items (D14 to D18) appear when that course starts.</span>
                    </div>
                </section>
            </div>

            {{-- Right rail --}}
            <div class="flex flex-col space-y-space-lg xl:col-span-4">
                <div class="flex flex-col space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[22px] text-primary">rule</span><h3 class="font-headline-sm text-headline-sm text-on-surface">Format Requirements</h3></div>
                        <span class="rounded-full bg-secondary-container px-space-xs py-0.5 font-label-sm text-label-sm font-semibold text-on-secondary-container">SIC Guidelines</span>
                    </div>
                    <div class="space-y-space-sm">
                        @foreach (Sample::specs() as [$title, $text])
                            <div class="flex items-start gap-space-sm rounded-lg bg-surface-container-low/60 p-space-sm">
                                <span class="material-symbols-outlined mt-0.5 shrink-0 text-[20px] text-primary">check_circle</span>
                                <div class="flex flex-col"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $title }}</span><span class="font-body-sm text-body-sm text-secondary">{{ $text }}</span></div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="flex w-full items-center justify-center gap-space-xs rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">download_for_offline</span><span>Download form templates</span></button>
                </div>

                <div class="flex flex-col space-y-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[22px] text-primary">assignment_turned_in</span><h3 class="font-headline-sm text-headline-sm text-on-surface">Endorsements</h3></div>
                        <span class="font-data-tabular text-data-tabular font-bold text-primary">{{ collect(Sample::endorsements())->where(3, 'done')->count() }} / {{ count(Sample::endorsements()) }} signed</span>
                    </div>
                    <p class="font-body-sm text-body-sm text-secondary">Signatures needed before a hearing notice or approval sheet is complete.</p>
                    <div class="space-y-space-sm">
                        @foreach (Sample::endorsements() as [$label, $who, $when, $state, $chip])
                            <div @class(['flex items-center justify-between rounded-lg bg-surface-container-low/40 p-space-sm', 'opacity-75' => $state === 'todo'])>
                                <div class="flex items-center gap-space-sm">
                                    <span @class(['material-symbols-outlined text-[20px]', 'text-primary' => $state === 'done', 'animate-pulse text-primary-container' => $state === 'active', 'text-outline' => $state === 'todo'])>{{ ['done' => 'check_circle', 'active' => 'hourglass_top', 'todo' => 'radio_button_unchecked'][$state] }}</span>
                                    <div class="flex flex-col"><span class="font-label-md text-label-md font-semibold text-on-surface">{{ $label }}</span><span class="font-body-sm text-body-sm text-secondary">{{ $who }} • {{ $when }}</span></div>
                                </div>
                                <span @class(['rounded-full px-space-xs py-0.5 font-label-sm text-label-sm font-semibold', 'bg-surface-container text-primary' => $state === 'done', 'bg-secondary-container text-on-secondary-container' => $state === 'active', 'bg-surface-container-high text-secondary' => $state === 'todo'])>{{ $chip }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Version drawer --}}
        <div x-show="drawer" x-cloak x-transition.opacity @click="drawer = false" class="fixed inset-0 z-40 bg-inverse-surface/40"></div>
        <aside x-show="drawer" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
            class="fixed right-0 top-0 z-50 flex h-full w-full flex-col bg-surface-container-lowest shadow-2xl sm:w-[480px]" role="dialog" aria-label="Version history">
            <div class="flex items-center justify-between bg-surface-container-low p-space-lg">
                <div class="flex items-center gap-space-sm">
                    <div class="rounded-lg bg-primary-fixed p-space-xs text-primary"><span class="material-symbols-outlined text-[20px]">history_edu</span></div>
                    <div class="flex flex-col"><h3 class="font-headline-sm text-headline-sm text-on-surface">Version history</h3><span class="font-body-sm text-body-sm text-secondary">D12 · 2nd Prototype + draft Chapters 1–4</span></div>
                </div>
                <button type="button" @click="drawer = false" aria-label="Close" class="rounded-full p-space-xs text-secondary transition-colors hover:bg-surface-container-high hover:text-on-surface"><span class="material-symbols-outlined text-[22px]">close</span></button>
            </div>
            <div class="flex-1 space-y-space-md overflow-y-auto p-space-lg">
                @foreach (Sample::history() as [$ver, $hash, $when, $note, $tail, $current])
                    <div class="relative pl-space-md">
                        <div @class(['absolute left-0 top-1.5 h-3 w-3 rounded-full', 'bg-primary-container ring-4 ring-primary-container/20' => $current, 'bg-secondary' => ! $current])></div>
                        <div @class(['flex flex-col space-y-space-xs rounded-xl p-space-md', 'bg-surface-container-low/70' => $current, 'bg-surface-container-low/40' => ! $current])>
                            <div class="flex items-center justify-between">
                                <span class="font-title-md text-title-md font-semibold text-on-surface">{{ $ver }}{{ $current ? ' (current)' : '' }}</span>
                                <span class="font-data-tabular text-[11px] text-outline">SHA-256: {{ $hash }}…</span>
                            </div>
                            <span class="font-data-tabular text-data-tabular text-secondary">{{ $when }}</span>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $note }}</p>
                            <div class="flex items-center justify-between pt-space-xs font-label-sm text-label-sm text-secondary"><span>{{ $tail }}</span><button type="button" class="font-medium text-primary hover:underline">Download</button></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex items-center justify-between bg-surface-container-low p-space-md">
                <button type="button" class="rounded-lg bg-surface-container px-space-md py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high">Export history</button>
                <button type="button" @click="drawer = false" class="rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary transition-colors hover:bg-primary">Done</button>
            </div>
        </aside>
    </div>
</x-app-layout>
