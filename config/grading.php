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
 * A part may list "items": the official form's criteria, each with the points it is worth (they add up to the part's
 * maximum). The score sheet then shows one box per item and the part's score is their sum. A coordinator's own
 * criteria (Evaluation Criteria) take over from the items, and a part without items stays a single score.
 */
return [
    // Final defenses use the official paper form (the items below). Set GRADING_FINAL_CRITERIA=true to score them with the
    // coordinator's own criteria (Evaluation Criteria) instead. A defense that already has scores keeps what it started with.
    'final_uses_criteria' => (bool) env('GRADING_FINAL_CRITERIA', false),

    // System defenses (the project rubrics in config/project_rubrics.php) have no verdict bands of their own in the school's rubric,
    // so they use the same pass marks as the final defense until the school says otherwise.
    'system' => [
        'bands' => [[70, 'Accepted'], [65, 'Re-defense'], [0, 'Not Accepted']],
        'rule' => 'Accepted 70–100 · Re-defense 65–69 · Not Accepted below 65',
    ],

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
                ['key' => 'output', 'label' => 'Capstone project output (system / application)', 'max' => 60, 'shared' => true, 'by' => 'panel', 'items' => [
                    ['key' => 'objectives', 'label' => 'The output should be consistent with the objectives as defined during the proposal stage', 'max' => 25],
                    ['key' => 'modules', 'label' => 'All major modules and features of the system’s output as defined after the proposal stage are delivered. The credit shall be based on the percentage of delivered items.', 'max' => 25],
                    ['key' => 'debugging', 'label' => 'Group Debugging: The team shall display competence in resolving planted bugs.', 'max' => 10],
                ]],
                ['key' => 'oral', 'label' => 'Individual oral examination', 'max' => 20, 'shared' => false, 'by' => 'panel', 'items' => [
                    ['key' => 'comprehension', 'label' => 'Comprehensiveness of the Answer/Ideas', 'max' => 10],
                    ['key' => 'contribution', 'label' => 'Contribution/Support to the Team', 'max' => 5],
                    ['key' => 'delivery', 'label' => 'Delivery/Manner of Speaking', 'max' => 5],
                ]],
                ['key' => 'skills', 'label' => 'Skills test (debugging and code explanation)', 'max' => 20, 'shared' => false, 'by' => 'panel', 'items' => [
                    ['key' => 'demonstrated', 'label' => 'Skills Demonstrated', 'max' => 20],
                ]],
            ],
            'bands' => [[70, 'Accepted'], [65, 'Re-defense'], [0, 'Not Accepted']],
            'rule' => 'Accepted 70–100 · Re-defense 65–69 · Not Accepted below 65',
        ],
    ],
];
