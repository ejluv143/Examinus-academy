@php
    $rows = $report['rows'];
    $needAction = collect($rows)->where('latest', true);
@endphp
<x-app-layout>
    <x-slot name="title">Missing Files</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">Missing <span class="text-primary">files</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Uploads the database knows about but the storage no longer has, for {{ $term ? $term->label : 'every term' }}. The storage is listed once and compared, so this is quick even with many files. Only deliverable uploads are checked here.</p>

        @if (session('status'))<div class="mt-space-lg rounded-lg bg-secondary-container px-space-md py-space-sm font-body-md text-body-md text-on-secondary-container">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mt-space-lg rounded-lg bg-error-container px-space-md py-space-sm font-body-md text-body-md text-on-error-container">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        <div class="mt-space-md flex items-center gap-space-sm font-label-md text-label-md">
            <a href="{{ route('super-admin.missing-files.index') }}" @class(['rounded-full px-space-md py-1', 'bg-primary text-on-primary' => ! $all, 'bg-surface-container text-on-surface' => $all])>Current term</a>
            <a href="{{ route('super-admin.missing-files.index', ['all' => 1]) }}" @class(['rounded-full px-space-md py-1', 'bg-primary text-on-primary' => $all, 'bg-surface-container text-on-surface' => ! $all])>All terms</a>
        </div>

        @if (! $report['reachable'])
            <div role="alert" class="mt-space-lg rounded-xl bg-rose-50 p-space-md text-rose-900 ring-1 ring-rose-200">
                <p class="font-label-md text-label-md font-semibold">The storage could not be read, so nothing can be said about missing files.</p>
                <p class="mt-1 break-words font-data-tabular text-data-tabular">{{ $report['error'] }}</p>
                <p class="mt-1 font-body-md text-body-md">Run the <a href="{{ route('super-admin.system') }}" class="font-semibold underline">storage test</a> to see which step fails. No files are shown as missing and nobody can be notified until this works.</p>
            </div>
        @else
            @if ($report['empty_storage'])
                <div role="alert" class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">The storage answered but holds no uploaded files at all. That usually means the wrong bucket is configured, not that every file was lost. Run the <a href="{{ route('super-admin.system') }}" class="font-semibold underline">storage test</a> and check the settings before telling any team.</div>
            @endif

            <p class="mt-space-lg font-body-md text-body-md text-secondary"><span class="font-semibold text-on-surface">{{ count($rows) }}</span> of {{ $report['checked'] }} uploaded {{ \Illuminate\Support\Str::plural('file', $report['checked']) }} {{ count($rows) === 1 ? 'is' : 'are' }} missing{{ $needAction->isNotEmpty() ? ', and '.$needAction->count().' '.($needAction->count() === 1 ? 'team needs' : 'teams need').' to upload again' : '' }}.</p>

            @if ($rows)
                <div class="mt-space-md overflow-x-auto rounded-xl ring-1 ring-outline-variant/40">
                    <table class="w-full min-w-[56rem] text-left font-body-md text-body-md">
                        <thead class="bg-surface-container-low font-label-md text-label-md text-secondary"><tr><th class="px-space-md py-space-sm">Team</th><th class="px-space-md py-space-sm">Deliverable</th><th class="px-space-md py-space-sm">File</th><th class="px-space-md py-space-sm">Uploaded by</th><th class="px-space-md py-space-sm">Action</th></tr></thead>
                        <tbody class="divide-y divide-outline-variant/40">
                            @foreach ($rows as $r)
                                @php $v = $r['version']; @endphp
                                <tr>
                                    <td class="px-space-md py-space-sm font-semibold text-on-surface">{{ $r['team']?->alias ?? '—' }}</td>
                                    <td class="px-space-md py-space-sm"><span class="font-semibold">{{ $r['document']->deliverable->value }}</span> <span class="text-secondary">· {{ $r['document']->deliverable->title() }}</span><div class="text-secondary">Version {{ $v->number }} {!! $r['latest'] ? '<span class="rounded-full bg-rose-100 px-2 py-0.5 font-label-sm text-label-sm font-semibold text-rose-800">current file</span>' : '<span class="font-label-sm text-label-sm">older version</span>' !!}</div></td>
                                    <td class="max-w-[16rem] px-space-md py-space-sm"><div class="truncate" title="{{ $v->original_name }}">{{ $v->original_name }}</div><div class="text-secondary">{{ $v->humanSize() }} · {{ $v->created_at->format('M j, Y g:i A') }}</div></td>
                                    <td class="px-space-md py-space-sm">{{ $v->uploader?->name ?? 'unknown' }}</td>
                                    <td class="px-space-md py-space-sm">
                                        @if ($r['latest'])
                                            <form method="POST" action="{{ route('super-admin.missing-files.notify', $r['document']) }}">@csrf
                                                <button class="rounded-full bg-primary px-space-md py-1 font-label-md text-label-md font-semibold text-on-primary hover:bg-primary-container">Tell the team</button>
                                            </form>
                                            @if ($r['notified_at'])<div class="mt-1 font-body-sm text-body-sm text-secondary">Last told {{ \Illuminate\Support\Carbon::parse($r['notified_at'])->diffForHumans() }}</div>@endif
                                        @else
                                            <span class="font-body-sm text-body-sm text-secondary">A newer file exists</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mt-space-md rounded-xl bg-emerald-50 p-space-md font-body-md text-body-md text-emerald-900 ring-1 ring-emerald-200">Every uploaded file is in storage.</div>
            @endif
        @endif
    </div>
</x-app-layout>
