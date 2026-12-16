<?php

namespace App\Services;

use App\Models\CompassSearch;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Research Compass: what has already been researched on a topic, from OpenAlex's free scholarly index.
 * Only the typed text is sent out (never who typed it). There is no AI here: everything shown is counted or picked
 * from the papers themselves, and the questions are fixed prompts filled with facts from the results.
 */
class CompassService
{
    public const MODES = ['topic' => 'topic searches', 'claim' => 'claim checks'];

    private const TOPIC_PAPERS = 150;

    private const CLAIM_PAPERS = 25;

    public function usedToday(User $user, string $mode): int
    {
        $start = now()->timezone(config('academy.timezone'))->startOfDay();

        return CompassSearch::query()->where('user_id', $user->id)->where('mode', $mode)->where('created_at', '>=', $start)->count();
    }

    public function left(User $user, string $mode): int
    {
        return max(0, $this->limit() - $this->usedToday($user, $mode));
    }

    public function limit(): int
    {
        return max(1, (int) config('academy.compass_limit', 10));
    }

    /** How much of today's free searches is used, 0 to 100. Students are shown this, not the counts. */
    public function percentUsed(User $user, string $mode): int
    {
        return min(100, (int) round($this->usedToday($user, $mode) / $this->limit() * 100));
    }

    /** Runs the search and saves it with its answer. A failed search is not saved, so it is not counted. */
    public function search(User $user, string $mode, string $text): CompassSearch
    {
        $terms = $mode === 'claim' ? [] : $this->terms($text);
        [$works, $total, $edges, $couples] = $this->fetch($text, $mode === 'claim' ? self::CLAIM_PAPERS : self::TOPIC_PAPERS, $terms);
        $data = $mode === 'claim' ? ['papers' => array_slice($works, 0, 6)] : $this->analyse($works, $text, $terms, $edges, $couples) + ['year_counts' => $this->yearCounts($text)];

        return CompassSearch::create(['user_id' => $user->id, 'mode' => $mode, 'query' => Str::limit($text, 300, ''), 'total' => $total, 'data' => $data]);
    }

    /** An OpenAlex request. The key, when set, goes in the Authorization header so it never lands in a URL or a log. */
    public function openAlex(int $timeout): PendingRequest
    {
        $req = Http::timeout($timeout)->acceptJson();

        return ($key = config('services.openalex.key')) ? $req->withToken($key) : $req;
    }

    /** [the works from OpenAlex, closest match first, how many papers match in all]. */
    private function fetch(string $text, int $perPage, array $terms = []): array
    {
        $res = $this->openAlex(20)->get('https://api.openalex.org/works', [
            'search' => $text,
            'per-page' => $perPage,
            'select' => 'id,title,publication_year,cited_by_count,fwci,authorships,primary_location,abstract_inverted_index,topics,primary_topic,doi,referenced_works,keywords,type,open_access',
        ]);
        if (! $res->successful()) {
            throw new RuntimeException('The paper search is not answering right now. Try again in a moment.');
        }

        $raw = collect($res->json('results', []))->filter(fn ($w) => ! empty($w['title']))->values();
        $ids = $raw->pluck('id')->flip();
        // Which of the other papers in these results each one cites: [citing index, cited index].
        $citedIn = [];
        $edges = [];
        foreach ($raw as $i => $w) {
            foreach ($w['referenced_works'] ?? [] as $ref) {
                if ($ids->has($ref) && $ids[$ref] !== $i) {
                    $citedIn[$ref] = ($citedIn[$ref] ?? 0) + 1;
                    $edges[] = [$i, $ids[$ref]];
                }
            }
        }

        // Pairs of papers that name 3 or more of the same sources in their reference lists.
        $refs = $raw->map(fn ($w) => array_flip($w['referenced_works'] ?? []))->all();
        $couples = [];
        foreach ($refs as $i => $a) {
            foreach ($refs as $j => $b) {
                if ($j > $i && count(array_intersect_key($a, $b)) >= 3) {
                    $couples[] = [$i, $j];
                }
            }
        }

        return [$raw->map(fn ($w) => $this->shape($w, $citedIn[$w['id']] ?? 0, $terms))->all(), (int) $res->json('meta.count', $raw->count()), $edges, $couples];
    }

    private function shape(array $w, int $citedInSet, array $terms = []): array
    {
        $authors = collect($w['authorships'] ?? [])->pluck('author.display_name')->filter();
        $full = $this->abstract($w['abstract_inverted_index'] ?? null);
        $quotes = $full ? $this->futureSentences($full) : [];

        return [
            'id' => isset($w['id']) ? Str::afterLast($w['id'], '/') : null,
            'type' => isset($w['type']) ? Str::headline($w['type']) : null,
            'oa' => (bool) ($w['open_access']['is_oa'] ?? false),
            'title' => $w['title'],
            'year' => $w['publication_year'] ?? null,
            'cited' => (int) ($w['cited_by_count'] ?? 0),
            'in_set' => $citedInSet,
            'fwci' => isset($w['fwci']) ? round((float) $w['fwci'], 1) : null,
            'authors' => $authors->take(3)->implode(', ').($authors->count() > 3 ? ' et al.' : ''),
            'author_list' => $authors->take(8)->values()->all(),
            'venue' => $w['primary_location']['source']['display_name'] ?? null,
            'url' => $w['doi'] ?? ($w['primary_location']['landing_page_url'] ?? $w['id'] ?? null),
            'topic' => $w['primary_topic']['display_name'] ?? null,
            'keywords' => collect($w['keywords'] ?? [])->pluck('display_name')->filter()->take(8)->all(),
            'terms' => $this->termsIn(($w['title'] ?? '').' '.($full ?? ''), $terms),
            'future' => $quotes !== [],
            'future_quotes' => $quotes,
            'abstract' => $full ? Str::limit($full, 320) : null,
        ];
    }

    /** Sentences of an abstract, copied as written, where the authors say more work is needed (at most two). */
    private function futureSentences(string $abstract): array
    {
        $pattern = '/\b(future|further|additional|more)\s+(research|stud(?:y|ies)|work|investigations?|longitudinal|empirical|experimental)\b|\bremains? to be\b/i';

        return collect(preg_split('/(?<=[.!?])\s+/', $abstract) ?: [])
            ->map(fn ($x) => trim($x))
            ->filter(fn ($x) => mb_strlen($x) >= 25 && mb_strlen($x) <= 400 && preg_match($pattern, $x))
            ->take(2)->values()->all();
    }

    /** OpenAlex ships abstracts as word => positions; put them back in order. */
    private function abstract(?array $index): ?string
    {
        if (! $index) {
            return null;
        }
        $words = [];
        foreach ($index as $word => $positions) {
            foreach ($positions as $p) {
                $words[$p] = $word;
            }
        }
        ksort($words);

        return implode(' ', $words);
    }

    /** Everything the results page shows, worked out once and saved. */
    private function analyse(array $works, string $text, array $terms, array $edges, array $couples): array
    {
        $papers = collect($works)->map(fn ($w) => collect($w)->except(['keywords'])->all())->all();
        $found = count($works);
        $col = collect($works);

        $topics = $col->pluck('topic')->filter()->countBy()->sortDesc()->map(fn ($n, $name) => ['name' => $name, 'papers' => $n])->values()->all();
        $years = $col->pluck('year')->filter()->countBy()->sortKeys()->map(fn ($n, $y) => ['year' => (int) $y, 'papers' => $n])->values()->all();
        $keywords = $col->flatMap(fn ($w) => $w['keywords'])->countBy()->sortDesc()->take(24)->map(fn ($n, $k) => ['name' => $k, 'papers' => $n])->values()->all();
        $authors = $col->flatMap(fn ($w) => collect($w['author_list'])->map(fn ($a) => ['name' => $a, 'cited' => $w['cited']]))
            ->groupBy('name')->map(fn ($g, $name) => ['name' => $name, 'papers' => $g->count(), 'cited' => $g->sum('cited'), 'topic' => $col->filter(fn ($w) => in_array($name, $w['author_list'], true))->pluck('topic')->filter()->countBy()->sortDesc()->keys()->first()])
            ->filter(fn ($a) => $a['papers'] >= 2)->sortByDesc(fn ($a) => [$a['papers'], $a['cited']])->take(30)->values()->all();

        return [
            'found' => $found,
            'papers' => $papers,
            'topics' => $topics,
            'years' => $years,
            'keywords' => $keywords,
            'authors' => $authors,
            'terms' => $terms,
            'overlap' => $this->overlap($works, $terms),
            'thin' => $this->thin($works, $topics, $terms),
            'graph' => $this->graph($works, $edges, $topics, $couples),
            'read_first' => $this->readFirst($papers),
            'questions' => $this->questions($papers, $topics, $years, $found, $text),
        ];
    }

    /** Up to three to start with, each for a different reason, no paper twice. */
    private function readFirst(array $papers): array
    {
        $col = collect($papers);
        $picked = [];
        $add = function (?array $p, string $label, string $note) use (&$picked) {
            if ($p && ! collect($picked)->contains(fn ($x) => $x['title'] === $p['title'])) {
                $picked[] = ['label' => $label, 'note' => $note] + $p;
            }
        };

        $byOthers = $col->filter(fn ($p) => $p['in_set'] > 0)->sortByDesc(fn ($p) => [$p['in_set'], $p['cited']])->first();
        $byOthers
            ? $add($byOthers, 'Most cited by the others', $byOthers['year'].' · '.$byOthers['in_set'].' of the '.count($papers).' papers cite it')
            : ($top = $col->sortByDesc('cited')->first()) && $add($top, 'Widely cited', $top['year'].' · '.number_format($top['cited']).' citations');

        $new = $col->filter(fn ($p) => ($p['year'] ?? 0) >= now()->year - 3 && ($p['fwci'] ?? 0) > 1)->sortByDesc('fwci')->first()
            ?? $col->filter(fn ($p) => ($p['year'] ?? 0) >= now()->year - 3)->sortByDesc('cited')->first();
        if ($new) {
            $add($new, 'New and already well cited', $new['year'].(($new['fwci'] ?? 0) > 1 ? ' · cited '.$new['fwci'].'× the average for its field, per OpenAlex' : ' · '.$new['cited'].' citations'));
        }

        $future = $col->filter(fn ($p) => $p['future'])->sortByDesc('cited')->first();
        $future
            ? $add($future, 'Suggests future research', $future['year'].' · see all suggestions in Future research')
            : $add($col->first(fn ($p) => ! collect($picked)->contains(fn ($x) => $x['title'] === $p['title'])), 'Closest match', 'The paper closest to what you typed');

        return array_slice($picked, 0, 3);
    }

    private function questions(array $papers, array $topics, array $years, int $found, string $text): array
    {
        $q = [];
        $col = collect($papers);

        if ($p = $col->filter(fn ($p) => $p['in_set'] > 0)->sortByDesc('in_set')->first() ?? $col->sortByDesc('cited')->first()) {
            $q[] = ['text' => "“{$p['title']}” is the paper others in these results lean on most. Does your research build on its approach, or take a different one?", 'from' => $p['title'], 'url' => $p['url']];
        }
        if ($t = $topics[0] ?? null) {
            $p = $col->where('topic', $t['name'])->sortByDesc(fn ($x) => [$x['in_set'], $x['cited']])->first();
            $q[] = ['text' => "{$t['papers']} of the {$found} papers are mainly about {$t['name']}. Which part of that does your topic focus on, and what is left out on purpose?", 'from' => $p['title'] ?? null, 'url' => $p['url'] ?? null];
        }
        $since = now()->year - 2;
        $recent = $col->where('year', '>=', $since);
        $p = $recent->sortByDesc('cited')->first();
        $q[] = ['text' => "Only {$recent->count()} of these {$found} papers were published since {$since}. Does that mean “".Str::limit($text, 60, '…').'” is settled, or not yet seriously taken up?', 'from' => $p['title'] ?? null, 'url' => $p['url'] ?? null];

        return $q;
    }

    /** The meaningful words of what was typed (at most six), used to see how the terms overlap. */
    private function terms(string $text): array
    {
        $stop = ['the', 'and', 'for', 'with', 'from', 'that', 'this', 'are', 'was', 'were', 'its', 'their', 'into', 'about', 'over', 'between', 'among', 'does', 'how', 'what', 'why', 'effects', 'effect', 'impact', 'study'];

        return collect(preg_split('/[^\p{L}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stop, true))->unique()->take(6)->values()->all();
    }

    /** Which of the terms a text uses (a term also matches longer forms: game, games). */
    private function termsIn(string $text, array $terms): array
    {
        $hit = [];
        foreach ($terms as $i => $t) {
            if (preg_match('/\b'.preg_quote($t, '/').'/iu', $text)) {
                $hit[] = $i;
            }
        }

        return $hit;
    }

    /** How many papers use both terms of each pair; the diagonal is how many use that term at all. */
    private function overlap(array $works, array $terms): array
    {
        $m = [];
        foreach ($terms as $a => $_) {
            foreach ($terms as $b => $__) {
                $m[$a][$b] = collect($works)->filter(fn ($w) => in_array($a, $w['terms'], true) && in_array($b, $w['terms'], true))->count();
            }
        }

        return $m;
    }

    /** The topic-and-term combinations with the fewest papers: where the research is thin. */
    private function thin(array $works, array $topics, array $terms): array
    {
        $rows = [];
        foreach (array_slice($topics, 0, 8) as $t) {
            foreach ($terms as $i => $term) {
                $rows[] = ['topic' => $t['name'], 'term' => $term, 'papers' => collect($works)->filter(fn ($w) => $w['topic'] === $t['name'] && in_array($i, $w['terms'], true))->count(), 'size' => $t['papers']];
            }
        }

        return collect($rows)->sortBy([['papers', 'asc'], ['size', 'desc']])->take(10)->values()->all();
    }

    /** Papers per year over everything OpenAlex holds for this search (not only the papers kept), last eleven years. */
    private function yearCounts(string $text): array
    {
        try {
            $res = $this->openAlex(15)->get('https://api.openalex.org/works', [
                'search' => $text,
                'filter' => 'publication_year:'.(now()->year - 10).'-'.now()->year,
                'group_by' => 'publication_year',
            ]);
        } catch (\Throwable) {
            return [];
        }

        return $res->successful() ? collect($res->json('group_by', []))->map(fn ($g) => ['year' => (int) $g['key'], 'count' => (int) $g['count']])->sortBy('year')->values()->all() : [];
    }

    /** Which papers cite each other: a spring layout worked out once here, so the page only has to draw it. */
    private function graph(array $works, array $edges, array $topics, array $couples = []): array
    {
        $W = 1000;
        $H = 560;
        $ids = collect($edges)->flatten()->unique()->values()->all();
        $n = count($ids);
        if ($n === 0) {
            return ['nodes' => [], 'edges' => [], 'edge_count' => 0, 'hidden' => count($works), 'topics' => []];
        }
        $pos = array_flip($ids);
        $in = array_fill(0, $n, 0);
        foreach ($edges as [, $to]) {
            $in[$pos[$to]]++;
        }
        $x = [];
        $y = [];
        foreach ($ids as $k => $_) {
            $a = 2 * M_PI * $k / $n;
            $r = 150 + ($k % 3) * 45;
            $x[$k] = $W / 2 + $r * cos($a);
            $y[$k] = $H / 2 + $r * sin($a) * .7;
        }
        $k0 = sqrt($W * $H / $n) * .55;
        for ($it = 0; $it < 220; $it++) {
            $t = 40 * (1 - $it / 220) + 1;
            $dx = array_fill(0, $n, 0.0);
            $dy = array_fill(0, $n, 0.0);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $vx = $x[$i] - $x[$j];
                    $vy = $y[$i] - $y[$j];
                    $d = max(sqrt($vx * $vx + $vy * $vy), .01);
                    $f = $k0 * $k0 / $d;
                    $dx[$i] += $vx / $d * $f;
                    $dy[$i] += $vy / $d * $f;
                    $dx[$j] -= $vx / $d * $f;
                    $dy[$j] -= $vy / $d * $f;
                }
            }
            foreach ($edges as [$f, $g]) {
                $i = $pos[$f];
                $j = $pos[$g];
                $vx = $x[$i] - $x[$j];
                $vy = $y[$i] - $y[$j];
                $d = max(sqrt($vx * $vx + $vy * $vy), .01);
                $f2 = $d * $d / $k0;
                $dx[$i] -= $vx / $d * $f2;
                $dy[$i] -= $vy / $d * $f2;
                $dx[$j] += $vx / $d * $f2;
                $dy[$j] += $vy / $d * $f2;
            }
            for ($i = 0; $i < $n; $i++) {
                $dx[$i] -= ($x[$i] - $W / 2) * .02;
                $dy[$i] -= ($y[$i] - $H / 2) * .02;
                $len = max(sqrt($dx[$i] ** 2 + $dy[$i] ** 2), .01);
                $x[$i] += $dx[$i] / $len * min($len, $t);
                $y[$i] += $dy[$i] / $len * min($len, $t);
            }
        }
        $pad = 40;
        [$x0, $x1, $y0, $y1] = [min($x), max($x), min($y), max($y)];
        $sx = ($W - 2 * $pad) / max($x1 - $x0, 1);
        $sy = ($H - 2 * $pad) / max($y1 - $y0, 1);
        $topicIdx = collect($topics)->take(4)->pluck('name')->flip();
        $top = collect($in)->sortDesc()->take(10)->keys()->all();

        $nodes = [];
        foreach ($ids as $k => $paperIdx) {
            $w = $works[$paperIdx];
            $nodes[$k] = [
                'x' => round($pad + ($x[$k] - $x0) * $sx, 1), 'y' => round($pad + ($y[$k] - $y0) * $sy, 1),
                'r' => min(14, round(4 + 3 * sqrt($in[$k]), 1)),
                'label' => in_array($k, $top, true) && $in[$k] > 0 ? trim(Str::afterLast($w['author_list'][0] ?? 'Unknown', ' ').' '.$w['year']) : null,
                'topic' => $topicIdx[$w['topic']] ?? 4, 'topic_name' => $w['topic'], 'year' => $w['year'], 'title' => $w['title'], 'url' => $w['url'], 'cited_by' => $in[$k], 'nb' => [],
            ];
        }
        $trim = function (array $a, array $b, bool $arrow): array {
            $d = max(sqrt(($b['x'] - $a['x']) ** 2 + ($b['y'] - $a['y']) ** 2), .01);
            $ux = ($b['x'] - $a['x']) / $d;
            $uy = ($b['y'] - $a['y']) / $d;

            return [round($a['x'] + $ux * $a['r'], 1), round($a['y'] + $uy * $a['r'], 1), round($b['x'] - $ux * ($b['r'] + ($arrow ? 2 : 0)), 1), round($b['y'] - $uy * ($b['r'] + ($arrow ? 2 : 0)), 1)];
        };
        $lines = [];
        foreach ($edges as [$f, $g]) {
            [$i, $j] = [$pos[$f], $pos[$g]];
            $lines[] = ['a' => $i, 'b' => $j, 'dash' => false, 'p' => $trim($nodes[$i], $nodes[$j], true)];
            $nodes[$i]['nb'][] = $j;
            $nodes[$j]['nb'][] = $i;
        }
        // Dashed: two drawn papers that name 3 or more of the same sources.
        foreach ($couples as [$f, $g]) {
            if (isset($pos[$f], $pos[$g])) {
                [$i, $j] = [$pos[$f], $pos[$g]];
                $lines[] = ['a' => $i, 'b' => $j, 'dash' => true, 'p' => $trim($nodes[$i], $nodes[$j], false)];
                $nodes[$i]['nb'][] = $j;
                $nodes[$j]['nb'][] = $i;
            }
        }
        foreach ($nodes as $k => $nd) {
            $nodes[$k]['nb'] = array_values(array_unique($nd['nb']));
        }

        return ['nodes' => array_values($nodes), 'edges' => $lines, 'edge_count' => count($edges), 'hidden' => count($works) - $n, 'topics' => collect($topics)->take(4)->pluck('name')->all()];
    }
}
