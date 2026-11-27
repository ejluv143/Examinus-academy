<?php

/*
 * Grading profile from the SIC Revised Capstone Project Guidelines 2026 (docs/DESIGN.md, section 7).
 * The weights and verdict bands live here, not in code, so a change in the guidelines is a config edit.
 *
 * Each part has a key, a label, a maximum (its weight), whether it is one score for the whole team ("shared")
 * or one per student, and who enters it: "panel" (each of the three panelists, then averaged), "adviser",
 * or "adviser" (who also enters the peer evaluation, collected from the team on the official form).
 * The coordinator only reads scores: they sit outside the panel and score nothing.
 *
 * The official forms' criteria items are not in the guidelines, so each part is a single score for now.
 */
return [
    'kinds' => [
        'proposal' => [
            'label' => 'Proposal hearing',
            'form' => 'Capstone Proposal Defense Evaluation Form',
            'parts' => [
                ['key' => 'manuscript', 'label' => 'Manuscript criteria and ratings', 'max' => 60, 'shared' => true, 'by' => 'panel'],
                ['key' => 'adviser', 'label' => "Adviser's evaluation", 'max' => 30, 'shared' => false, 'by' => 'adviser'],
                ['key' => 'peer', 'label' => 'Peer evaluation', 'max' => 10, 'shared' => false, 'by' => 'adviser'],
            ],
            // Highest band first: the first one whose minimum the total reaches.
            'bands' => [[86, 'Approved'], [70, 'Approved with Revisions'], [0, 'Disapproved']],
            'rule' => 'Approved 86–100 · Approved with Revisions 70–85 · Disapproved below 70',
        ],
        'final' => [
            'label' => 'Final defense',
            'form' => 'Capstone Final Defense Evaluation Form',
            'parts' => [
                ['key' => 'output', 'label' => 'Capstone project output (system / application)', 'max' => 60, 'shared' => true, 'by' => 'panel'],
                ['key' => 'oral', 'label' => 'Individual oral examination', 'max' => 20, 'shared' => false, 'by' => 'panel'],
                ['key' => 'skills', 'label' => 'Skills test (debugging and code explanation)', 'max' => 20, 'shared' => false, 'by' => 'panel'],
            ],
            'bands' => [[70, 'Accepted'], [65, 'Re-defense'], [0, 'Not Accepted']],
            'rule' => 'Accepted 70–100 · Re-defense 65–69 · Not Accepted below 65',
        ],
    ],
];
