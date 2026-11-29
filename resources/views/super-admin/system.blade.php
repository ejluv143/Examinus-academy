@php
    $db = $health['database']; $q = $health['queue']; $st = $health['storage']; $env = $health['environment'];
    $size = function (?int $b) { if ($b === null) return 'unknown'; foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $u) { if ($b < 1024 || $u === 'TB') return round($b, $i ? 1 : 0).' '.$u; $b /= 1024; } };
    $used = ($st['total_bytes'] && $st['free_bytes'] !== null) ? round(100 - $st['free_bytes'] / $st['total_bytes'] * 100) : null;
    $pill = fn (bool $ok) => $ok ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800';
@endphp
<x-app-layout>
    <x-slot name="title">System Health</x-slot>

    <div class="mx-auto w-full max-w-6xl px-space-lg py-space-xl">
        <div class="font-label-sm text-label-sm uppercase tracking-[0.14em] text-outline">Super Admin</div>
        <h1 class="mt-space-sm font-heading text-[28px] font-semibold leading-tight tracking-tight text-on-surface">System <span class="text-primary">health</span></h1>
        <p class="mt-1 max-w-2xl font-body-md text-body-md text-secondary">The database, the job queue, file storage and the server settings, checked when you open this page. Nothing here changes anything.</p>

        @if ($env['warnings'])
            <div role="alert" class="mt-space-lg rounded-xl bg-amber-50 p-space-md font-body-md text-body-md text-amber-900 ring-1 ring-amber-200">@foreach ($env['warnings'] as $w)<p>{{ $w }}</p>@endforeach</div>
        @endif

        <div class="mt-space-xl grid grid-cols-1 gap-space-xl lg:grid-cols-2">
            <section>
                <div class="flex items-center gap-space-sm"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Database</h2><span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold {{ $pill($db['ok']) }}">{{ $db['ok'] ? 'Connected' : 'Down' }}</span></div>
                @if ($db['ok'])
                    <dl class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40 font-body-md text-body-md">
                        @foreach ([['Engine', $db['driver'].($db['version'] ? ' '.$db['version'] : '')], ['Database', $db['name']], ['Response time', $db['latency_ms'].' ms'], ['Size', $db['size_mb'] !== null ? $db['size_mb'].' MB' : 'unknown'], ['Pending migrations', $db['pending_migrations'] ?? 'unknown']] as [$k, $v])
                            <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                        @endforeach
                    </dl>
                    @if (($db['pending_migrations'] ?? 0) > 0)<p class="mt-space-xs font-body-sm text-body-sm text-rose-700">Run <code>php artisan migrate</code>: the database is behind the code.</p>@endif
                @else
                    <p class="mt-space-sm font-body-md text-body-md text-rose-700">{{ $db['error'] }}</p>
                @endif
            </section>

            <section>
                <div class="flex items-center gap-space-sm"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Queue</h2><span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold {{ $pill(($q['failed'] ?? 0) === 0) }}">{{ ($q['failed'] ?? 0) === 0 ? 'No failed jobs' : $q['failed'].' failed' }}</span></div>
                <dl class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40 font-body-md text-body-md">
                    @foreach ([['Driver', $q['driver']], ['Waiting jobs', $q['pending'] ?? 'n/a'], ['Oldest waiting', $q['oldest_minutes'] !== null ? $q['oldest_minutes'].' min' : 'none'], ['Failed jobs', $q['failed'] ?? 'n/a']] as [$k, $v])
                        <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section>
                <div class="flex items-center gap-space-sm"><h2 class="font-heading text-[18px] font-semibold text-on-surface">Storage</h2><span class="rounded-full px-2 py-0.5 font-label-sm text-label-sm font-semibold {{ $pill($st['writable'] && ($used === null || $used < 90)) }}">{{ ! $st['writable'] ? 'Not writable' : (($used ?? 0) >= 90 ? 'Almost full' : 'OK') }}</span></div>
                <dl class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40 font-body-md text-body-md">
                    @foreach ([['Uploaded files', $size($st['uploads_bytes'])], ['Disk free', $size($st['free_bytes'])], ['Disk size', $size($st['total_bytes'])], ['Disk used', $used !== null ? $used.'%' : 'unknown']] as [$k, $v])
                        <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section>
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Environment</h2>
                <dl class="mt-space-sm divide-y divide-outline-variant/40 border-y border-outline-variant/40 font-body-md text-body-md">
                    @foreach ([['Environment', $env['name']], ['Debug mode', $env['debug'] ? 'on' : 'off'], ['Laravel', $env['laravel']], ['PHP', $env['php']], ['Cache', $env['cache']], ['Sessions', $env['session']], ['Mail', $env['mail']], ['Time zone', $env['timezone']]] as [$k, $v])
                        <div class="flex justify-between py-space-sm"><dt class="text-secondary">{{ $k }}</dt><dd class="font-data-tabular text-data-tabular text-on-surface">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>

        @if ($db['ok'] && $db['tables'])
            <section class="mt-space-xl">
                <h2 class="font-heading text-[18px] font-semibold text-on-surface">Tables</h2>
                <p class="font-body-sm text-body-sm text-secondary">Row counts are estimates from the database.</p>
                <table class="mt-space-sm w-full border-y border-outline-variant/40 font-body-md text-body-md">
                    <thead><tr class="text-left font-label-md text-label-md text-secondary"><th class="py-space-xs">Table</th><th class="py-space-xs text-right">Rows</th><th class="py-space-xs text-right">Size</th></tr></thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @foreach ($db['tables'] as $t)
                            <tr><td class="py-space-xs text-on-surface">{{ $t['name'] }}</td><td class="py-space-xs text-right font-data-tabular text-data-tabular text-secondary">{{ number_format($t['rows']) }}</td><td class="py-space-xs text-right font-data-tabular text-data-tabular text-secondary">{{ $size($t['bytes']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    </div>
</x-app-layout>
