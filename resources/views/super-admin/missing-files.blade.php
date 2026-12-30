@php
    $rows = $report['rows'];
    $missing = count($rows);
    $needAction = collect($rows)->where('latest', true)->count();
@endphp
<x-app-layout>
    <x-slot name="title">Missing Files</x-slot>

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <div class="flex flex-col justify-between gap-space-md md:flex-row md:items-end">
            <div>
                <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Missing files</h1>
                <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Deliverables a team uploaded that storage no longer has, for {{ $term ? $term->label : 'every term' }}.</p>
            </div>
            <nav aria-label="Term" class="flex shrink-0 self-start rounded-lg bg-surface-container p-1 font-label-md text-label-md font-medium">
                @foreach (['Current term' => false, 'All terms' => true] as $label => $everything)
                    <a href="{{ route('super-admin.missing-files.index', $everything ? ['all' => 1] : []) }}" @if ($all === $everything) aria-current="page" @endif class="rounded-md px-space-md py-1.5 {{ $all === $everything ? 'bg-surface-container-lowest text-on-surface shadow-sm' : 'text-secondary hover:text-on-surface' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @if (! $report['reachable'])
            <div role="alert" class="mt-space-lg rounded-2xl bg-error-container p-space-md text-on-error-container sm:p-space-lg">
                <h2 class="font-heading text-[18px] font-semibold">The storage could not be read</h2>
                <p class="mt-1 font-body-md text-body-md">So this page cannot say which files are missing, and nobody can be told. Run the <a href="{{ route('super-admin.system') }}" class="font-semibold underline">storage test</a> to see which step fails.</p>
                <p class="mt-space-sm break-words font-body-sm text-body-sm">{{ $report['error'] }}</p>
            </div>
        @else
            <section aria-label="Result" class="mt-space-lg rounded-2xl bg-board p-space-md text-on-board sm:p-space-lg">
                <h2 class="font-heading text-[22px] font-semibold leading-tight tracking-tight text-white sm:text-[28px]">{{ $missing ? "{$missing} of {$report['checked']} uploaded ".Str::plural('file', $report['checked']).' '.($missing === 1 ? 'is' : 'are').' missing' : ($report['checked'] ? 'Every uploaded file is in storage' : 'No files uploaded yet') }}</h2>
                <p class="mt-space-xs font-body-md text-body-md">{{ $missing ? ($report['empty_storage'] ? 'Check the storage settings before asking anyone to upload again.' : ($needAction ? $needAction.' '.Str::plural('deliverable', $needAction).' '.($needAction === 1 ? 'needs' : 'need').' to be uploaded again.' : 'Newer versions exist, so no team has to do anything.')) : $report['checked'].' '.Str::plural('file', $report['checked']).' checked.' }}</p>
                @if ($report['checked'])
                    <div class="mt-space-md flex h-3 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">@if ($missing)<span class="min-w-2 bg-amber-300" style="flex: {{ $missing }}"></span>@endif @if ($report['checked'] > $missing)<span class="bg-board-seat-hover" style="flex: {{ $report['checked'] - $missing }}"></span>@endif</div>
                @endif
            </section>

            @if ($report['empty_storage'])
                <div role="alert" class="mt-space-md rounded-lg bg-amber-100 px-space-md py-space-sm font-body-md text-body-md text-amber-900">The storage answered but holds no uploaded files at all. That usually means the wrong bucket is configured, not that every file was lost. Run the <a href="{{ route('super-admin.system') }}" class="font-semibold underline">storage test</a> and check the settings before telling any team.</div>
            @endif

            @if ($rows)
                <ul class="mt-space-md divide-y divide-outline-variant/40">
                    @foreach ($rows as $r)
                        @php($v = $r['version'])
                        <li class="flex flex-col gap-space-sm py-space-md md:flex-row md:items-center md:gap-space-lg">
                            <div class="min-w-0 flex-1">
                                <p class="font-title-md text-[15px] font-semibold text-on-surface">{{ $r['team']?->alias ?? 'No team' }}</p>
                                <p class="font-body-md text-body-md text-on-surface">{{ $r['document']->deliverable->value }} {{ $r['document']->deliverable->title() }}, version {{ $v->number }} <span class="{{ $r['latest'] ? 'font-semibold text-error' : 'text-secondary' }}">({{ $r['latest'] ? 'current file' : 'older version' }})</span></p>
                                <p class="break-words font-body-sm text-body-sm text-secondary">{{ $v->original_name }}, {{ $v->humanSize() }}. Uploaded by {{ $v->uploader?->name ?? 'someone unknown' }} on {{ $v->created_at->timezone(config('academy.timezone'))->format('M j, Y g:i A') }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-space-md">
                                @if ($r['latest'])
                                    @if ($r['notified_at'])<span class="font-body-sm text-body-sm text-secondary">Last told {{ \Illuminate\Support\Carbon::parse($r['notified_at'])->diffForHumans() }}</span>@endif
                                    <form method="POST" action="{{ route('super-admin.missing-files.notify', $r['document']) }}">@csrf<button class="rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90">Tell the team</button></form>
                                @else
                                    <span class="font-body-sm text-body-sm text-secondary">A newer file exists</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</x-app-layout>
