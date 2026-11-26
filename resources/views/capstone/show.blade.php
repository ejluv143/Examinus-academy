@php
    use App\Support\SampleCapstone as Sample;

    $p = Sample::project();
    $m = Sample::manuscript();
    $adviser = Sample::adviser();
    $next = Sample::next();
    $cons = Sample::consultations();
    $pct = (int) round($m['addressed'] / $m['total'] * 100);
    $pending = $m['total'] - $m['addressed'];
    $earned = collect(Sample::grading())->sum(fn ($g) => $g[2] ?? 0);
    $graded = collect(Sample::grading())->sum(fn ($g) => $g[2] === null ? 0 : $g[3]);
@endphp

<x-app-layout>
    <x-slot name="title">My Capstone</x-slot>

    <div class="flex w-full flex-col pb-margin">

        {{-- Breadcrumb and quick facts --}}
        <div class="flex flex-col justify-between gap-space-sm px-gutter pb-space-sm pt-gutter md:flex-row md:items-center">
            <div class="flex items-center gap-space-xs font-label-md text-label-md text-secondary">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-1 transition-colors hover:text-primary"><span class="material-symbols-outlined text-[16px]">school</span><span>Academy</span></a>
                <span class="font-normal text-outline-variant">/</span>
                <span class="font-medium text-on-surface-variant">My Capstone</span>
                <span class="font-normal text-outline-variant">/</span>
                <span class="font-data-tabular text-data-tabular font-semibold text-primary">{{ $p['code'] }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-space-sm font-label-sm text-label-sm text-secondary">
                <span class="flex items-center gap-1 rounded bg-surface-container px-space-xs py-0.5 text-on-surface-variant"><span class="material-symbols-outlined text-[15px] text-primary">calendar_month</span>{{ config('academy.term_label') }}</span>
                <span class="flex items-center gap-1 rounded bg-surface-container px-space-xs py-0.5 text-on-surface-variant"><span class="material-symbols-outlined text-[15px] text-tertiary">domain</span>{{ $p['program'] }}</span>
                <span class="rounded-full bg-error-container px-2 py-0.5 text-[10px] font-bold uppercase text-on-error-container">Sample data</span>
            </div>
        </div>

        {{-- Hero --}}
        <div class="px-gutter">
            <div class="relative flex flex-col justify-between gap-space-lg overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm lg:flex-row lg:items-center">
                <div class="absolute bottom-0 left-0 top-0 w-1.5 bg-primary-container"></div>
                <div class="flex max-w-4xl flex-col space-y-space-xs pl-space-xs">
                    <div class="flex flex-wrap items-center gap-space-xs">
                        <span class="rounded-full bg-primary-fixed px-space-xs py-0.5 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-on-primary-fixed">{{ $p['code'] }}</span>
                        <span class="rounded-full bg-secondary-fixed px-space-sm py-0.5 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-on-secondary-fixed">{{ $p['course'] }} · {{ $p['stage_label'] }}</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-error-container px-space-xs py-0.5 font-label-sm text-label-sm font-semibold uppercase tracking-wider text-on-error-container">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-error"></span>{{ $p['comments_open'] }} open comments
                        </span>
                    </div>
                    <h1 class="mt-space-xs font-headline-lg text-headline-lg tracking-tight text-on-surface">{{ $p['title'] }}</h1>
                    <p class="flex flex-wrap items-center gap-space-sm font-body-md text-body-md text-on-surface-variant">
                        <span class="flex items-center gap-1 font-medium text-secondary"><span class="material-symbols-outlined text-[16px] text-outline">group</span>Team: <strong class="text-on-surface">{{ $p['group'] }}</strong></span>
                        <span class="text-outline-variant">•</span>
                        <span class="flex items-center gap-1 font-medium text-secondary"><span class="material-symbols-outlined text-[16px] text-outline">psychology</span>{{ $p['domain'] }}</span>
                        <span class="text-outline-variant">•</span>
                        <span class="font-data-tabular text-data-tabular text-outline">Panel: chair + 2 members</span>
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-space-xs self-start lg:self-center">
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container px-space-sm py-space-xs font-label-md text-label-md text-on-surface-variant transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">forward_to_inbox</span><span>Notify adviser</span></button>
                    <button type="button" class="flex items-center gap-space-xs rounded-lg bg-surface-container px-space-sm py-space-xs font-label-md text-label-md text-on-surface-variant transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[18px]">picture_as_pdf</span><span class="hidden sm:inline">Export dossier</span></button>
                    <a href="{{ route('reviews.show') }}" class="flex items-center gap-space-xs rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-all hover:bg-primary"><span class="material-symbols-outlined text-[18px]">rule_folder</span><span>Review workspace</span></a>
                </div>
            </div>
        </div>

        {{-- Milestone pipeline --}}
        <div class="mt-space-md px-gutter">
            <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div class="flex items-center gap-space-xs pb-space-sm">
                    <span class="material-symbols-outlined text-[20px] text-primary">timeline</span>
                    <span class="font-title-md text-title-md text-on-surface">Capstone Milestones</span>
                    <span class="rounded bg-surface-container px-space-xs py-0.5 font-data-tabular text-data-tabular text-secondary">Research Subject → Capstone 1 → Capstone 2</span>
                </div>
                <div class="grid grid-cols-1 gap-space-xs pt-space-xs md:grid-cols-3 lg:grid-cols-6">
                    @foreach (Sample::milestones() as $i => [$code, $title, $detail, $date, $state])
                        <div @class([
                            'relative flex flex-col justify-between rounded-lg p-space-xs',
                            'bg-surface-container-low' => $state === 'done',
                            'bg-secondary-container shadow-sm' => $state === 'active',
                            'bg-surface-container opacity-80' => $state === 'todo',
                        ])>
                            <div class="mb-space-xs flex items-center justify-between">
                                <span @class(['font-label-sm text-label-sm font-semibold uppercase', 'text-secondary' => $state !== 'active', 'text-on-secondary-container' => $state === 'active'])>Step {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} • {{ $code }}</span>
                                @if ($state === 'done')<span class="material-symbols-outlined text-[18px] text-primary">check_circle</span>
                                @elseif ($state === 'active')<span class="material-symbols-outlined animate-spin text-[18px] text-primary-container">sync</span>
                                @else<span class="material-symbols-outlined text-[18px] text-outline">lock_clock</span>@endif
                            </div>
                            <div>
                                <p class="font-title-md text-title-md text-on-surface">{{ $title }}</p>
                                <p @class(['font-data-tabular text-data-tabular font-semibold', 'text-primary' => $state === 'done', 'text-secondary' => $state !== 'done'])>{{ $detail }}</p>
                            </div>
                            <div class="mt-space-xs pt-space-xs font-data-tabular text-[12px] text-outline">{{ $date }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Main grid --}}
        <div class="mt-space-md grid grid-cols-1 gap-gutter px-gutter lg:grid-cols-12">

            {{-- Left stream --}}
            <div class="min-w-0 space-y-space-md lg:col-span-8">

                {{-- Manuscript hub --}}
                <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex flex-col justify-between gap-space-xs pb-space-md sm:flex-row sm:items-center">
                        <div class="flex items-center gap-space-xs">
                            <span class="flex items-center justify-center rounded-lg bg-primary-fixed p-2 text-primary"><span class="material-symbols-outlined text-[20px]">description</span></span>
                            <div>
                                <h2 class="font-headline-sm text-headline-sm text-on-surface">Current Submission</h2>
                                <p class="font-body-sm text-body-sm text-secondary">The document your adviser and panel are reviewing</p>
                            </div>
                        </div>
                        <span class="self-start rounded-full bg-secondary-container px-space-sm py-1 font-data-tabular text-data-tabular font-semibold text-on-secondary-container sm:self-center">{{ $m['round'] }}</span>
                    </div>

                    <div class="flex flex-col items-start justify-between gap-space-md rounded-xl bg-surface-container-low p-space-md md:flex-row md:items-center">
                        <div class="flex min-w-0 items-start gap-space-sm">
                            <div class="flex h-14 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-surface-container-highest text-primary"><span class="material-symbols-outlined text-[26px]">picture_as_pdf</span><span class="font-label-sm text-[9px] font-bold uppercase tracking-wider">PDF</span></div>
                            <div class="min-w-0">
                                <h3 class="truncate font-title-md text-title-md text-on-surface">{{ $m['file'] }}</h3>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-space-sm gap-y-0.5 font-data-tabular text-data-tabular text-secondary">
                                    <span>{{ $m['size'] }}</span><span>•</span><span>Uploaded {{ $m['uploaded'] }}</span><span>•</span><span class="font-medium text-tertiary">SHA-256: {{ $m['hash'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex w-full shrink-0 items-center justify-end gap-space-xs md:w-auto">
                            <a href="{{ route('reviews.show') }}" class="flex items-center gap-1 rounded-lg bg-surface-container px-space-sm py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[16px]">visibility</span><span>Open</span></a>
                            <button type="button" class="flex items-center gap-1 rounded-lg bg-surface-container px-space-sm py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[16px]">download</span><span>Download</span></button>
                        </div>
                    </div>

                    <div class="mt-space-md flex flex-col items-start justify-between gap-space-sm rounded-lg bg-surface-container p-space-sm sm:flex-row sm:items-center">
                        <div class="flex items-center gap-space-sm">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-container font-data-tabular font-bold text-on-primary">{{ $m['addressed'] }}</div>
                            <div>
                                <p class="font-label-md text-label-md font-semibold text-on-surface">{{ $m['addressed'] }} of {{ $m['total'] }} comments addressed ({{ $pct }}%)</p>
                                <p class="font-body-sm text-body-sm text-secondary">{{ $pending }} still open before your adviser can endorse</p>
                            </div>
                        </div>
                        <a href="#action-items" class="flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">View open comments<span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
                    </div>

                    <div class="mt-space-lg">
                        <div class="flex items-center justify-between pb-space-xs">
                            <h4 class="font-label-sm text-label-sm font-bold uppercase tracking-wider text-secondary">Version history</h4>
                            <span class="font-data-tabular text-data-tabular text-outline">{{ count(Sample::versions()) }} items</span>
                        </div>
                        <div class="overflow-x-auto rounded-xl bg-surface-container-low">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="bg-surface-container font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                                        <th class="px-space-md py-space-xs">Document</th><th class="px-space-sm py-space-xs">Version</th><th class="px-space-sm py-space-xs">Reviewer</th><th class="px-space-sm py-space-xs">Date</th><th class="px-space-sm py-space-xs">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-surface-container font-body-sm text-body-sm">
                                    @foreach (Sample::versions() as [$icon, $name, $ver, $by, $date, $status, $tone])
                                        <tr class="transition-colors hover:bg-surface-container/50">
                                            <td class="px-space-md py-space-sm font-medium text-on-surface"><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[18px] text-primary">{{ $icon }}</span><span class="max-w-xs truncate">{{ $name }}</span></div></td>
                                            <td class="px-space-sm py-space-sm font-data-tabular font-semibold text-primary">{{ $ver }}</td>
                                            <td class="px-space-sm py-space-sm text-secondary">{{ $by }}</td>
                                            <td class="px-space-sm py-space-sm font-data-tabular text-outline">{{ $date }}</td>
                                            <td class="px-space-sm py-space-sm">
                                                <span @class(['inline-flex items-center gap-1 rounded-full px-space-xs py-0.5 font-label-sm text-label-sm font-semibold', 'bg-secondary-fixed text-on-secondary-fixed' => $tone === 'active', 'bg-surface-container-highest text-on-surface' => $tone === 'neutral', 'bg-surface-container-highest text-primary' => $tone === 'done'])>
                                                    @if ($tone === 'active')<span class="h-1.5 w-1.5 animate-pulse rounded-full bg-primary"></span>@endif{{ $status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="group mt-space-md flex cursor-pointer flex-col items-center justify-center rounded-xl bg-surface-container-low p-space-md text-center transition-all hover:bg-surface-container">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-container-lowest text-primary shadow-sm transition-transform group-hover:scale-110"><span class="material-symbols-outlined text-[22px]">cloud_upload</span></div>
                            <p class="mt-space-xs font-title-md text-title-md text-on-surface">Upload a revised chapter or supporting file</p>
                            <p class="mt-0.5 max-w-md font-body-sm text-body-sm text-secondary">PDF for review, with an optional Word copy, or a ZIP of source files (up to 50 MB). Each upload becomes a new version and your adviser is notified.</p>
                        </div>
                    </div>
                </div>

                {{-- Panel action items --}}
                <div id="action-items" class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex flex-col justify-between gap-space-xs pb-space-sm sm:flex-row sm:items-center">
                        <div>
                            <div class="flex items-center gap-space-xs">
                                <span class="flex items-center justify-center rounded-lg bg-surface-container-highest p-2 text-primary"><span class="material-symbols-outlined text-[20px]">fact_check</span></span>
                                <h2 class="font-headline-sm text-headline-sm text-on-surface">Comments to Address</h2>
                            </div>
                            <p class="mt-0.5 font-body-sm text-body-sm text-secondary">Revision requests from your adviser and panel</p>
                        </div>
                        <a href="{{ route('reviews.show') }}" class="flex items-center gap-space-xs self-start rounded-lg bg-primary-container px-space-md py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary sm:self-center"><span class="material-symbols-outlined text-[18px]">launch</span><span>Open review workspace</span></a>
                    </div>
                    <div class="mt-space-md space-y-space-sm">
                        @foreach (Sample::actions() as [$title, $status, $where, $quote, $who, $role, $note])
                            <div class="flex flex-col items-start justify-between gap-space-md rounded-xl bg-surface-container-low p-space-md md:flex-row">
                                <div class="flex items-start gap-space-sm">
                                    <div @class(['mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full font-bold', 'bg-error-container text-on-error-container' => $status === 'open', 'bg-surface-container text-primary' => $status !== 'open'])>
                                        @if ($status === 'open')!@else<span class="material-symbols-outlined text-[18px]">done_all</span>@endif
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-space-xs">
                                            <span class="font-title-md text-title-md font-semibold text-on-surface">{{ $title }}</span>
                                            <span @class(['rounded-full px-space-xs py-0.5 font-label-sm text-label-sm font-semibold uppercase', 'bg-error-container text-on-error-container' => $status === 'open', 'bg-surface-container text-primary' => $status !== 'open'])>{{ ['open' => 'Action required', 'addressed' => 'Addressed', 'checked' => 'Verified'][$status] }}</span>
                                            <span class="font-data-tabular text-data-tabular text-outline">{{ $where }}</span>
                                        </div>
                                        <p class="font-body-md text-body-md text-on-surface-variant">"{{ $quote }}"</p>
                                        <div class="flex flex-wrap items-center gap-space-sm pt-space-xs font-label-sm text-label-sm text-secondary">
                                            <span class="flex items-center gap-1 font-semibold text-on-surface"><span class="material-symbols-outlined text-[15px] text-tertiary">person</span>{{ $who }}</span>
                                            <span>({{ $role }})</span><span class="text-outline-variant">•</span>
                                            <span @class(['font-semibold', 'text-primary' => $status === 'open', 'font-data-tabular' => $status !== 'open'])>{{ $note }}</span>
                                        </div>
                                    </div>
                                </div>
                                @if ($status === 'open')
                                    <a href="{{ route('reviews.show') }}" class="shrink-0 self-end rounded-lg bg-primary-container px-space-sm py-space-xs font-label-sm text-label-sm text-on-primary shadow-sm transition-colors hover:bg-primary md:self-center">Reply</a>
                                @else
                                    <span class="shrink-0 self-end rounded-lg bg-surface-container-highest px-space-sm py-space-xs font-label-sm text-label-sm font-semibold text-primary md:self-center">{{ $status === 'checked' ? 'Signed off' : 'Waiting for reviewer' }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Team --}}
                <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between pb-space-sm">
                        <div class="flex items-center gap-space-xs">
                            <span class="flex items-center justify-center rounded-lg bg-surface-container-highest p-2 text-primary"><span class="material-symbols-outlined text-[20px]">groups</span></span>
                            <div>
                                <h2 class="font-headline-sm text-headline-sm text-on-surface">Team & Adviser</h2>
                                <p class="font-body-sm text-body-sm text-secondary">Up to five members, one role each</p>
                            </div>
                        </div>
                        <span class="rounded bg-surface-container px-space-sm py-1 font-data-tabular text-data-tabular text-on-surface-variant">{{ collect(Sample::team())->whereNotNull(0)->count() }} of 5 members</span>
                    </div>
                    <div class="mt-space-md grid grid-cols-1 gap-space-md md:grid-cols-2">
                        @foreach (Sample::team() as [$name, $role, $detail, $lead])
                            @if ($name)
                                <div class="flex items-center justify-between rounded-xl bg-surface-container-low p-space-sm">
                                    <div class="flex items-center gap-space-sm">
                                        <div class="relative">
                                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-fixed font-title-md text-title-md font-semibold text-on-primary-fixed-variant">{{ Sample::initials($name) }}</span>
                                            @if ($lead)<span class="absolute -bottom-1 -right-1 rounded-full bg-primary p-0.5 text-on-primary" title="Project Manager"><span class="material-symbols-outlined block text-[12px]">stars</span></span>@endif
                                        </div>
                                        <div>
                                            <span class="font-title-md text-title-md text-on-surface">{{ $name }}</span>
                                            <p class="font-body-sm text-body-sm font-medium text-secondary">{{ $role }}</p>
                                            <p class="font-data-tabular text-data-tabular text-outline">{{ $detail }}</p>
                                        </div>
                                    </div>
                                    <button type="button" class="rounded-lg p-2 text-secondary transition-colors hover:bg-surface-container hover:text-on-surface" title="Message {{ $name }}"><span class="material-symbols-outlined text-[18px]">chat</span></button>
                                </div>
                            @else
                                <div class="flex items-center justify-between rounded-xl border border-dashed border-outline-variant p-space-sm">
                                    <div class="flex items-center gap-space-sm">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-surface-container text-outline"><span class="material-symbols-outlined">person_add</span></span>
                                        <div>
                                            <span class="font-title-md text-title-md text-on-surface-variant">Open role</span>
                                            <p class="font-body-sm text-body-sm font-medium text-secondary">{{ $role }}</p>
                                            <p class="font-data-tabular text-data-tabular text-outline">{{ $detail }}</p>
                                        </div>
                                    </div>
                                    <button type="button" class="rounded-lg bg-surface-container px-space-sm py-space-xs font-label-sm text-label-sm text-on-surface transition-colors hover:bg-surface-container-high">Invite</button>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <div class="mt-space-md flex flex-col items-start justify-between gap-space-md rounded-xl bg-surface-container p-space-md md:flex-row md:items-center">
                        <div class="flex items-center gap-space-md">
                            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-container font-title-md text-title-md font-bold text-on-primary">{{ Sample::initials($adviser['name']) }}</span>
                            <div>
                                <div class="flex flex-wrap items-center gap-space-xs">
                                    <h3 class="font-title-md text-title-md font-bold text-on-surface">{{ $adviser['name'] }}</h3>
                                    <span class="rounded bg-surface-container-highest px-space-xs py-0.5 font-label-sm text-label-sm font-semibold text-primary">{{ $adviser['title'] }}</span>
                                </div>
                                <p class="font-body-sm text-body-sm text-secondary">{{ $adviser['dept'] }}</p>
                                <p class="mt-0.5 font-data-tabular text-data-tabular font-medium text-primary">{{ $adviser['note'] }}</p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-space-xs">
                            <button type="button" class="flex items-center gap-1 rounded-lg bg-surface-container-lowest px-space-sm py-space-xs font-label-md text-label-md text-on-surface shadow-sm transition-colors hover:bg-surface-container-low"><span class="material-symbols-outlined text-[16px]">mail</span><span>Message</span></button>
                            <button type="button" class="flex items-center gap-1 rounded-lg bg-primary-container px-space-sm py-space-xs font-label-md text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary"><span class="material-symbols-outlined text-[16px]">event</span><span>Book consultation</span></button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right rail --}}
            <div class="min-w-0 space-y-space-md lg:col-span-4">

                <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="absolute left-0 right-0 top-0 h-1 bg-gradient-to-r from-primary to-primary-container"></div>
                    <div class="flex items-center justify-between pb-space-xs">
                        <span class="font-label-sm text-label-sm font-bold uppercase tracking-wider text-primary">{{ $next['label'] }}</span>
                        <span class="rounded-full bg-error-container px-space-xs py-0.5 font-label-sm text-label-sm font-semibold text-on-error-container">{{ $next['when'] }}</span>
                    </div>
                    <h3 class="mt-space-xs font-headline-sm text-headline-sm text-on-surface">{{ $next['title'] }}</h3>
                    <p class="font-body-sm text-body-sm text-secondary">{{ $next['sub'] }}</p>
                    <div class="mt-space-md space-y-space-xs rounded-xl bg-surface-container-low p-space-md">
                        <div class="flex items-center gap-space-xs text-on-surface"><span class="material-symbols-outlined text-[20px] text-primary">calendar_today</span><span class="font-title-md text-title-md">{{ $next['date'] }}</span></div>
                        <div class="flex items-center gap-space-xs font-data-tabular text-data-tabular text-secondary"><span class="material-symbols-outlined text-[18px] text-outline">upload_file</span><span>{{ $next['window'] }}</span></div>
                    </div>
                    <div class="mt-space-md">
                        <p class="mb-space-xs font-label-sm text-label-sm font-semibold uppercase text-secondary">Readiness</p>
                        <div class="space-y-space-xs font-body-sm text-body-sm">
                            @foreach ($next['checklist'] as [$label, $state, $note])
                                <div class="flex items-center justify-between">
                                    <span @class(['flex items-center gap-1.5', 'text-on-surface' => $state === 'done', 'text-secondary' => $state !== 'done'])>
                                        <span @class(['material-symbols-outlined text-[18px]', 'text-primary' => $state === 'done', 'text-outline' => $state !== 'done'])>{{ $state === 'done' ? 'check_circle' : 'radio_button_unchecked' }}</span>{{ $label }}
                                    </span>
                                    <span @class(['font-data-tabular text-data-tabular font-semibold', 'text-primary' => $state === 'done', 'text-error' => $state !== 'done'])>{{ $note }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <p class="mt-space-md rounded-lg bg-surface-container px-space-sm py-space-xs font-body-sm text-body-sm text-secondary"><span class="font-semibold text-on-surface">Final defense:</span> not scheduled yet. It opens in Capstone 2 after your adviser clears Prototype 3.</p>
                </div>

                <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center justify-between pb-space-xs">
                        <div class="flex items-center gap-space-xs">
                            <span class="flex items-center justify-center rounded-lg bg-surface-container-highest p-1.5 text-primary"><span class="material-symbols-outlined text-[18px]">analytics</span></span>
                            <h3 class="font-headline-sm text-headline-sm text-on-surface">Capstone 1 Grading</h3>
                        </div>
                        <span class="font-data-tabular text-data-tabular font-medium text-secondary">Pass: 75%</span>
                    </div>
                    <p class="font-body-sm text-body-sm text-secondary">How your grade is made up, per the SIC guidelines</p>
                    <div class="mt-space-md space-y-space-md">
                        @foreach (Sample::grading() as [$label, $weight, $score, $max, $note])
                            <div>
                                <div class="flex items-center justify-between font-label-md text-label-md">
                                    <span class="font-semibold text-on-surface">{{ $label }} ({{ $weight }}%)</span>
                                    @if ($score !== null)<span class="font-data-tabular font-bold text-primary">{{ rtrim(rtrim(number_format($score, 1), '0'), '.') }} / {{ $max }}</span>@else<span class="font-data-tabular text-outline">Not graded</span>@endif
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-surface-container"><div class="h-full rounded-full {{ $score !== null ? 'bg-primary' : 'bg-outline' }}" style="width: {{ $score !== null ? round($score / $max * 100) : 0 }}%"></div></div>
                                <p class="mt-1 font-body-sm text-body-sm text-outline">{{ $note }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-space-md flex items-center justify-between rounded-lg bg-surface-container p-space-sm">
                        <span class="flex items-center gap-space-xs font-body-sm text-body-sm text-secondary"><span class="material-symbols-outlined text-[18px]">info</span>Graded so far</span>
                        <span class="font-data-tabular text-headline-sm font-bold text-primary">{{ rtrim(rtrim(number_format($earned, 1), '0'), '.') }} <span class="font-body-sm text-body-sm font-normal text-secondary">of {{ $graded }} points</span></span>
                    </div>
                </div>

                <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center gap-space-xs pb-space-xs">
                        <span class="material-symbols-outlined text-[20px] text-primary">event_note</span>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Consultations & Journals</h3>
                    </div>
                    <p class="font-body-sm text-body-sm text-secondary">Your adviser meets with the team at least twice a month. Everyone keeps a progress journal (D19).</p>
                    <div class="mt-space-md space-y-space-xs rounded-lg bg-surface-container-low p-space-sm font-data-tabular text-data-tabular">
                        <div class="flex items-center justify-between"><span class="text-secondary">This month:</span><span class="font-semibold text-primary">{{ $cons['this_month'] }} of {{ $cons['required'] }} required</span></div>
                        <div class="flex items-center justify-between"><span class="text-secondary">Last meeting:</span><span class="text-on-surface">{{ $cons['last'] }}</span></div>
                        <div class="flex items-center justify-between"><span class="text-secondary">Next meeting:</span><span class="text-on-surface">{{ $cons['next'] }}</span></div>
                        <div class="flex items-center justify-between"><span class="text-secondary">Journals:</span><span class="text-error">{{ $cons['journals'] }}</span></div>
                    </div>
                    <div class="mt-space-md flex items-center gap-space-xs">
                        <button type="button" class="flex flex-1 items-center justify-center gap-1 rounded-lg bg-surface-container py-space-xs font-label-md text-label-md text-on-surface transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[16px]">edit_note</span><span>Write journal entry</span></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
