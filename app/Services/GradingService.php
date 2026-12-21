<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\EvaluationScore;
use App\Models\Event;
use App\Models\Grade;
use App\Models\ProjectRubric;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Scores, per-student totals and verdicts (docs/DESIGN.md, section 7). Panel parts are averaged across the
 * every panelist (at least three); the adviser supplies the adviser and peer parts; the panel chair issues the verdict. The coordinator
 * and admin only read the results.
 */
class GradingService
{
    /** The grading profile of a defense kind. */
    public function profile(string $kind): array
    {
        if ($kind === Defense::COMBINED) {
            return $this->combinedProfile();
        }

        if (str_starts_with($kind, Defense::SYSTEM) && $rubric = config('project_rubrics.'.substr($kind, strlen(Defense::SYSTEM)))) {
            return $this->systemProfile($rubric);
        }

        return config('grading.kinds.'.$kind) ?? throw new RuleViolation('Unknown defense kind.');
    }

    /** The people whose scores count for the panel parts: the chair and every member. */
    public function scorers(Defense $defense): Collection
    {
        return $defense->panel()->with('user')->whereIn('role', ['chair', 'member'])->get();
    }

    /** Which parts of the form this user may fill in for the defense. @return list<string> */
    public function partsFor(Defense $defense, User $user): array
    {
        $parts = [];
        foreach ($this->profile($defense->kind)['parts'] as $part) {
            $allowed = match ($part['by']) {
                'panel' => $this->scorers($defense)->contains('user_id', $user->id),
                'adviser' => (bool) $defense->team->project?->isAdvisedBy($user),
            };
            if ($allowed) {
                $parts[] = $part['key'];
            }
        }

        return $parts;
    }

    /**
     * The criteria a defense is scored with, per part. Taken from the defense's snapshot once scoring has started,
     * otherwise from the coordinator's current criteria (only parts whose weights add up to 100). A final defense
     * uses none unless `grading.final_uses_criteria` is on, so it is scored on the official form.
     *
     * @return array<string, list<array{key: string, label: string, weight: float, description: ?string, checklist: array, evidence: ?string}>>
     */
    public function rubric(Defense $defense): array
    {
        if ($defense->rubric !== null) {
            return $defense->rubric;
        }

        // A proposal or final defense that has not started scoring uses the official paper form unless criteria are switched on.
        if (in_array($defense->kind, ['proposal', 'final'], true) && ! config('grading.final_uses_criteria')) {
            return [];
        }

        $criteria = app(CriteriaService::class);
        $rubric = [];
        foreach ($this->profile($defense->kind)['parts'] as $part) {
            if ($criteria->isUsable($defense->kind, $part['key'])) {
                $rubric[$part['key']] = $criteria->for($defense->kind, $part['key'])->map(fn ($c) => [
                    'key' => (string) $c->id, 'label' => $c->label, 'weight' => $c->weight, 'description' => $c->description, 'checklist' => $c->checklist ?? [], 'evidence' => $c->evidence,
                ])->all();
            }
        }

        return $rubric;
    }

    /**
     * Save one person's scores. Parts with criteria take a 1 to 5 rating per criterion, [part => [criterion => rating]]
     * for the whole team and [part => [criterion => [member id => rating]]] per student. Any part with the form's items
     * also takes points per item, which count instead of that person's ratings. Parts without criteria take
     * one number from 0 to the part's weight. Only parts the user may fill in are accepted, and nothing can change
     * once the verdict is issued.
     */
    public function save(Defense $defense, User $user, array $scores): void
    {
        DB::transaction(function () use ($defense, $user, $scores) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);

            if ($defense->isIssued()) {
                throw new RuleViolation('The verdict was already issued, so scores can no longer change.');
            }

            $allowed = $this->partsFor($defense, $user);
            if ($allowed === []) {
                throw new RuleViolation('You have no part of this evaluation to fill in.');
            }

            // From the first saved score on, the defense keeps the criteria it started with.
            $rubric = $this->rubric($defense);
            if ($defense->rubric === null) {
                $defense->update(['rubric' => $rubric]);
            }

            $profile = collect($this->profile($defense->kind)['parts'])->keyBy('key');
            $members = $defense->team->activeMembers()->pluck('id')->all();
            $saved = 0;

            foreach ($scores as $key => $value) {
                if (! in_array($key, $allowed, true)) {
                    throw new RuleViolation('You cannot score "'.$key.'".');
                }

                $part = $profile[$key];
                $criteria = collect($rubric[$key] ?? [])->keyBy('key');
                $items = collect($part['items'] ?? [])->keyBy('key');
                // The form's own items: [item => points] for the team, [item => [member id => points]] per student.
                $useItems = $items->isNotEmpty() && is_array($value) && $value !== [] && $items->has((string) array_key_first($value));

                // Flatten the form into [criterion key, member id (0 = team), value] rows.
                $rows = [];
                if ($useItems) {
                    foreach ($value as $itemKey => $entry) {
                        if (! $items->has((string) $itemKey)) {
                            throw new RuleViolation('Unknown item for '.$part['label'].'.');
                        }
                        foreach ($part['shared'] ? [0 => $entry] : (array) $entry as $memberId => $score) {
                            $rows[] = [(string) $itemKey, (int) $memberId, $score];
                        }
                    }
                } elseif ($criteria->isEmpty()) {
                    foreach ($part['shared'] ? [0 => $value] : (array) $value as $memberId => $score) {
                        $rows[] = ['', (int) $memberId, $score];
                    }
                } else {
                    foreach ((array) $value as $criterionKey => $entry) {
                        if (! $criteria->has((string) $criterionKey)) {
                            throw new RuleViolation('Unknown criterion for '.$part['label'].'.');
                        }
                        foreach ($part['shared'] ? [0 => $entry] : (array) $entry as $memberId => $score) {
                            $rows[] = [(string) $criterionKey, (int) $memberId, $score];
                        }
                    }
                }

                foreach ($rows as [$criterionKey, $memberId, $score]) {
                    if ($score === null || $score === '') {
                        continue;
                    }
                    if (! $part['shared'] && ! in_array($memberId, $members, true)) {
                        throw new RuleViolation('That student is not on this team.');
                    }

                    if ($criterionKey === '') {
                        if (! is_numeric($score) || $score < 0 || $score > $part['max']) {
                            throw new RuleViolation($part['label'].' must be between 0 and '.$part['max'].'.');
                        }
                        $score = round((float) $score, 2);
                    } elseif ($useItems) {
                        $itemMax = $items[$criterionKey]['max'];
                        if (! is_numeric($score) || $score < 0 || $score > $itemMax) {
                            throw new RuleViolation('"'.Str::limit($items[$criterionKey]['label'], 40).'" must be between 0 and '.$itemMax.'.');
                        }
                        $score = round((float) $score, 2);
                    } else {
                        if (! is_numeric($score) || (int) $score != $score || $score < 1 || $score > 5) {
                            throw new RuleViolation('A rating is a whole number from 1 to 5.');
                        }
                        $score = (int) $score;
                    }

                    EvaluationScore::updateOrCreate(
                        ['defense_id' => $defense->id, 'scorer_id' => $user->id, 'part' => $key, 'criterion' => $criterionKey, 'team_member_id' => $part['shared'] ? 0 : $memberId],
                        ['score' => $score],
                    );
                    $saved++;
                }
            }

            if ($saved > 0) {
                Event::record('evaluation.scored', $defense, $user, null, ['scores' => $saved]);
            }
        });
    }

    /**
     * What each scorer's entries for one part and one student come to, in points of the part. With criteria the
     * guide's formula applies: the weighted contribution of a rating is (rating / 5) x weight, the contributions add
     * up to a percentage, and that percentage of the part's weight is the score. A scorer who has not rated every
     * criterion has no value yet.
     *
     * @return Collection<int, float> scorer id => points
     */
    public function valuesByScorer(Collection $scores, array $part, int $memberId, array $criteria): Collection
    {
        $mine = $scores->where('part', $part['key'])->where('team_member_id', $memberId);

        if ($criteria === []) {
            $single = $mine->where('criterion', '')->mapWithKeys(fn ($s) => [$s->scorer_id => (float) $s->score]);
            $items = $part['items'] ?? [];
            if ($items === []) {
                return $single;
            }

            // With the form's items the part's score is their sum, once every item has a score.
            $fromItems = $mine->where('criterion', '!=', '')->groupBy('scorer_id')->map(function (Collection $own) use ($items, $part) {
                $byKey = $own->keyBy('criterion');

                return collect($items)->contains(fn ($i) => ! $byKey->has($i['key'])) ? null : (float) collect($items)->sum(fn ($i) => $byKey[$i['key']]->score) * ($part['scale'] ?? 1);
            })->filter(fn ($v) => $v !== null);

            return $fromItems->union($single);
        }

        return $mine->where('criterion', '!=', '')->groupBy('scorer_id')->map(function (Collection $own) use ($criteria, $part) {
            $byKey = $own->keyBy('criterion');

            // Points typed into the official form's own items replace this scorer's criteria ratings (which stay saved).
            $items = $part['items'] ?? [];
            if ($items !== [] && ! collect($items)->contains(fn ($i) => ! $byKey->has($i['key']))) {
                return (float) collect($items)->sum(fn ($i) => $byKey[$i['key']]->score);
            }

            if (collect($criteria)->contains(fn ($c) => ! $byKey->has($c['key']))) {
                return null;
            }
            $percent = collect($criteria)->sum(fn ($c) => ($byKey[$c['key']]->score / 5) * $c['weight']);

            return $percent / 100 * $part['max'];
        })->filter(fn ($v) => $v !== null);
    }

    /**
     * The state of the evaluation: for every student the averaged parts, total and the verdict it would give,
     * and what is still missing before the verdict can be issued.
     *
     * @return array{students: list<array>, missing: list<string>, ready: bool, issued: bool}
     */
    public function summary(Defense $defense): array
    {
        $profile = $this->profile($defense->kind);
        $rubric = $this->rubric($defense);
        $students = $defense->team->activeMembers()->with('user')->get();
        $issued = $defense->grades()->get()->keyBy('team_member_id');
        $scores = $defense->scores()->get();
        $panelists = $this->scorers($defense)->pluck('user_id');
        $missing = [];

        if (! $defense->isPanelComplete()) {
            $missing[] = 'The panel needs a chair and at least two members.';
        }

        $rows = $students->map(function (TeamMember $student) use ($defense, $profile, $rubric, $scores, $panelists, $issued, &$missing) {
            $values = [];
            $complete = true;

            foreach ($profile['parts'] as $part) {
                $memberId = $part['shared'] ? 0 : $student->id;
                $byScorer = $this->valuesByScorer($scores, $part, $memberId, $rubric[$part['key']] ?? []);

                if ($part['by'] === 'panel') {
                    $counted = $byScorer->filter(fn ($v, $scorerId) => $panelists->contains($scorerId));
                    $values[$part['key']] = $counted->isEmpty() ? null : $counted->avg();
                    $ok = $panelists->count() >= 3 && $counted->count() === $panelists->count();
                    $who = $part['shared'] ? '' : ' for '.$student->user->name;
                    if (! $ok) {
                        $missing[$part['label'].$who] = $part['label'].$who.': '.$counted->count().' of '.max(3, $panelists->count()).' panelists finished.';
                    }
                } else {
                    $values[$part['key']] = $byScorer->first();
                    $ok = $byScorer->isNotEmpty();
                    if (! $ok) {
                        $missing[$part['label'].' for '.$student->user->name] = $part['label'].' for '.$student->user->name.' is missing.';
                    }
                }
                $complete = $complete && $ok;
            }

            // Rounding is applied once, to the total.
            $total = $complete ? $this->round(array_sum($values)) : null;
            $g = $issued->get($student->id);

            return [
                'member' => $student,
                'values' => $g ? $g->components : array_map(fn ($v) => $v === null ? null : round($v, 2), $values),
                'total' => $g ? $g->total : $total,
                'verdict' => $g ? $g->verdict : ($total !== null ? $this->verdict($defense->kind, $total) : null),
                'complete' => $complete,
                'issued' => $g !== null,
            ];
        })->all();

        // A critical finding must be dealt with before a verdict (guide, section 5).
        foreach ($defense->findings()->where('severity', 'critical')->where('status', 'open')->get() as $finding) {
            $missing['critical-'.$finding->id] = 'Critical finding still open: '.Str::limit($finding->finding, 70).'.';
        }

        return ['students' => $rows, 'missing' => array_values($missing), 'ready' => $missing === [] && $students->isNotEmpty() && $issued->isEmpty(), 'issued' => $issued->isNotEmpty()];
    }

    /**
     * One panelist's own evaluation in the shape of summary(): their values per student and part, the total they
     * come to and the verdict that total would give. A value is null until that panelist has filled the part in.
     *
     * @return array{students: list<array>, missing: list<string>, ready: bool, issued: bool}
     */
    public function summaryFor(Defense $defense, User $scorer): array
    {
        $profile = $this->profile($defense->kind);
        $rubric = $this->rubric($defense);
        $scores = $defense->scores()->get();
        $base = $this->summary($defense);

        $base['students'] = collect($base['students'])->map(function (array $row) use ($defense, $profile, $rubric, $scores, $scorer) {
            $values = [];
            foreach ($profile['parts'] as $part) {
                $memberId = $part['shared'] ? 0 : $row['member']->id;
                $value = $this->valuesByScorer($scores, $part, $memberId, $rubric[$part['key']] ?? [])->get($scorer->id);
                $values[$part['key']] = $value === null ? null : round($value, 2);
            }
            $complete = ! in_array(null, $values, true);
            $total = $complete ? $this->round(array_sum($values)) : null;

            return ['values' => $values, 'total' => $total, 'verdict' => $total !== null ? $this->verdict($defense->kind, $total) : null, 'complete' => $complete, 'issued' => false] + $row;
        })->all();

        return $base;
    }

    /**
     * How far each panelist is: the parts of the form they have filled in, of the parts they have to.
     *
     * @return array<int, array{done: int, of: int}> user id => progress
     */
    public function progress(Defense $defense): array
    {
        $rubric = $this->rubric($defense);
        $scores = $defense->scores()->get();
        $memberIds = $defense->team->activeMembers()->pluck('id');
        $out = [];

        foreach ($this->scorers($defense) as $scorer) {
            $done = $of = 0;
            foreach ($this->profile($defense->kind)['parts'] as $part) {
                if ($part['by'] !== 'panel') {
                    continue;
                }
                foreach ($part['shared'] ? [0] : $memberIds->all() as $memberId) {
                    $of++;
                    $done += $this->valuesByScorer($scores, $part, $memberId, $rubric[$part['key']] ?? [])->has($scorer->user_id) ? 1 : 0;
                }
            }
            $out[$scorer->user_id] = ['done' => $done, 'of' => $of];
        }

        return $out;
    }

    /** The panel chair issues the verdict: every student's grade is written once and locked. */
    public function issue(Defense $defense, User $chair): void
    {
        DB::transaction(function () use ($defense, $chair) {
            $defense = Defense::query()->lockForUpdate()->findOrFail($defense->id);
            $isChair = $defense->panel()->where('user_id', $chair->id)->where('role', 'chair')->exists();

            if (! $isChair) {
                throw new RuleViolation('Only the panel chair issues the verdict.');
            }

            if ($defense->isIssued()) {
                throw new RuleViolation('The verdict was already issued.');
            }

            $summary = $this->summary($defense);
            if (! $summary['ready']) {
                throw new RuleViolation('The evaluation is not complete yet: '.($summary['missing'][0] ?? 'there are no students.'));
            }

            foreach ($summary['students'] as $row) {
                Grade::create([
                    'defense_id' => $defense->id, 'team_member_id' => $row['member']->id, 'kind' => $defense->kind,
                    'components' => $row['values'], 'total' => $row['total'], 'verdict' => $row['verdict'],
                    'issued_by' => $chair->id, 'issued_at' => now(),
                ]);
            }

            Event::record('evaluation.issued', $defense, $chair, null, ['students' => count($summary['students']), 'kind' => $defense->kind]);
        });
    }

    /**
     * A system defense: one score sheet for the whole team, made of the rubric's criteria. Each criterion is scored in points up
     * to its weight, so the sheet adds up to 100. The pass marks are in config/grading.php ("system").
     */
    private function systemProfile(array $rubric): array
    {
        $items = collect($rubric['criteria'])->values()->map(fn ($c, $i) => ['key' => 'c'.($i + 1), 'label' => $c['label'], 'max' => $c['weight']])->all();

        return [
            'label' => 'System defense · '.$rubric['name'],
            'form' => 'Software Development Subjects – Evaluation Rubric: '.$rubric['name'],
            'parts' => [['key' => 'rubric', 'label' => $rubric['name'], 'max' => 100, 'shared' => true, 'by' => 'panel', 'items' => $items]],
            'bands' => config('grading.system.bands'),
            'rule' => config('grading.system.rule'),
        ];
    }

    /**
     * The combined system defense: every switched-on rubric is one part of the same sheet, scored on its own criteria
     * out of 100. Each part counts for an equal share of the team's 100 points (scale), so the team score is the average.
     */
    private function combinedProfile(): array
    {
        $keys = ProjectRubric::enabledKeys() ?: array_keys(config('project_rubrics'));
        $share = 100 / count($keys);
        $parts = [];
        foreach ($keys as $key) {
            $rubric = config('project_rubrics.'.$key);
            $items = collect($rubric['criteria'])->values()->map(fn ($c, $i) => ['key' => 'c'.($i + 1), 'label' => $c['label'], 'max' => $c['weight']])->all();
            $parts[] = ['key' => $key, 'label' => $rubric['name'], 'max' => $share, 'scale' => 1 / count($keys), 'shared' => true, 'by' => 'panel', 'items' => $items];
        }

        return [
            'label' => 'System defense · All rubrics (combined)',
            'form' => 'Software Development Subjects – Evaluation Rubric: all rubrics',
            'parts' => $parts,
            'bands' => config('grading.system.bands'),
            'rule' => config('grading.system.rule'),
        ];
    }

    /** The verdict a total earns. */
    public function verdict(string $kind, float $total): string
    {
        foreach ($this->profile($kind)['bands'] as [$min, $label]) {
            if ($total >= $min) {
                return $label;
            }
        }

        $bands = $this->profile($kind)['bands'];

        return $bands[array_key_last($bands)][1];
    }

    /** Two decimals, half up, applied once at the end (docs/DESIGN.md, section 7). */
    public function round(float $value): float
    {
        return round($value + 1e-9, 2, PHP_ROUND_HALF_UP);
    }

    /** The scores one person entered, keyed "part|criterion|member" (criterion is empty for a single score, member 0 for the team). */
    public function mine(Defense $defense, User $user): array
    {
        $out = [];
        foreach ($defense->scores()->where('scorer_id', $user->id)->get() as $s) {
            $out[$s->part.'|'.$s->criterion.'|'.$s->team_member_id] = $s->score;
        }

        return $out;
    }
}
