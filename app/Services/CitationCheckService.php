<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Citation Check: looks each reference up in OpenAlex and says whether it is a real paper and whether the details match.
 * No AI: it compares wording. Only the reference text the student gave is sent to OpenAlex, never who they are.
 */
class CitationCheckService
{
    public const MAX = 40;

    public function __construct(private CompassService $compass, private ScopeCheckService $files) {}

    /** Splits a pasted list (any style, or BibTeX) into separate references. */
    public function split(string $text): array
    {
        $text = str_replace("\r", "\n", $text);
        if (preg_match_all('/@\w+\s*\{(.*?)\n\}/s', $text, $m) && count($m[1]) > 0) {
            return collect($m[1])->map(function ($body) {
                $f = fn ($k) => preg_match('/\b'.$k.'\s*=\s*[{"](.*?)[}"]\s*,?\s*(?:\n|$)/is', $body, $x) ? trim(preg_replace('/[{}\s]+/', ' ', $x[1])) : '';

                return trim($f('author').' ('.$f('year').'). '.$f('title').'. '.($f('journal') ?: $f('booktitle')).' '.$f('doi'));
            })->filter(fn ($r) => mb_strlen($r) > 12)->values()->all();
        }
        // Blank lines separate references; if there are none, one line is one reference.
        $parts = preg_split('/\n\s*\n/', trim($text));
        if (count($parts) < 2) {
            $parts = preg_split('/\n/', trim($text));
        }
        $refs = [];
        foreach ($parts as $p) {
            $p = trim(preg_replace('/\s+/', ' ', $p));
            $p = trim(preg_replace('/^(\[\d+\]|\d+[\.\)])\s*/', '', $p));
            if (mb_strlen($p) >= 20) {
                $refs[] = $p;
            }
        }

        return $refs;
    }

    /** The reference list inside an uploaded file: whatever follows the last "References" heading, else the whole file. */
    public function fromFile(UploadedFile $file): array
    {
        [$text] = $this->files->extract($file);
        if (preg_match_all('/^\s*(references|bibliography|works cited|reference list|literature cited)\s*$/im', $text, $m, PREG_OFFSET_CAPTURE) && $m[0]) {
            $text = substr($text, end($m[0])[1] + strlen(end($m[0])[0]));
        }
        // Lines of a file wrap mid-reference, so join continuation lines: a new reference starts with a capital and a name, a number or a bracket.
        $lines = preg_split('/\n/', $text);
        $joined = [];
        foreach ($lines as $l) {
            $l = trim($l);
            if ($l === '') {
                continue;
            }
            if ($joined && ! preg_match('/^(\[\d+\]|\d+[\.\)]|\p{Lu}[\p{L}\'’\-]+,\s+\p{Lu}\.?)/u', $l)) {
                $joined[count($joined) - 1] .= ' '.$l;
            } else {
                $joined[] = $l;
            }
        }

        return $this->split(implode("\n\n", $joined));
    }

    /** @return array{refs: list<array>, counts: array} */
    public function check(array $refs): array
    {
        if ($refs === []) {
            throw new RuleViolation('No references were found. Paste one reference per line, or a list separated by blank lines.');
        }
        if (count($refs) > self::MAX) {
            throw new RuleViolation('That is '.count($refs).' references. Citation Check reads up to '.self::MAX.' at a time; split the list.');
        }

        $parsed = collect($refs)->map(fn ($r) => $this->parse($r))->all();
        try {
            $responses = Http::pool(function (Pool $pool) use ($parsed) {
                $key = config('services.openalex.key');
                foreach ($parsed as $i => $p) {
                    $req = $pool->as((string) $i)->timeout(20)->acceptJson();
                    if ($key) {
                        $req = $req->withToken($key);
                    }
                    $params = ['per-page' => 5, 'select' => 'id,title,publication_year,doi,authorships,primary_location,cited_by_count,type'];
                    $p['doi'] ? $params['filter'] = 'doi:https://doi.org/'.$p['doi'] : $params['search'] = $p['query'];
                    $req->get('https://api.openalex.org/works', $params);
                }
            });
        } catch (\Throwable) {
            throw new RuleViolation('The paper search did not answer. Nothing was saved; try again in a moment.');
        }

        $out = [];
        $failed = 0;
        foreach ($parsed as $i => $p) {
            $res = $responses[(string) $i] ?? null;
            if (! $res instanceof Response || ! $res->ok()) {
                $failed++;
                $out[] = $p + ['status' => 'unknown', 'match' => null, 'notes' => ['The search did not answer for this one.']];

                continue;
            }
            $out[] = $p + $this->judge($p, $res->json('results') ?? []);
        }
        if ($failed === count($parsed)) {
            throw new RuleViolation('The paper search did not answer. Nothing was saved; try again in a moment.');
        }

        $c = collect($out)->countBy('status');

        return ['refs' => $out, 'counts' => ['found' => $c['found'] ?? 0, 'check' => $c['check'] ?? 0, 'missing' => $c['missing'] ?? 0, 'unknown' => $c['unknown'] ?? 0]];
    }

    /** Pulls out the DOI, year, first author surname and a title guess; the rest of the text is the search query. */
    private function parse(string $ref): array
    {
        $doi = preg_match('/10\.\d{4,9}\/[^\s"<>]+/', $ref, $m) ? rtrim($m[0], '.,;)') : null;
        $year = preg_match('/\(?\b((?:19|20)\d{2})[a-z]?\b\)?/', $ref, $y) ? (int) $y[1] : null;
        $author = preg_match('/^\W*(\p{Lu}[\p{L}\'’\-]+)/u', $ref, $a) ? $a[1] : null;
        $title = null;
        if (preg_match('/\((?:19|20)\d{2}[a-z]?\)\.?\s*([^.?!]{12,}?[.?!])/u', $ref, $t) || preg_match('/["“]([^"”]{12,})["”]/u', $ref, $t)) {
            $title = trim($t[1], ' .');
        }
        $query = $title ?: trim(preg_replace('/https?:\/\/\S+|10\.\d{4,9}\/\S+|\b(19|20)\d{2}[a-z]?\b|[^\p{L}\p{N}\s]/u', ' ', $ref));

        return ['text' => Str::limit($ref, 400, '…'), 'doi' => $doi, 'year' => $year, 'author' => $author, 'title' => $title, 'query' => Str::limit(preg_replace('/\s+/', ' ', $query), 250, '')];
    }

    /** Compares the best candidates with the reference. found: the details agree; check: a real paper but something differs; missing: nothing close. */
    private function judge(array $p, array $works): array
    {
        $best = null;
        $bestScore = 0.0;
        $refWords = $this->words($p['text']);
        foreach ($works as $w) {
            $tw = $this->words($w['title'] ?? '');
            if (count($tw) < 2) {
                continue;
            }
            $score = count(array_intersect($tw, $refWords)) / count($tw);
            if ($score > $bestScore) {
                [$best, $bestScore] = [$w, $score];
            }
        }
        if (! $best || ($bestScore < .6 && ! $p['doi'])) {
            return ['status' => 'missing', 'match' => null, 'notes' => ['No paper with this title was found in OpenAlex. It may be misspelt, very new, a book or a website, or not real. Check it yourself.']];
        }

        $notes = [];
        $surname = collect($best['authorships'] ?? [])->map(fn ($a) => Str::afterLast(trim($a['author']['display_name'] ?? ''), ' '))->filter()->all();
        $authorOk = $p['author'] === null || $surname === [] || collect($surname)->contains(fn ($s) => Str::lower($s) === Str::lower($p['author']));
        $yearOk = ! $p['year'] || ! ($best['publication_year'] ?? null) || abs($p['year'] - $best['publication_year']) <= 1;
        if ($bestScore < .85) {
            $notes[] = 'The title only partly matches ('.round($bestScore * 100).'%).';
        }
        if (! $authorOk) {
            $notes[] = 'The first author in your reference ('.$p['author'].') is not among this paper\'s authors.';
        }
        if (! $yearOk) {
            $notes[] = 'Your reference says '.$p['year'].', the record says '.$best['publication_year'].'.';
        }

        $match = [
            'id' => isset($best['id']) ? Str::afterLast($best['id'], '/') : null, 'title' => $best['title'], 'year' => $best['publication_year'] ?? null,
            'authors' => collect($best['authorships'] ?? [])->take(3)->map(fn ($a) => $a['author']['display_name'] ?? '')->filter()->implode(', ').(count($best['authorships'] ?? []) > 3 ? ' et al.' : ''),
            'venue' => $best['primary_location']['source']['display_name'] ?? null,
            'url' => $best['doi'] ?? $best['id'] ?? null, 'cited' => $best['cited_by_count'] ?? 0,
        ];

        return ['status' => $notes === [] ? 'found' : 'check', 'match' => $match, 'notes' => $notes];
    }

    private function words(string $t): array
    {
        return collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($t), -1, PREG_SPLIT_NO_EMPTY))->filter(fn ($w) => mb_strlen($w) >= 3)->unique()->values()->all();
    }
}
