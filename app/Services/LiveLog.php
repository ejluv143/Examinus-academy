<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The app's own rolling log file, for the super admin Logs page.
 *
 * Render's access lines come from Apache and the app cannot read them, so the app writes one line per request
 * (and every warning or error, when the `live` channel is in LOG_STACK) to storage/logs/live.log. The page reads that
 * file back, newest first on load and then only what is new. Secrets are masked when written and again when shown.
 */
class LiveLog
{
    /** Pages the page itself polls, and probes that would only fill the log with noise. */
    private const QUIET = ['up', 'notifications/feed', 'super-admin/logs/feed'];

    public function path(): string
    {
        return (string) config('logging.channels.live.path');
    }

    /** One line per request: method, path (never the query string), status, time, who and from where. */
    public function request(Request $request, int $status, float $ms): void
    {
        $path = $request->path();
        if (in_array($path, self::QUIET, true)) {
            return;
        }

        $line = sprintf('%s /%s %d %dms user:%s ip:%s', $request->method(), ltrim($path === '/' ? '' : $path, '/'), $status, round($ms), $request->user()?->getAuthIdentifier() ?? '-', $request->ip());
        $level = $status >= 500 ? 'error' : (in_array($status, [401, 403, 419, 429], true) ? 'warning' : 'info');

        try {
            Log::channel('live')->{$level}($this->redact($line));
            if (random_int(1, 100) === 1) {
                $this->rotateIfBig();
            }
        } catch (Throwable) {
            // A log that cannot be written must never break the request.
        }
    }

    /** Keep the file small: past the cap it becomes live.log.1 and a fresh file starts. */
    public function rotateIfBig(): void
    {
        $path = $this->path();
        $max = (int) config('academy.live_log.max_kb', 5120) * 1024;

        if (is_file($path) && filesize($path) > $max) {
            @rename($path, $path.'.1');
        }
    }

    /**
     * @return array{entries: list<array<string, mixed>>, offset: int, reset: bool}
     */
    public function read(?int $offset, string $filter = 'all', string $search = '', int $limit = 300): array
    {
        $path = $this->path();
        if (! is_file($path)) {
            return ['entries' => [], 'offset' => 0, 'reset' => $offset !== null && $offset > 0];
        }

        $size = (int) filesize($path);
        $first = $offset === null || $offset < 0 || $offset > $size;   // first load, or the file was rotated
        $start = $first ? max(0, $size - 262144) : $offset;
        $length = min($size - $start, 524288);

        $handle = fopen($path, 'rb');
        fseek($handle, $start);
        $data = $length > 0 ? (string) fread($handle, $length) : '';
        fclose($handle);

        if ($first && $start > 0 && ($cut = strpos($data, "\n")) !== false) {
            $data = substr($data, $cut + 1);   // drop the line the cut went through
        }

        // Only whole lines: the offset moves to just after the last newline read.
        $last = strrpos($data, "\n");
        $next = $last === false ? $start : $start + $length - (strlen($data) - $last - 1);
        $data = $last === false ? '' : substr($data, 0, $last + 1);

        $entries = array_values(array_filter($this->parse($data), fn (array $e) => $this->matches($e, $filter, $search)));
        if (count($entries) > $limit) {
            $entries = array_slice($entries, -$limit);
        }

        return ['entries' => $entries, 'offset' => $last === false ? ($first ? $size : $start) : $next, 'reset' => $first && $offset !== null];
    }

    /** @return list<array<string, mixed>> */
    public function parse(string $text): array
    {
        $entries = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if ($line === '') {
                continue;
            }

            if (preg_match('/^\[(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(\w+): (.*)$/', $line, $m)) {
                $level = strtoupper($m[3]);
                $message = $this->redact($m[4]);
                $entries[] = [
                    'date' => $m[1], 'time' => $m[2], 'level' => $level, 'message' => $message, 'detail' => '',
                    'kind' => $this->kind($level, $message),
                ];
            } elseif ($entries) {
                $i = array_key_last($entries);
                if (strlen($entries[$i]['detail']) < 6000) {
                    $entries[$i]['detail'] .= ($entries[$i]['detail'] === '' ? '' : "\n").$this->redact($line);
                }
            }
        }

        return $entries;
    }

    private function kind(string $level, string $message): string
    {
        if (preg_match('/^(GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS) \//', $message)) {
            return 'request';
        }

        return match (true) {
            in_array($level, ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true) => 'error',
            $level === 'WARNING' => 'warning',
            default => 'info',
        };
    }

    /** @param  array<string, mixed>  $entry */
    private function matches(array $entry, string $filter, string $search): bool
    {
        $ok = match ($filter) {
            'error' => in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true),
            'warning' => $entry['level'] === 'WARNING',
            'request' => $entry['kind'] === 'request',
            default => true,
        };

        return $ok && ($search === '' || stripos($entry['message'].' '.$entry['detail'], $search) !== false);
    }

    /** Mask tokens, signed-link parts and anything that looks like a credential. */
    public function redact(string $text): string
    {
        $rules = [
            '#(/reset-password/)[^\s/?"\']+#' => '$1[token]',
            '#(/verify-email/\d+/)[A-Za-z0-9]{16,}#' => '$1[hash]',
            '#(signature=)[A-Za-z0-9]+#' => '$1[hidden]',
            '#Bearer\s+[A-Za-z0-9._~+/=-]+#' => 'Bearer [hidden]',
            '#\b(re_[A-Za-z0-9_]{16,}|rnd_[A-Za-z0-9]{16,}|ya29\.[A-Za-z0-9._-]{16,}|1//[A-Za-z0-9_-]{20,})#' => '[hidden]',
            '#(?i)((?:password|passwd|secret|token|api[_-]?key|authorization|client_secret|refresh_token)["\']?\s*[:=]\s*["\']?)[^\s"\',}&;]+#' => '$1[hidden]',
        ];

        return (string) preg_replace(array_keys($rules), array_values($rules), $text);
    }
}
