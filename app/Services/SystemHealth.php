<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/** Read-only checks of the database, queue, storage and environment, for the super admin. */
class SystemHealth
{
    /** @return array<string, mixed> */
    public function report(): array
    {
        return [
            'database' => $this->database(),
            'queue' => $this->queue(),
            'storage' => $this->storage(),
            'environment' => $this->environment(),
        ];
    }

    /**
     * The system checks in plain words.
     *
     * @param  array<string, mixed>  $report
     * @return list<array{label: string, ok: bool, note: string}>
     */
    public function checks(array $report): array
    {
        $pending = $report['database']['pending_migrations'] ?? 0;
        $failed = $report['queue']['failed'] ?? 0;
        $warnings = $report['environment']['warnings'];

        return [
            ['label' => 'Database', 'ok' => $report['database']['ok'] && $pending === 0, 'note' => match (true) {
                ! $report['database']['ok'] => 'Cannot be reached',
                $pending > 0 => $pending.' '.Str::plural('update', $pending).' not applied',
                default => 'Answers in '.$report['database']['latency_ms'].' ms',
            }],
            ['label' => 'Background jobs', 'ok' => $failed === 0, 'note' => $failed > 0 ? $failed.' failed' : ($report['queue']['pending'] ?? 0).' waiting'],
            ['label' => 'Server storage', 'ok' => $report['storage']['writable'], 'note' => $report['storage']['writable'] ? 'Can save files' : 'Cannot save files'],
            ['label' => 'Server settings', 'ok' => ! $warnings, 'note' => $warnings ? count($warnings).' to fix' : 'Nothing to fix'],
        ];
    }

    private function database(): array
    {
        // Five quick round trips: the average and the slowest show whether the database is keeping up.
        $times = [];
        try {
            foreach (range(1, 5) as $i) {
                $start = hrtime(true);
                DB::select('select 1');
                $times[] = (hrtime(true) - $start) / 1e6;
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'Cannot reach the database.'];
        }
        $ms = round(array_sum($times) / count($times), 1);
        $slowest = round(max($times), 1);

        $connections = $this->connections();

        $driver = DB::getDriverName();
        $name = DB::getDatabaseName();
        $tables = [];
        $sizeMb = null;
        $version = null;

        try {
            $version = DB::selectOne('select version() as v')->v ?? null;
            if ($driver === 'mysql') {
                $rows = DB::select('select table_name as t, table_rows as r, data_length + index_length as bytes from information_schema.tables where table_schema = ? order by bytes desc', [$name]);
                foreach ($rows as $row) {
                    $tables[] = ['name' => $row->t, 'rows' => (int) $row->r, 'bytes' => (int) $row->bytes];
                }
                $sizeMb = round(array_sum(array_column($tables, 'bytes')) / 1048576, 2);
            }
        } catch (Throwable) {
            // Size is a nice-to-have; the connection itself works.
        }

        $pending = 0;
        try {
            $repository = app('migration.repository');
            $ran = $repository->getRan();
            $files = array_keys(app('migrator')->getMigrationFiles(database_path('migrations')));
            $pending = count(array_diff($files, $ran));
        } catch (Throwable) {
            $pending = null;
        }

        $quotaMb = (int) config('academy.database.storage_quota_mb');
        $usedPct = ($sizeMb !== null && $quotaMb > 0) ? min(100, round($sizeMb / $quotaMb * 100, 1)) : null;

        return [
            'ok' => true, 'driver' => $driver, 'name' => $name, 'version' => $version,
            'latency_ms' => $ms, 'slowest_ms' => $slowest, 'connections' => $connections,
            'size_mb' => $sizeMb, 'quota_mb' => $quotaMb, 'used_pct' => $usedPct,
            'ru_quota' => (int) config('academy.database.request_units_quota'), 'console_url' => config('academy.database.console_url'),
            'tables' => $tables, 'pending_migrations' => $pending,
        ];
    }

    /**
     * Open sessions on the database server. MySQL reports them in SHOW STATUS; TiDB does not, so its process list is
     * counted instead. Null when neither can be read (some plans do not let a user see this).
     */
    private function connections(): ?int
    {
        $attempts = [
            ["show status like 'Threads_connected'", fn (object $row) => $row->Value ?? $row->value ?? null],
            ['select count(*) as total from information_schema.processlist', fn (object $row) => $row->total ?? $row->TOTAL ?? null],
        ];

        foreach ($attempts as [$sql, $pick]) {
            try {
                $row = $this->firstRow($sql);
                $count = $row ? $pick($row) : null;
                if ($count !== null) {
                    return (int) $count;
                }
            } catch (Throwable) {
                // Try the next way of counting.
            }
        }

        return null;
    }

    protected function firstRow(string $sql): ?object
    {
        return DB::selectOne($sql);
    }

    private function queue(): array
    {
        $driver = config('queue.default');
        $out = ['driver' => $driver, 'pending' => null, 'failed' => null, 'oldest_minutes' => null];

        try {
            if ($driver === 'database' && Schema::hasTable('jobs')) {
                $out['pending'] = DB::table('jobs')->count();
                $oldest = DB::table('jobs')->min('created_at');
                $out['oldest_minutes'] = $oldest ? (int) floor((time() - $oldest) / 60) : null;
            }
            if (Schema::hasTable('failed_jobs')) {
                $out['failed'] = DB::table('failed_jobs')->count();
            }
        } catch (Throwable) {
        }

        return $out;
    }

    private function storage(): array
    {
        $path = storage_path('app');
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        $bytes = 0;
        $dir = storage_path('app/private');
        if (is_dir($dir)) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $bytes += $file->getSize();
            }
        }

        return [
            'uploads_bytes' => $bytes,
            'free_bytes' => $free === false ? null : (int) $free,
            'total_bytes' => $total === false ? null : (int) $total,
            'writable' => is_writable(storage_path()),
        ];
    }

    private function environment(): array
    {
        $env = app()->environment();
        $warnings = [];
        if ($env === 'production' && config('app.debug')) {
            $warnings[] = 'Debug mode is on in production. Turn APP_DEBUG off.';
        }
        if ($env === 'production' && config('mail.default') === 'log') {
            $warnings[] = 'Mail is set to "log", so no email is actually sent.';
        }
        if ($env === 'production' && ! str_starts_with((string) config('app.url'), 'https://')) {
            $warnings[] = 'APP_URL is not https.';
        }

        return [
            'name' => $env,
            'debug' => (bool) config('app.debug'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'cache' => config('cache.default'),
            'session' => config('session.driver'),
            'mail' => config('mail.default'),
            'timezone' => config('app.timezone'),
            'warnings' => $warnings,
        ];
    }
}
