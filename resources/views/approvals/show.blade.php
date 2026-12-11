@php
    $complete = $state['complete'];
@endphp

<x-app-layout>
    <x-slot name="title">Approval · {{ $team->alias }}</x-slot>

    <div class="mx-auto w-full max-w-4xl px-space-lg py-space-xl">
        <a href="{{ route('approvals.index') }}" class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>All approvals</a>

        <div class="mt-space-md flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div>
                <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Research Approval Sheet · {{ $defense->kindLabel() }}</div>
                <h1 class="mt-0.5 font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Team {{ $team->alias }}</h1>
                <p class="font-body-md text-body-md text-secondary">{{ $team->project?->title ?: 'Untitled proposal' }}@if ($team->project?->code) · {{ $team->project->code }}@endif</p>
            </div>
            <span class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1 font-label-md text-label-md font-semibold ring-1 ring-outline-variant/60 md:self-end"><span class="h-2 w-2 rounded-full {{ $complete ? 'bg-emerald-500' : ($state['ready'] ? 'bg-blue-500' : 'bg-amber-500') }}"></span>{{ $state['state'] }}</span>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        {{-- The verdict --}}
        <section class="mt-space-lg rounded-xl bg-surface-container-low p-space-md">
            <h2 class="font-label-md text-label-md font-semibold text-on-surface">Verdict · {{ $defense->scheduled_at->format('M j, Y') }}</h2>
            <ul class="mt-1 divide-y divide-outline-variant/40">
                @foreach ($defense->grades as $g)<li class="flex items-center justify-between gap-space-sm py-1 font-body-md text-body-md"><span class="text-on-surface">{{ $g->member->user->name }}</span><span class="text-secondary">{{ rtrim(rtrim(number_format($g->total, 2), '0'), '.') }} · <span class="font-semibold text-on-surface">{{ $g->verdict }}</span></span></li>@endforeach
            </ul>
            @unless ($state['eligible'])<p class="mt-space-xs font-body-md text-body-md text-amber-800">{{ $state['reason'] }} No approval sheet is needed.</p>@endunless
        </section>

        @if ($state['eligible'])
            {{-- The signed scan --}}
            <section class="mt-space-xl">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Signed scan ({{ $state['scanCode'] }})</h2>
                @if ($state['scan'])
                    <div class="mt-space-sm flex flex-col justify-between gap-space-xs rounded-xl bg-surface-container-low p-space-md md:flex-row md:items-center">
                        <div><div class="font-label-md text-label-md font-semibold text-on-surface">{{ $state['scan']->original_name }}</div><div class="font-body-sm text-body-sm text-secondary">v{{ $state['scan']->number }} · {{ $state['scan']->humanSize() }} · uploaded {{ $state['scan']->created_at->format('M j, Y') }}</div></div>
                        <a href="{{ route('projects.download', $state['scan']) }}" class="flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[18px]">download</span>Download</a>
                    </div>
                @else
                    <p class="mt-space-sm font-body-md text-body-md text-amber-800">The team has not uploaded the signed approval sheet yet. They do it from their Submissions page ({{ $state['scanCode'] }}).</p>
                @endif
            </section>

            {{-- Revisions --}}
            <section class="mt-space-xl">
                <div class="flex items-baseline justify-between"><h2 class="font-headline-sm text-headline-sm text-on-surface">Revision list and conformity</h2><a href="{{ route('evaluations.show', $defense) }}" class="font-label-md text-label-md text-primary hover:underline">Open the evaluation</a></div>
                @if ($defense->findings->isEmpty())
                    <p class="mt-space-sm font-body-md text-body-md text-secondary">{{ $state['revisions'] ? 'No revisions are recorded yet. The panel records them as findings in the evaluation.' : 'No revisions were required.' }}</p>
                @else
                    <ul class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40">
                        @foreach ($defense->findings as $f)
                            <li class="flex items-start justify-between gap-space-md py-space-sm"><div><p class="font-body-md text-body-md text-on-surface">{{ $f->finding }}</p><p class="font-body-sm text-body-sm text-secondary">Required: {{ $f->corrective_action }}</p></div>
                                <span class="shrink-0 font-label-md text-label-md {{ $f->isOpen() ? 'text-amber-800' : 'text-emerald-700' }}">{{ $f->isOpen() ? 'Open' : 'Verified' }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-1 font-body-sm text-body-sm text-outline">The panel and the adviser verify these in the evaluation. All must be verified before the approval is complete.</p>
                @endif
            </section>

            {{-- Complete --}}
            <section class="mt-space-xl">
                @if ($complete)
                    <div class="rounded-xl bg-emerald-50 p-space-md ring-1 ring-emerald-200"><p class="font-body-md text-body-md text-emerald-900"><span class="font-semibold">Approved.</span> Completed {{ $defense->approval->completed_at->format('M j, Y g:i A') }} by {{ $defense->approval->completer->name }}.</p></div>
                @else
                    <form method="POST" action="{{ route('approvals.complete', $defense) }}" class="rounded-xl p-space-md {{ $state['ready'] ? 'bg-primary-fixed/40 ring-1 ring-primary/20' : 'bg-surface-container-low' }}">
                        @csrf
                        <p class="font-body-md text-body-md {{ $state['ready'] ? 'text-on-surface' : 'text-secondary' }}">{{ $state['ready'] ? 'The signed scan is uploaded and the revisions are cleared. Completing the approval is final.' : 'To complete the approval: '.collect([$state['scan'] ? null : 'wait for the signed scan', $state['open'] ? 'verify the open revisions' : null])->filter()->implode(', ').'.' }}</p>
                        <button @disabled(! $state['ready']) class="mt-space-xs rounded-lg bg-inverse-surface px-space-lg py-space-sm font-label-md text-label-md font-medium text-inverse-on-surface transition-colors hover:bg-on-surface disabled:cursor-not-allowed disabled:opacity-40">Complete approval</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
