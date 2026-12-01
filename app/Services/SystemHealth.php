<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

        $connections = null;
        try {
            $row = DB::selectOne("show status like 'Threads_connected'");
            $connections = $row ? (int) ($row->Value ?? $row->value ?? 0) : null;
        } catch (Throwable) {
            // Not every server or plan lets a user read this.
        }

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
