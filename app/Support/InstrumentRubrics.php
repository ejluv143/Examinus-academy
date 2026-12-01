<?php

namespace App\Support;

use App\Models\Instrument;
use App\Models\InstrumentReview;

/**
 * How an adviser reviews a form: the items they test against the system, and the rubric they score (100 points).
 * Item keys are positions (module and case, role and task, row), so a review stays attached while the team edits.
 */
class InstrumentRubrics
{
    /** @return list<array{key: string, label: string, max: int, hint: string}> */
    public static function criteria(string $type): array
    {
        return match ($type) {
            'functional' => [
                ['key' => 'coverage', 'label' => 'Coverage of the functional requirements', 'max' => 30, 'hint' => 'Every module and process rule in the manuscript has test cases.'],
                ['key' => 'cases', 'label' => 'Quality of the test cases', 'max' => 25, 'hint' => 'Clear preconditions, steps and expected output, including negative cases.'],
                ['key' => 'results', 'label' => 'Accuracy of the recorded results', 'max' => 30, 'hint' => 'The recorded PASS/FAIL and actual output match what the system really does.'],
                ['key' => 'documentation', 'label' => 'Documentation', 'max' => 15, 'hint' => 'Session details, summary, unit testing log and sign-off are complete.'],
            ],
            'usability' => [
                ['key' => 'tasks', 'label' => 'Task design', 'max' => 25, 'hint' => 'Realistic tasks for each role, with clear expected outcomes.'],
                ['key' => 'procedure', 'label' => 'Test procedure and participants', 'max' => 25, 'hint' => 'Suitable participants, a facilitator and a consistent procedure.'],
                ['key' => 'findings', 'label' => 'Findings and feedback', 'max' => 25, 'hint' => 'Observations, comments and suggested improvements are specific.'],
                ['key' => 'scoring', 'label' => 'Scoring and interpretation', 'max' => 25, 'hint' => 'The weighted mean and its reading are correct.'],
            ],
            'research' => [
                ['key' => 'iso', 'label' => 'ISO/IEC 25010 coverage', 'max' => 25, 'hint' => 'The quality characteristics relevant to the study are all evaluated.'],
                ['key' => 'validity', 'label' => 'Validity of the instruments', 'max' => 25, 'hint' => 'Statements are clear and fit the system and its respondents.'],
                ['key' => 'data', 'label' => 'Completeness of the data', 'max' => 25, 'hint' => 'Respondents, trials and checks are filled in as planned.'],
                ['key' => 'computation', 'label' => 'Computation and interpretation', 'max' => 25, 'hint' => 'Means, time reduction and audit rates are correct and read properly.'],
            ],
            default => [],
        };
    }

    /**
     * What the adviser tests against the system, one line each, with what the team recorded.
     *
     * @return list<array{key: string, label: string, recorded: string}>
     */
    public static function items(Instrument $instrument): array
    {
        $data = $instrument->data ?? [];
        $items = [];

        if ($instrument->type === 'functional') {
            foreach ($data['modules'] ?? [] as $mi => $module) {
                foreach ($module['cases'] ?? [] as $ci => $case) {
                    $items[] = ['key' => "m{$mi}c{$ci}", 'label' => trim(($case['id'] ?? '').' · '.($case['module'] ?? ''), ' ·'), 'recorded' => match ($case['status'] ?? '') {
                        'pass' => 'PASS', 'fail' => 'FAIL', default => 'not tested'
                    }];
                }
            }
        } elseif ($instrument->type === 'usability') {
            foreach ($data['roles'] ?? [] as $ri => $role) {
                foreach ($role['tasks'] ?? [] as $ti => $task) {
                    $items[] = ['key' => "r{$ri}t{$ti}", 'label' => trim(($task['id'] ?? '').' · '.($task['scenario'] ?? ''), ' ·'), 'recorded' => match ($task['result'] ?? '') {
                        'completed' => 'Completed', 'assisted' => 'Assisted', 'not_completed' => 'Not completed', default => 'no result'
                    }];
                }
            }
        } elseif ($instrument->type === 'research') {
            foreach ($data['e4']['rows'] ?? [] as $i => $row) {
                $items[] = ['key' => "e4r{$i}", 'label' => trim(($row['transaction'] ?? '').' ('.($row['expected'] ?? '').')'), 'recorded' => match ($row['result'] ?? '') {
                    'yes' => 'Yes', 'no' => 'No', default => 'no result'
                }];
            }
        }

        return $items;
    }

    public static function total(array $scores, string $type): float
    {
        $sum = 0.0;
        foreach (self::criteria($type) as $c) {
            $sum += max(0, min($c['max'], (float) ($scores[$c['key']] ?? 0)));
        }

        return round($sum, 2);
    }

    /** How the adviser's testing came out: items confirmed, not confirmed, and how many were checked at all. */
    public static function verification(Instrument $instrument, ?InstrumentReview $review): array
    {
        $items = self::items($instrument);
        $v = $review?->verification ?? [];
        $confirmed = $not = 0;
        foreach ($items as $item) {
            match ($v[$item['key']]['result'] ?? '') {
                'confirmed' => $confirmed++,
                'not_confirmed' => $not++,
                default => null,
            };
        }
        $checked = $confirmed + $not;

        return [
            'total' => count($items), 'checked' => $checked, 'confirmed' => $confirmed, 'not_confirmed' => $not,
            'rate' => $checked > 0 ? round($confirmed / $checked * 100, 1) : null,
        ];
    }

    /** The reading of a total out of 100. */
    public static function reading(?float $total): ?string
    {
        return match (true) {
            $total === null => null,
            $total >= 90 => 'Excellent',
            $total >= 80 => 'Very good',
            $total >= 70 => 'Good',
            $total >= 60 => 'Fair',
            default => 'Needs improvement',
        };
    }
}
