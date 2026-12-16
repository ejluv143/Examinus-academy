<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use ZipArchive;

/**
 * Scope Check: where a proposal's aims (its questions and objectives) and its plan (methodology, scope) sit apart.
 * This matches wording, not meaning: no AI reads the proposal. It finds the aims and the plan by their headings, then
 * checks which of the aims' key words the plan ever uses, and which parts of the plan no aim mentions.
 */
class ScopeCheckService
{
    public const MAX_PAGES = 400;

    private const AIMS = '/\b(statement of the problem|problem statement|research questions?|objectives?|aims?|purpose of the study|general problem|specific problems?)\b/i';

    private const PLAN = '/\b(methodology|methods?|research design|scope and (limitations?|delimitations?)|scope|data gathering|sampling|research procedure|procedures?|development (model|methodology)|research instruments?|data analysis|statistical treatment)\b/i';

    private const STOP = ['this', 'that', 'with', 'from', 'have', 'been', 'will', 'shall', 'would', 'their', 'there', 'these', 'those', 'which', 'what', 'when', 'where', 'whether', 'were', 'also', 'such', 'into', 'than', 'then', 'them', 'they', 'through', 'between', 'among', 'other', 'study', 'research', 'proposed', 'system', 'using', 'based', 'determine', 'assess', 'evaluate', 'identify', 'develop', 'design', 'examine', 'analyze', 'analyse', 'describe', 'level', 'extent', 'significant', 'difference', 'specifically', 'general', 'objective', 'objectives', 'problem', 'problems', 'answer', 'following', 'respondents', 'about', 'each', 'both', 'more', 'most', 'some', 'only', 'must', 'could', 'should', 'does', 'during', 'after', 'before', 'being', 'make', 'made', 'many', 'much', 'very', 'used', 'user', 'users'];

    /** Reads the upload, finds the aims and the plan, and compares them. Throws RuleViolation with a message a student can act on. */
    public function check(UploadedFile $file): array
    {
        @set_time_limit(180);
        @ini_set('memory_limit', '768M');
        [$text, $pages] = $this->extract($file);

        $sections = $this->sections($text);
        $aimsText = $sections->filter(fn ($s) => preg_match(self::AIMS, $s['heading']))->pluck('body')->implode("\n");
        $planText = $sections->filter(fn ($s) => preg_match(self::PLAN, $s['heading']) && ! preg_match(self::AIMS, $s['heading']))->pluck('body')->implode("\n");
        $aims = $this->aims($aimsText);
        $planStems = $this->stems($planText);

        $items = collect($aims)->map(function ($a) use ($planStems) {
            $words = $this->words($a);
            $stemmed = collect($words)->map(fn ($w) => $this->stem($w))->unique()->values();
            $hit = $stemmed->filter(fn ($s) => isset($planStems[$s]));
            $pct = $stemmed->isEmpty() ? 0 : (int) round($hit->count() / $stemmed->count() * 100);
            $missing = collect($words)->filter(fn ($w) => ! isset($planStems[$this->stem($w)]))->unique()->take(8)->values()->all();

            return ['text' => $a, 'coverage' => $pct, 'status' => $pct >= 60 ? 'planned' : ($pct >= 30 ? 'partly' : 'apart'), 'missing' => $missing];
        })->values()->all();

        return [
            'pages' => $pages,
            'aims_found' => $aimsText !== '',
            'plan_found' => $planText !== '',
            'headings' => ['aims' => $sections->filter(fn ($s) => preg_match(self::AIMS, $s['heading']))->pluck('heading')->take(4)->values()->all(), 'plan' => $sections->filter(fn ($s) => preg_match(self::PLAN, $s['heading']) && ! preg_match(self::AIMS, $s['heading']))->pluck('heading')->take(4)->values()->all()],
            'aims' => $items,
            'counts' => ['planned' => collect($items)->where('status', 'planned')->count(), 'partly' => collect($items)->where('status', 'partly')->count(), 'apart' => collect($items)->where('status', 'apart')->count()],
            'apart' => $this->planApart($planText, $this->stems($aimsText)),
        ];
    }

    /** [plain text, page count]. The file is read from its temporary upload and never stored. */
    public function extract(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'pdf') {
            if (! class_exists(Parser::class)) {
                throw new RuleViolation('Reading PDF text is not installed on this server.');
            }
            try {
                $pdf = (new Parser)->parseFile($file->getRealPath());
                $pages = $pdf->getPages();
            } catch (\Throwable) {
                throw new RuleViolation('This PDF could not be read. Try saving it again, or upload a DOCX.');
            }
            if (count($pages) > self::MAX_PAGES) {
                throw new RuleViolation('This file has '.count($pages).' pages. Scope Check reads up to '.self::MAX_PAGES.'.');
            }
            $text = collect($pages)->map(fn ($p) => trim($p->getText()))->implode("\n");

            return [$this->clean($text), count($pages)];
        }

        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true || ($xml = $zip->getFromName('word/document.xml')) === false) {
            throw new RuleViolation('This DOCX could not be read. Try saving it again as DOCX or PDF.');
        }
        $zip->close();
        $text = html_entity_decode(strip_tags(preg_replace(['/<\/w:p>/', '/<w:tab\/>/', '/<w:br\/>/'], ["\n", ' ', "\n"], $xml)), ENT_QUOTES | ENT_XML1);
        $words = str_word_count($text);
        if ($words / 400 > self::MAX_PAGES) {
            throw new RuleViolation('This file is longer than '.self::MAX_PAGES.' pages. Scope Check reads up to '.self::MAX_PAGES.'.');
        }

        return [$this->clean($text), max(1, (int) ceil($words / 400))];
    }

    private function clean(string $text): string
    {
        $text = preg_replace("/[ \t]+/", ' ', str_replace(["\r", "\u{00a0}"], ["\n", ' '], $text));
        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text));
        if (mb_strlen(preg_replace('/\s+/', '', $text)) < 200) {
            throw new RuleViolation('This file has no readable text (a scan, or nearly empty).');
        }

        return $text;
    }

    /** The proposal cut at its headings: a heading is a short line with no full stop, numbered, in capitals or named like a chapter part. */
    private function sections(string $text): Collection
    {
        $out = [];
        $head = null;
        $body = [];
        foreach (preg_split('/\n/', $text) as $line) {
            $l = trim($line);
            if ($l === '') {
                continue;
            }
            if ($this->isHeading($l)) {
                if ($head !== null) {
                    $out[] = ['heading' => $head, 'body' => implode("\n", $body)];
                }
                [$head, $body] = [$l, []];
            } elseif ($head !== null) {
                $body[] = $l;
            }
        }
        if ($head !== null) {
            $out[] = ['heading' => $head, 'body' => implode("\n", $body)];
        }

        return collect($out);
    }

    private function isHeading(string $l): bool
    {
        if (mb_strlen($l) > 90 || preg_match('/[.?!;,]$/', $l) || preg_match('/^\s*(\d+[\.\)]|[a-z][\.\)]|[•\-–*])\s+\S/u', $l) && ! preg_match('/^\d+(\.\d+)+\s/', $l) && ! preg_match('/^chapter\b/i', $l)) {
            return false;
        }
        $named = preg_match(self::AIMS, $l) || preg_match(self::PLAN, $l) || preg_match('/^(chapter\s+\w+|\d+(\.\d+)*\s+[A-Z]|introduction|background|review of related|conceptual framework|significance of the study|definition of terms|references|bibliography|appendi)/i', $l);

        return (bool) ($named && mb_strlen($l) <= 90 && str_word_count($l) <= 12 || ($l === mb_strtoupper($l) && mb_strlen($l) > 3 && str_word_count($l) <= 10));
    }

    /** The separate aims: numbered or bulleted lines, sentences beginning "To ...", and questions, with wrapped lines joined. */
    private function aims(string $text): array
    {
        $items = [];
        $cur = null;
        foreach (preg_split('/\n/', $text) as $line) {
            $l = trim($line);
            if ($l === '') {
                continue;
            }
            $starts = preg_match('/^(\d+[\.\)]|\(?[a-z][\.\)]|[•\-–*])\s+\S/u', $l) || preg_match('/^To\s+[a-z]/', $l);
            if ($starts) {
                if ($cur !== null) {
                    $items[] = $cur;
                }
                $cur = trim(preg_replace('/^(\d+[\.\)]|\(?[a-z][\.\)]|[•\-–*])\s+/u', '', $l));
            } elseif ($cur !== null && ! preg_match('/[.?]$/', $cur)) {
                $cur .= ' '.$l;
            } elseif ($cur !== null && preg_match('/^[a-z]/', $l)) {
                $cur .= ' '.$l;
            }
        }
        if ($cur !== null) {
            $items[] = $cur;
        }
        $items = collect($items)->map(fn ($i) => trim($i))->filter(fn ($i) => mb_strlen($i) >= 25)->values();

        if ($items->isEmpty()) {
            // No list: take the sentences that state something to be found out.
            $items = collect(preg_split('/(?<=[.?!])\s+/', str_replace("\n", ' ', $text)))->map(fn ($s) => trim($s))
                ->filter(fn ($s) => mb_strlen($s) >= 25 && preg_match('/\b(determine|assess|evaluate|identify|develop|design|examine|analy[sz]e|describe|measure|compare|investigate|find out|what|how|is there|does)\b/i', $s))->values();
        }

        return $items->take(15)->all();
    }

    /** Plan sentences whose key words appear in none of the aims. */
    private function planApart(string $plan, array $aimStems): array
    {
        if ($plan === '' || $aimStems === []) {
            return [];
        }

        return collect(preg_split('/(?<=[.?!])\s+|\n+/', $plan))->map(fn ($s) => trim($s))->filter(fn ($s) => mb_strlen($s) >= 50)
            ->filter(function ($s) use ($aimStems) {
                $stems = collect($this->words($s))->map(fn ($w) => $this->stem($w))->unique();

                return $stems->count() >= 4 && $stems->filter(fn ($x) => isset($aimStems[$x]))->count() / $stems->count() < .12;
            })->take(8)->map(fn ($s) => Str::limit($s, 260))->values()->all();
    }

    /** @return array<string, true> */
    private function stems(string $text): array
    {
        return collect($this->words($text))->mapWithKeys(fn ($w) => [$this->stem($w) => true])->all();
    }

    /** Words that carry meaning: 4 letters or more, not on the stop list. */
    private function words(string $text): array
    {
        return collect(preg_split('/[^\p{L}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn ($w) => mb_strlen($w) >= 4 && ! in_array($w, self::STOP, true))->values()->all();
    }

    /** A crude stem so attendance, attend and attending meet. */
    private function stem(string $w): string
    {
        $w = preg_replace('/(ations?|ation|ing|ness|ment|ions?|ies|ied|es|ed|ly|s)$/u', '', $w);

        return mb_substr($w, 0, 6);
    }
}
