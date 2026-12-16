<?php

namespace App\Services;

use App\Models\CitationCheck;
use App\Models\CompassSavedPaper;
use App\Models\ReferenceAlert;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\ReferenceWatchAlert;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reference Watch: re-checks the papers a student keeps (their library and the references found by Citation Check)
 * for retractions, corrections and expressions of concern. OpenAlex says whether a paper is retracted; Crossref
 * (which carries Retraction Watch data) lists corrections, concerns and retractions by DOI. No AI.
 */
class ReferenceWatchService
{
    public const MAX = 150;

    public function __construct(private CompassService $compass) {}

    /** @return Collection<string, array{ref: string, openalex: ?string, doi: ?string, title: string, url: ?string, source: string}> */
    public function watched(User $user): Collection
    {
        $out = collect();
        foreach (CompassSavedPaper::where('user_id', $user->id)->get() as $p) {
            $doi = $this->doi($p->url);
            $out->put($p->openalex_id, ['ref' => $p->openalex_id, 'openalex' => $p->openalex_id, 'doi' => $doi, 'title' => $p->title, 'url' => $p->url, 'source' => 'saved']);
        }
        foreach (CitationCheck::where('user_id', $user->id)->latest('id')->get(['id', 'data']) as $c) {
            foreach ($c->data['refs'] ?? [] as $r) {
                $m = $r['match'] ?? null;
                if (! $m || ! in_array($r['status'], ['found', 'check'], true)) {
                    continue;
                }
                $oa = $m['id'] ?? (preg_match('#openalex\.org/(W\d+)#', (string) ($m['url'] ?? ''), $x) ? $x[1] : null);
                $doi = $this->doi($m['url'] ?? null);
                $ref = $oa ?: $doi;
                if ($ref && ! $out->has($ref)) {
                    $out->put($ref, ['ref' => $ref, 'openalex' => $oa, 'doi' => $doi, 'title' => (string) $m['title'], 'url' => $m['url'] ?? null, 'source' => 'list']);
                }
            }
        }

        return $out->take(self::MAX);
    }

    /** Checks one student's sources. Returns the alerts that are new, or null when the search service did not answer. */
    public function run(User $user): ?Collection
    {
        $watched = $this->watched($user);
        $retracted = $this->openAlexRetracted($watched);
        if ($retracted === null) {
            return null;
        }
        $notes = $this->crossrefNotices($watched->whereNotNull('doi'));

        $new = collect();
        foreach ($watched as $w) {
            $found = [];
            if ($retracted[Str::lower((string) $w['openalex'])] ?? $retracted[Str::lower((string) $w['doi'])] ?? false) {
                $found['retracted'] = 'OpenAlex marks this paper as retracted.';
            }
            foreach ($notes[Str::lower((string) $w['doi'])] ?? [] as $n) {
                $kind = match (true) {
                    in_array($n['type'], ['retraction', 'withdrawal', 'removal'], true) => 'retracted',
                    in_array($n['type'], ['expression_of_concern'], true) => 'concern',
                    default => 'corrected',
                };
                $found[$kind] = ($n['label'] ?: Str::headline($n['type'])).' on record'.($n['date'] ? ', '.$n['date'] : '').'.';
            }
            foreach ($found as $kind => $detail) {
                $alert = ReferenceAlert::firstOrCreate(['user_id' => $user->id, 'ref' => $w['ref'], 'kind' => $kind], ['title' => Str::limit($w['title'], 500, ''), 'url' => $w['url'], 'detail' => $detail]);
                if ($alert->wasRecentlyCreated) {
                    $new->push($alert);
                }
            }
        }

        $user->forceFill(['reference_watch_checked_at' => now()])->save();
        if ($new->isNotEmpty()) {
            $url = route('student.assistant.show', 'references');
            $user->notify(new AppNotification('Reference Watch', $new->count().' of your sources '.($new->count() === 1 ? 'needs' : 'need').' attention.', $url, 'visibility', 'general'));
            if ($user->reference_watch_email) {
                $user->notify(new ReferenceWatchAlert($new->map(fn ($a) => ['retracted' => 'Retracted', 'corrected' => 'Corrected', 'concern' => 'Expression of concern'][$a->kind].': '.$a->title)->all(), $url));
            }
        }

        return $new;
    }

    /** @return array<string, bool>|null  lower-cased openalex id or doi => retracted; null if the service failed. */
    private function openAlexRetracted(Collection $watched): ?array
    {
        $out = [];
        $ok = $watched->isEmpty();
        foreach (['openalex' => $watched->whereNotNull('openalex'), 'doi' => $watched->whereNull('openalex')->whereNotNull('doi')] as $by => $set) {
            foreach ($set->chunk(40) as $chunk) {
                $filter = $by === 'openalex' ? 'openalex:'.$chunk->pluck('openalex')->implode('|') : 'doi:'.$chunk->map(fn ($w) => 'https://doi.org/'.$w['doi'])->implode('|');
                try {
                    $res = $this->compass->openAlex(25)->get('https://api.openalex.org/works', ['filter' => $filter, 'per-page' => 50, 'select' => 'id,doi,is_retracted']);
                } catch (\Throwable) {
                    continue;
                }
                if (! $res->ok()) {
                    continue;
                }
                $ok = true;
                foreach ($res->json('results') ?? [] as $r) {
                    $flag = (bool) ($r['is_retracted'] ?? false);
                    $out[Str::lower(Str::afterLast($r['id'] ?? '', '/'))] = $flag;
                    if (! empty($r['doi'])) {
                        $out[Str::lower($this->doi($r['doi']) ?? '')] = $flag;
                    }
                }
            }
        }

        return $ok ? $out : null;
    }

    /** @return array<string, list<array{type: string, label: ?string, date: ?string}>> */
    private function crossrefNotices(Collection $withDoi): array
    {
        if ($withDoi->isEmpty()) {
            return [];
        }
        $out = [];
        try {
            $responses = Http::pool(function (Pool $pool) use ($withDoi) {
                foreach ($withDoi->values() as $i => $w) {
                    $pool->as((string) $i)->timeout(15)->acceptJson()->get('https://api.crossref.org/works/'.rawurlencode($w['doi']));
                }
            });
        } catch (\Throwable) {
            return [];
        }
        foreach ($withDoi->values() as $i => $w) {
            $res = $responses[(string) $i] ?? null;
            if (! $res instanceof Response || ! $res->ok()) {
                continue;
            }
            foreach ($res->json('message.updated-by') ?? [] as $u) {
                $out[Str::lower($w['doi'])][] = ['type' => (string) ($u['type'] ?? ''), 'label' => $u['label'] ?? null, 'date' => substr((string) ($u['updated']['date-time'] ?? ''), 0, 10) ?: null];
            }
        }

        return $out;
    }

    private function doi(?string $url): ?string
    {
        return $url && preg_match('#10\.\d{4,9}/[^\s"<>]+#', $url, $m) ? rtrim($m[0], '.,;)') : null;
    }
}
