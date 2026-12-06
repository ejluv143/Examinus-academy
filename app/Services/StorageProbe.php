<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Throwable;

/**
 * A real test of where uploads are kept: write a small file, read it back, check its size, delete it.
 * The upload disk is configured not to throw, so a wrong key or region only shows as a quiet "false" in the app;
 * this check uses a copy of the same disk that does throw, to show the real reason.
 */
class StorageProbe
{
    /** @param Closure(): Filesystem|null $disk builds the disk to test; the real upload disk, set to throw, when null */
    public function __construct(private ?Closure $disk = null) {}

    /** Where uploads go, for the page. Never includes the key or secret. */
    public function describe(): array
    {
        $config = config('filesystems.disks.local');
        $driver = $config['driver'] ?? 'local';

        if ($driver === 's3') {
            return [
                'driver' => 'S3-compatible bucket',
                'endpoint' => $config['endpoint'] ?? 'AWS default',
                'bucket' => $config['bucket'] ?? '(not set)',
                'region' => $config['region'] ?? '(not set)',
                'credentials' => (filled($config['key'] ?? null) && filled($config['secret'] ?? null)) ? 'key and secret are set' : 'key or secret is missing',
            ];
        }

        return ['driver' => 'This server\'s disk', 'folder' => 'storage/app/private'];
    }

    /** @return array{ok: bool, steps: list<array{name: string, ok: bool, ms: int, error: ?string}>} */
    public function run(): array
    {
        $key = '_health/probe-'.Str::uuid().'.txt';
        $payload = 'examinus storage check '.Str::random(24);
        $steps = [];
        $disk = null;

        $step = function (string $name, Closure $do) use (&$steps): bool {
            $start = hrtime(true);
            $error = null;
            try {
                $ok = $do() !== false;
                $error = $ok ? null : 'The storage answered "no" without saying why.';
            } catch (Throwable $e) {
                $ok = false;
                $error = $this->reason($e);
            }
            $steps[] = ['name' => $name, 'ok' => $ok, 'ms' => (int) round((hrtime(true) - $start) / 1e6), 'error' => $error];

            return $ok;
        };

        try {
            if ($step('Connect', function () use (&$disk) {
                $disk = $this->disk();
            })
                && $step('Write a test file', fn () => $disk->put($key, $payload))
                && $step('Check its size', fn () => $disk->size($key) === strlen($payload) ?: throw new \RuntimeException('The stored size does not match what was written.'))
                && $step('Read it back', fn () => $disk->get($key) === $payload ?: throw new \RuntimeException('The stored content does not match what was written.'))
            ) {
                // Delete is part of the check too: a bucket we can write to but not clean up would fill silently.
                $step('Delete it', fn () => $disk->delete($key));
            }
        } finally {
            // If a step failed after the write, still try to remove the test file; ignore whatever this raises.
            if ($disk && collect($steps)->contains(fn ($s) => ! $s['ok']) && collect($steps)->contains(fn ($s) => $s['name'] === 'Write a test file' && $s['ok'])) {
                try {
                    $disk->delete($key);
                } catch (Throwable) {
                }
            }
        }

        return ['ok' => $steps !== [] && collect($steps)->every(fn ($s) => $s['ok']) && count($steps) === 5, 'steps' => $steps];
    }

    private function disk(): Filesystem
    {
        if ($this->disk) {
            return ($this->disk)();
        }

        return UploadDisk::throwing();
    }

    /** The underlying reason, on one line, with the configured key and secret blanked out in case the provider echoes them. */
    private function reason(Throwable $e): string
    {
        $text = preg_replace('/\s+/', ' ', ($e->getPrevious() ?? $e)->getMessage());
        foreach ([config('filesystems.disks.local.key'), config('filesystems.disks.local.secret')] as $secret) {
            if (filled($secret)) {
                $text = str_replace($secret, '***', $text);
            }
        }

        return Str::limit($text, 400);
    }
}
