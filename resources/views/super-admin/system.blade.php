@php
    $db = $health['database']; $q = $health['queue']; $st = $health['storage']; $env = $health['environment'];
    $size = function (?int $b) { if ($b === null) return 'unknown'; foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $u) { if ($b < 1024 || $u === 'TB') return round($b, $i ? 1 : 0).' '.$u; $b /= 1024; } };
    $used = ($st['total_bytes'] && $st['free_bytes'] !== null) ? round(100 - $st['free_bytes'] / $st['total_bytes'] * 100) : null;
    $pill = fn (bool $ok) => $ok ? 'text-secondary' : 'font-semibold text-error';
    $broken = collect($checks)->where('ok', false)->count();
    $largest = max(1, collect($db['tables'] ?? [])->max('bytes'));
@endphp
<x-app-layout>
    <x-slot name="title">System Health</x-slot>

    <div class="mx-auto w-full max-w-7xl px-space-md py-space-xl sm:px-space-lg">
        <h1 class="font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">System health</h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">Checked when you open this page. Reload to check again.</p>

        <section aria-label="Result" class="mt-space-lg rounded-2xl bg-board p-space-md text-on-board sm:p-space-lg">
            <h2 class="flex items-center gap-space-sm font-heading text-[24px] font-semibold leading-tight tracking-tight text-white sm:text-[30px]"><span class="material-symbols-outlined text-[32px] {{ $broken ? 'text-amber-300' : 'text-emerald-300' }}" aria-hidden="true">{{ $broken ? 'error' : 'check_circle' }}</span>{{ $broken ? $broken.' '.Str::plural('check', $broken).' '.($broken === 1 ? 'needs' : 'need').' attention' : 'Everything is working' }}</h2>
            <dl class="mt-space-lg grid grid-cols-1 gap-space-xs sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($checks as $check)
                    <div class="rounded-t-xl rounded-b-[4px] p-space-md {{ $check['ok'] ? 'bg-board-seat/60' : 'bg-amber-300 text-board' }}">
                        <dt class="font-body-md text-body-md">{{ $check['label'] }}</dt>
                        <dd class="mt-0.5 font-title-md text-[16px] font-semibold {{ $check['ok'] ? 'text-white' : '' }}">{{ $check['note'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($env['warnings'])
            <div role="alert" class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">@foreach ($env['warnings'] as $w)<p>{{ $w }}</p>@endforeach</div>
        @endif

        {{-- Where uploaded files are kept, with a real test of it. --}}
        @php $check = session('storage_check'); @endphp
        <section class="mt-space-xl rounded-2xl bg-surface-container-low p-space-md sm:p-space-lg" aria-labelledby="upload-storage-h">
            <div class="flex flex-col justify-between gap-space-sm sm:flex-row sm:items-start">
                <div>
                    <h2 id="upload-storage-h" class="font-heading text-[18px] font-semibold text-on-surface">Upload storage</h2>
                    <p class="mt-1 max-w-xl font-body-md text-body-md text-secondary">Where students' files are kept. The test writes a tiny file, reads it back, then deletes it. If uploads are failing, this shows why.</p>
                </div>
                <form method="POST" action="{{ route('super-admin.system.storage') }}">@csrf
                    <button class="rounded-lg bg-primary px-space-md py-2 font-label-md text-label-md font-medium text-on-primary hover:opacity-90">Run the storage test</button>
                </form>
            </div>
            <dl class="mt-space-md grid grid-cols-1 gap-x-space-lg gap-y-1 font-body-md text-body-md sm:grid-cols-2">
                @foreach ($storageWhere as $k => $v)
                    <div class="flex justify-between gap-space-sm border-b border-outline-variant/40 py-space-xs"><dt class="capitalize text-secondary">{{ $k }}</dt><dd class="min-w-0 truncate text-right font-data-tabular text-data-tabular text-on-surface" title="{{ $v }}">{{ $v }}</dd></div>
                @endforeach
            </dl>
            @if ($check)
                <div role="status" class="mt-space-md rounded-lg p-space-md ring-1 {{ $check['ok'] ? 'bg-emerald-50 text-emerald-900 ring-emerald-200' : 'bg-rose-50 text-rose-900 ring-rose-200' }}">
                    <p class="font-label-md text-label-md font-semibold">{{ $check['ok'] ? 'Storage works: it can write, read and delete files.' : 'Storage has a problem. Uploads will fail until it is fixed.' }} <span class="font-normal text-secondary">Checked {{ $check['at'] }}</span></p>
                    <ul class="mt-space-xs space-y-1 font-body-md text-body-md">
                        @foreach ($check['steps'] as $stp)
                            <li class="flex items-start gap-space-xs"><span class="material-symbols-outlined text-[18px] {{ $stp['ok'] ? 'text-emerald-700' : 'text-rose-700' }}">{{ $stp['ok'] ? 'check_circle' : 'cancel' }}</span><span><span class="font-semibold">{{ $stp['name'] }}</span> <span class="text-secondary">{{ $stp['ms'] }} ms</span>@if ($stp['error'])<br><span class="break-words font-data-tabular text-data-tabular">{{ $stp['error'] }}</span>@endif</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <div class="mt-space-xl grid grid-cols-1 gap-space-xl lg:grid-cols-2">
            <section>
                <div class="flex items-baseline justify-between gap-space-sm"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Database</h2><span class="font-body-md text-body-md {{ $pill($db['ok']) }}">{{ $db['ok'] ? 'Connected' : 'Down' }}</span></div>
                @if ($db['ok'])
                    <dl class="mt-space-sm divide-y divide-outline-variant/40 font-body-md text-body-md">
                        @foreach ([['Engine', $db['driver'].($db['version'] ? ' '.$db['version'] : '')], ['Database', $db['name']], ['Response time', $db['latency_ms'].' ms'], ['Size', $db['size_mb'] !== null ? $db['size_mb'].' MB' : 'unknown'], ['Pending migrations', $db['pending_migrations'] ?? 'unknown']] as [$k, $v])
                            <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="text-right tabular-nums text-on-surface">{{ $v }}</dd></div>
                        @endforeach
                    </dl>
                    @if (($db['pending_migrations'] ?? 0) > 0)<p class="mt-space-xs font-body-sm text-body-sm text-rose-700">Run <code>php artisan migrate</code>: the database is behind the code.</p>@endif
                @else
                    <p class="mt-space-sm font-body-md text-body-md text-rose-700">{{ $db['error'] }}</p>
                @endif
            </section>

            <section>
                <div class="flex items-baseline justify-between gap-space-sm"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Queue</h2><span class="font-body-md text-body-md {{ $pill(($q['failed'] ?? 0) === 0) }}">{{ ($q['failed'] ?? 0) === 0 ? 'No failed jobs' : $q['failed'].' failed' }}</span></div>
                <dl class="mt-space-sm divide-y divide-outline-variant/40 font-body-md text-body-md">
                    @foreach ([['Driver', $q['driver']], ['Waiting jobs', $q['pending'] ?? 'n/a'], ['Oldest waiting', $q['oldest_minutes'] !== null ? $q['oldest_minutes'].' min' : 'none'], ['Failed jobs', $q['failed'] ?? 'n/a']] as [$k, $v])
                        <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section>
                <div class="flex items-baseline justify-between gap-space-sm"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Server disk</h2><span class="font-body-md text-body-md {{ $pill($st['writable'] && ($used === null || $used < 90)) }}">{{ ! $st['writable'] ? 'Not writable' : (($used ?? 0) >= 90 ? 'Almost full' : 'OK') }}</span></div>
                <dl class="mt-space-sm divide-y divide-outline-variant/40 font-body-md text-body-md">
                    @foreach ([['Uploaded files', $size($st['uploads_bytes'])], ['Disk free', $size($st['free_bytes'])], ['Disk size', $size($st['total_bytes'])], ['Disk used', $used !== null ? $used.'%' : 'unknown']] as [$k, $v])
                        <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section>
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Environment</h2>
                <dl class="mt-space-sm divide-y divide-outline-variant/40 font-body-md text-body-md">
                    @foreach ([['Environment', $env['name']], ['Debug mode', $env['debug'] ? 'on' : 'off'], ['Laravel', $env['laravel']], ['PHP', $env['php']], ['Cache', $env['cache']], ['Sessions', $env['session']], ['Mail', $env['mail']], ['Time zone', $env['timezone']]] as [$k, $v])
                        <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>

        @if ($db['ok'])
            {{-- Database usage: what the provider's console shows, as far as the app itself can measure it. --}}
            <section class="mt-space-xl" aria-labelledby="usage-h">
                <h2 id="usage-h" class="font-heading text-[18px] font-semibold text-on-surface">Database usage</h2>
                <div class="mt-space-sm grid grid-cols-1 gap-space-md md:grid-cols-3">
                    <div class="rounded-xl bg-surface-container-low p-space-md">
                        <div class="font-label-md text-label-md text-secondary">Response time</div>
                        <div class="mt-1 font-heading text-[26px] font-semibold text-on-surface">{{ $db['latency_ms'] }} <span class="text-[14px] font-normal text-secondary">ms avg</span></div>
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">Slowest of 5 checks: {{ $db['slowest_ms'] }} ms</p>
                    </div>
                    <div class="rounded-xl bg-surface-container-low p-space-md">
                        <div class="font-label-md text-label-md text-secondary">Connections now</div>
                        @if ($db['connections'] !== null)
                            <div class="mt-1 font-heading text-[26px] font-semibold text-on-surface">{{ $db['connections'] }}</div>
                        @else
                            <div class="mt-1 font-heading text-[18px] font-semibold text-on-surface">Not readable on this database</div>
                        @endif
                        <p class="mt-1 font-body-sm text-body-sm text-secondary">Open sessions on the database server.</p>
                    </div>
                    <div class="rounded-xl bg-surface-container-low p-space-md">
                        <div class="font-label-md text-label-md text-secondary">Storage used</div>
                        <div class="mt-1 font-heading text-[26px] font-semibold text-on-surface">{{ $db['size_mb'] !== null ? $db['size_mb'].' MB' : 'unknown' }}</div>
                        @if ($db['used_pct'] !== null)
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-container-highest" role="progressbar" aria-valuenow="{{ $db['used_pct'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Storage used"><div class="h-full rounded-full {{ $db['used_pct'] >= 80 ? 'bg-rose-500' : 'bg-primary' }}" style="width: {{ max(1, $db['used_pct']) }}%"></div></div>
                            <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $db['used_pct'] }}% of {{ number_format($db['quota_mb']) }} MB allowed</p>
                        @endif
                    </div>
                </div>
                <p class="mt-space-sm font-body-sm text-body-sm text-secondary">
                    Request Units (the plan allows {{ number_format($db['ru_quota']) }} a month) are counted only by the database provider, so they cannot be read from here.
                    @if ($db['console_url'])<a href="{{ $db['console_url'] }}" target="_blank" rel="noopener" class="font-medium text-primary hover:underline">Open the provider console</a>@endif
                </p>
            </section>
        @endif

        @if ($db['ok'] && $db['tables'])
            <details class="group mt-space-xl">
                <summary class="flex cursor-pointer list-none items-center gap-space-xs font-heading text-[18px] font-semibold text-on-surface"><span class="material-symbols-outlined transition-transform group-open:rotate-90" aria-hidden="true">chevron_right</span>{{ count($db['tables']) }} tables</summary>
                <p class="mt-1 font-body-sm text-body-sm text-secondary">Largest first. Row counts are estimates from the database.</p>
                <table class="mt-space-sm w-full font-body-md text-body-md">
                    <thead><tr class="text-left font-label-md text-label-md text-secondary"><th class="py-space-xs font-medium">Table</th><th class="hidden w-1/3 sm:table-cell"><span class="sr-only">Share of the largest</span></th><th class="py-space-xs text-right font-medium">Rows</th><th class="py-space-xs text-right font-medium">Size</th></tr></thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @foreach ($db['tables'] as $t)
                            <tr><td class="break-all py-space-xs text-on-surface">{{ $t['name'] }}</td><td class="hidden sm:table-cell" aria-hidden="true"><span class="block h-2 rounded-full bg-primary-fixed-dim" style="width: {{ max(1, round($t['bytes'] / $largest * 100)) }}%"></span></td><td class="py-space-xs text-right tabular-nums text-secondary">{{ number_format($t['rows']) }}</td><td class="py-space-xs text-right tabular-nums text-secondary">{{ $size($t['bytes']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif
    </div>
</x-app-layout>
