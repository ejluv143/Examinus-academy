<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Event;
use App\Models\RubricCriterion;
use App\Models\User;
use App\Support\IsoQualityCriteria;
use App\Support\PeerCriteria;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The coordinator's criteria for the parts of an evaluation form, in the style of the SIC Capstone Project
 * Review Guide (ISO/IEC 25010:2023): every criterion is rated 1 to 5 and carries a weight in percent, and a part's
 * weights add up to 100. A part's own weight (60, 30, 10, ...) comes from the guidelines (config/grading.php).
 * A part whose weights do not yet add up to 100 is not used and stays a single score.
 */
class CriteriaService
{
    public const MAX_CHECKLIST = 12;

    /** The part's definition from the grading profile. */
    public function part(string $kind, string $part): array
    {
        $found = collect(config('grading.kinds.'.$kind.'.parts') ?? [])->firstWhere('key', $part);

        return $found ?? throw new RuleViolation('Unknown part of the evaluation form.');
    }

    /** @return Collection<int, RubricCriterion> */
    public function for(string $kind, string $part): Collection
    {
        return RubricCriterion::query()->where('kind', $kind)->where('part', $part)->orderBy('position')->orderBy('id')->get();
    }

    public function total(string $kind, string $part): float
    {
        return round((float) $this->for($kind, $part)->sum('weight'), 2);
    }

    /** Percent still to be spread over the criteria of a part (negative cannot happen: weights are capped). */
    public function remaining(string $kind, string $part): float
    {
        return round(100 - $this->total($kind, $part), 2);
    }

    /** Do the part's weights add up to exactly 100? Only then is the part scored per criterion. */
    public function isUsable(string $kind, string $part): bool
    {
        return $this->for($kind, $part)->isNotEmpty() && abs($this->remaining($kind, $part)) < 0.005;
    }

    /** @param string|array|null $checklist one review question per line when a string */
    public function add(string $kind, string $part, string $label, float $weight, ?string $description, string|array|null $checklist, ?string $evidence, User $actor): RubricCriterion
    {
        $this->part($kind, $part);
        $this->check($label, $weight);

        if ($weight > $this->remaining($kind, $part) + 0.005) {
            throw new RuleViolation('Only '.$this->remaining($kind, $part).'% is left in this part.');
        }

        return DB::transaction(function () use ($kind, $part, $label, $weight, $description, $checklist, $evidence, $actor) {
            $criterion = RubricCriterion::create([
                'kind' => $kind, 'part' => $part, 'label' => trim($label), 'weight' => round($weight, 2),
                'description' => filled($description) ? trim($description) : null, 'checklist' => $this->lines($checklist), 'evidence' => filled($evidence) ? trim($evidence) : null,
                'position' => ((int) RubricCriterion::where('kind', $kind)->where('part', $part)->max('position')) + 1,
            ]);
            Event::record('criteria.added', $criterion, $actor, null, ['kind' => $kind, 'part' => $part, 'label' => $criterion->label, 'weight' => $criterion->weight]);

            return $criterion;
        });
    }

    public function update(RubricCriterion $criterion, string $label, float $weight, ?string $description, string|array|null $checklist, ?string $evidence, User $actor): RubricCriterion
    {
        $this->check($label, $weight);
        $others = (float) $this->for($criterion->kind, $criterion->part)->where('id', '!=', $criterion->id)->sum('weight');

        if ($others + $weight > 100.005) {
            throw new RuleViolation('The weights of a part cannot add up to more than 100%. To move weight from one criterion to another, use "Edit names and weights".');
        }

        return DB::transaction(function () use ($criterion, $label, $weight, $description, $checklist, $evidence, $actor) {
            $before = ['label' => $criterion->label, 'weight' => $criterion->weight];
            $criterion->update(['label' => trim($label), 'weight' => round($weight, 2), 'description' => filled($description) ? trim($description) : null, 'checklist' => $this->lines($checklist), 'evidence' => filled($evidence) ? trim($evidence) : null]);
            Event::record('criteria.updated', $criterion, $actor, $before, ['label' => $criterion->label, 'weight' => $criterion->weight]);

            return $criterion;
        });
    }

    /**
     * Change the names and weights of every criterion of a part in one go, so weight can move from one criterion to
     * another without the part passing 100% or dropping out of use on the way.
     *
     * @param  array<int|string, mixed>  $changes  criterion id => ['label' => name, 'weight' => percent], one for each criterion of the part
     */
    public function updatePart(string $kind, string $part, array $changes, User $actor): void
    {
        $this->part($kind, $part);

        DB::transaction(function () use ($kind, $part, $changes, $actor) {
            $criteria = $this->for($kind, $part)->keyBy('id');

            if ($criteria->isEmpty() || count($changes) !== $criteria->count() || array_diff($criteria->keys()->all(), array_keys($changes)) !== []) {
                throw new RuleViolation('Give every criterion of the part a name and a weight.');
            }

            foreach ($changes as $change) {
                $this->check((string) ($change['label'] ?? ''), (float) ($change['weight'] ?? 0));
            }

            if (array_sum(array_column($changes, 'weight')) > 100.005) {
                throw new RuleViolation('The weights of a part cannot add up to more than 100%.');
            }

            foreach ($criteria as $id => $criterion) {
                $before = ['label' => $criterion->label, 'weight' => $criterion->weight];
                $criterion->fill(['label' => trim($changes[$id]['label']), 'weight' => round((float) $changes[$id]['weight'], 2)]);

                if ($criterion->isDirty()) {
                    $criterion->save();
                    Event::record('criteria.updated', $criterion, $actor, $before, ['label' => $criterion->label, 'weight' => $criterion->weight]);
                }
            }
        });
    }

    public function remove(RubricCriterion $criterion, User $actor): void
    {
        DB::transaction(function () use ($criterion, $actor) {
            Event::record('criteria.removed', $criterion, $actor, ['kind' => $criterion->kind, 'part' => $criterion->part, 'label' => $criterion->label, 'weight' => $criterion->weight], null);
            $criterion->delete();
        });
    }

    /** Swap a criterion with its neighbour above (-1) or below (+1). */
    public function move(RubricCriterion $criterion, int $direction): void
    {
        DB::transaction(function () use ($criterion, $direction) {
            $list = $this->for($criterion->kind, $criterion->part)->values();
            $i = $list->search(fn ($c) => $c->id === $criterion->id);
            $j = $i + ($direction < 0 ? -1 : 1);

            if (! isset($list[$j])) {
                return;
            }

            $order = $list->pluck('id')->all();
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
            foreach ($order as $position => $id) {
                RubricCriterion::whereKey($id)->update(['position' => $position + 1]);
            }
        });
    }

    /**
     * Fill an empty part with its starting criteria: the peer criteria for the peer evaluation, and for every other
     * part the nine ISO/IEC 25010 characteristics with the guide's proposed weights.
     */
    public function loadDefaults(string $kind, string $part, User $actor): void
    {
        $this->part($kind, $part);

        if ($this->for($kind, $part)->isNotEmpty()) {
            throw new RuleViolation('This part already has criteria. Remove them first to load the starting criteria again.');
        }

        [$name, $defaults] = $part === 'peer' ? ['Peer evaluation criteria', PeerCriteria::all()] : ['ISO/IEC 25010 characteristics', IsoQualityCriteria::all()];

        DB::transaction(function () use ($kind, $part, $actor, $name, $defaults) {
            foreach ($defaults as $i => $c) {
                RubricCriterion::create(['kind' => $kind, 'part' => $part, 'label' => $c['label'], 'weight' => $c['weight'], 'description' => $c['description'], 'checklist' => $c['checklist'], 'evidence' => $c['evidence'], 'position' => $i + 1]);
            }
            Event::record('criteria.added', RubricCriterion::where('kind', $kind)->where('part', $part)->first(), $actor, null, ['kind' => $kind, 'part' => $part, 'label' => $name, 'weight' => 100]);
        });
    }

    /** One review question per line (or an array) to a clean list. @return list<string> */
    public function lines(string|array|null $value): array
    {
        $lines = is_array($value) ? $value : preg_split('/\R/', (string) $value);

        return array_slice(array_values(array_filter(array_map(fn ($l) => mb_substr(trim((string) $l), 0, 240), $lines), fn ($l) => $l !== '')), 0, self::MAX_CHECKLIST);
    }

    private function check(string $label, float $weight): void
    {
        if (trim($label) === '') {
            throw new RuleViolation('Give the criterion a name.');
        }

        if ($weight <= 0 || $weight > 100) {
            throw new RuleViolation('A weight is a percentage between 0 and 100.');
        }
    }
}
