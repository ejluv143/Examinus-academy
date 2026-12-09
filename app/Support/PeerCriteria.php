<?php

namespace App\Support;

/**
 * Starting criteria for the peer evaluation among the members of a team. The official SIC peer evaluation form is
 * not in the guidelines, so these are a proposal: the coordinator loads them and revises the names and weights.
 */
class PeerCriteria
{
    /** @return list<array{label: string, weight: float, description: string, checklist: list<string>, evidence: ?string}> */
    public static function all(): array
    {
        return array_map(fn (array $c) => ['label' => $c[0], 'weight' => $c[1], 'description' => $c[2], 'checklist' => [], 'evidence' => null], [
            ['Contribution', 25, "Does a fair share of the team's work."],
            ['Quality of work', 25, 'Delivers work that is complete, correct and needs little rework.'],
            ['Reliability', 20, 'Meets deadlines and keeps commitments.'],
            ['Communication', 15, 'Keeps the team informed, listens and answers on time.'],
            ['Teamwork', 15, 'Cooperates, helps teammates and handles disagreement well.'],
        ]);
    }
}
