<?php

namespace App\Support;

/** The computations printed on the forms: pass rates, weighted means with their reading, time reduction, audit rates. */
class InstrumentScores
{
    /** Weighted mean = Σ(f × x) ÷ N, which for a list of ratings is their average. Null when nothing is rated. */
    public static function mean(array $ratings): ?float
    {
        $ratings = array_values(array_filter(array_map(fn ($r) => is_numeric($r) ? (int) $r : null, $ratings), fn ($r) => $r !== null && $r >= 1 && $r <= 5));

        return $ratings === [] ? null : round(array_sum($ratings) / count($ratings), 2);
    }

    /** @return array{0: string, 1: string}|null  [verbal description, interpretation] */
    public static function reading(?float $mean): ?array
    {
        if ($mean === null) {
            return null;
        }

        foreach (InstrumentTemplates::INTERPRETATION as [$scale, , $verbal, $interpretation]) {
            if ($mean >= $scale - 0.5) {
                return [$verbal, $interpretation];
            }
        }

        return ['Strongly Disagree', 'Not Acceptable'];
    }

    /** Table 1 of the Functional Test Case Form: per module and in total. @return array{rows: list<array<string, mixed>>, total: array<string, mixed>} */
    public static function functional(array $data): array
    {
        $rows = [];
        $planned = $passed = $failed = 0;

        foreach ($data['modules'] ?? [] as $module) {
            $cases = $module['cases'] ?? [];
            $p = count($cases);
            $ok = count(array_filter($cases, fn ($c) => ($c['status'] ?? '') === 'pass'));
            $bad = count(array_filter($cases, fn ($c) => ($c['status'] ?? '') === 'fail'));
            $rows[] = self::functionalRow(trim(($module['name'] ?? '').' ('.($module['code'] ?? '').')'), $p, $ok, $bad);
            $planned += $p;
            $passed += $ok;
            $failed += $bad;
        }

        return ['rows' => $rows, 'total' => self::functionalRow('Total', $planned, $passed, $failed)];
    }

    private static function functionalRow(string $name, int $planned, int $passed, int $failed): array
    {
        $rate = $planned > 0 ? round($passed / $planned * 100, 1) : 0.0;

        return [
            'name' => $name, 'planned' => $planned, 'passed' => $passed, 'failed' => $failed, 'rate' => $rate,
            'outcome' => $planned > 0 && $passed === $planned ? 'Validated' : 'Needs correction',
        ];
    }

    /** Usability Test: the mean of the eight statements, and how the tasks went. */
    public static function usability(array $data): array
    {
        $mean = self::mean(array_column($data['statements'] ?? [], 'rating'));
        $counts = ['completed' => 0, 'assisted' => 0, 'not_completed' => 0];
        foreach ($data['roles'] ?? [] as $role) {
            foreach ($role['tasks'] ?? [] as $task) {
                if (isset($counts[$task['result'] ?? ''])) {
                    $counts[$task['result']]++;
                }
            }
        }
        $done = array_sum($counts);

        return [
            'mean' => $mean, 'reading' => self::reading($mean), 'tasks' => $counts, 'tasks_total' => $done,
            'percent' => array_map(fn ($n) => $done > 0 ? round($n / $done * 100, 1) : 0.0, $counts),
        ];
    }

    /** Appendix E: E.1 and E.3 by group and overall, E.2 time reduction and accuracy, E.4 audit and access rates. */
    public static function research(array $data): array
    {
        return [
            'e1' => self::grouped($data['e1']['groups'] ?? []),
            'e2' => self::comparison($data['e2']['tasks'] ?? []),
            'e3' => self::grouped($data['e3']['groups'] ?? []),
            'e4' => self::audit($data['e4']['rows'] ?? []),
        ];
    }

    private static function grouped(array $groups): array
    {
        $all = [];
        $out = [];
        foreach ($groups as $group) {
            $ratings = array_column($group['statements'] ?? [], 'rating');
            $all = array_merge($all, $ratings);
            $mean = self::mean($ratings);
            $out[] = ['name' => $group['name'] ?? '', 'mean' => $mean, 'reading' => self::reading($mean)];
        }
        $overall = self::mean($all);

        return ['groups' => $out, 'overall' => $overall, 'reading' => self::reading($overall)];
    }

    private static function seconds(array $times): ?float
    {
        $times = array_values(array_filter(array_map(fn ($t) => is_numeric($t) ? (float) $t : null, $times), fn ($t) => $t !== null && $t >= 0));

        return $times === [] ? null : round(array_sum($times) / count($times), 2);
    }

    private static function comparison(array $tasks): array
    {
        $rows = [];
        $correct = $checkedTotal = 0;
        foreach ($tasks as $task) {
            $manual = self::seconds($task['manual']['t'] ?? []);
            $system = self::seconds($task['system']['t'] ?? []);
            $reduction = ($manual !== null && $system !== null && $manual > 0) ? round(($manual - $system) / $manual * 100, 1) : null;

            $checked = is_numeric($task['system']['checked'] ?? null) ? (int) $task['system']['checked'] : null;
            $errors = is_numeric($task['system']['errors'] ?? null) ? (int) $task['system']['errors'] : 0;
            if ($checked !== null && $checked > 0) {
                $checkedTotal += $checked;
                $correct += max(0, $checked - $errors);
            }

            $rows[] = ['code' => $task['code'] ?? '', 'manual' => $manual, 'system' => $system, 'reduction' => $reduction];
        }

        return ['rows' => $rows, 'accuracy' => $checkedTotal > 0 ? round($correct / $checkedTotal * 100, 1) : null];
    }

    /** Audit trail completeness (rows expected to be "Logged") and access control compliance (rows expected to be "Blocked"). */
    private static function audit(array $rows): array
    {
        $rate = function (string $expected) use ($rows) {
            $of = array_values(array_filter($rows, fn ($r) => strcasecmp(trim($r['expected'] ?? ''), $expected) === 0));
            $yes = count(array_filter($of, fn ($r) => ($r['result'] ?? '') === 'yes'));

            return ['yes' => $yes, 'of' => count($of), 'percent' => count($of) > 0 ? round($yes / count($of) * 100, 1) : null];
        };

        return ['audit' => $rate('Logged'), 'access' => $rate('Blocked')];
    }
}
