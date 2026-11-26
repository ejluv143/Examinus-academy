<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the Evaluations page, built on the SIC guidelines.
 *
 * Final defense (Capstone 2), graded per student: project output 60 + individual oral 20 + skills test 20.
 *   Verdict: Accepted 70-100, Re-defense 65-69, Not Accepted below 65.
 * Proposal (Research Subject): manuscript rating 60 (panel form) + adviser 30 + peer 10.
 *   Verdict: Approved 86-100, Approved with Revisions 70-85, Disapproved below 70.
 *
 * The criteria rows of the official evaluation forms are NOT in the guidelines, so each part is a
 * single score for now. They load from the forms in phase 4 (score_items). Names are fictional.
 */
class SampleEvaluation
{
    public static function config(): array
    {
        return [
            'project' => [
                'code' => 'CP-2026-042', 'title' => 'AI-Driven Crop Disease Detection via Multispectral Imaging',
                'team' => 'AgriVision', 'adviser' => 'Dr. Evelyn Reyes', 'slot' => 'Fri, Mar 14 • 1:00 PM', 'room' => 'Conference Hall B',
            ],
            'students' => ['Samantha Cruz', 'Samuel Tan', 'Ana Reyes'],
            'stages' => [
                'final' => [
                    'label' => 'Final defense',
                    'form' => 'Capstone Final Defense Evaluation Form',
                    'parts' => [
                        ['key' => 'output', 'label' => 'Capstone project output (system / application)', 'max' => 60, 'shared' => true, 'by' => 'panel', 'note' => 'One score for the whole team, from the final defense evaluation form.'],
                        ['key' => 'oral', 'label' => 'Individual oral examination', 'max' => 20, 'shared' => false, 'by' => 'panel', 'note' => 'Scored for each student.'],
                        ['key' => 'skills', 'label' => 'Skills test (debugging and code explanation)', 'max' => 20, 'shared' => false, 'by' => 'panel', 'note' => 'Scored for each student.'],
                    ],
                    'bands' => [[70, 'Accepted', 'bg-emerald-100 text-emerald-800'], [65, 'Re-defense', 'bg-amber-100 text-amber-900'], [0, 'Not Accepted', 'bg-error-container text-on-error-container']],
                    'rule' => 'Accepted 70–100 • Re-defense 65–69 • Not Accepted below 65',
                ],
                'proposal' => [
                    'label' => 'Proposal hearing',
                    'form' => 'Capstone Proposal Defense Evaluation Form',
                    'parts' => [
                        ['key' => 'manuscript', 'label' => 'Manuscript criteria and ratings', 'max' => 60, 'shared' => true, 'by' => 'panel', 'note' => 'One score for the whole team, from the proposal defense evaluation form.'],
                        ['key' => 'adviser', 'label' => 'Adviser\'s evaluation', 'max' => 30, 'shared' => false, 'by' => 'adviser', 'note' => 'Entered by the adviser, read-only here.'],
                        ['key' => 'peer', 'label' => 'Peer evaluation', 'max' => 10, 'shared' => false, 'by' => 'peer', 'note' => 'From the team members, read-only here.'],
                    ],
                    'bands' => [[86, 'Approved', 'bg-emerald-100 text-emerald-800'], [70, 'Approved with Revisions', 'bg-amber-100 text-amber-900'], [0, 'Disapproved', 'bg-error-container text-on-error-container']],
                    'rule' => 'Approved 86–100 • Approved with Revisions 70–85 • Disapproved below 70',
                ],
            ],
            // Scores already submitted by the other two panelists. Shared parts: number. Individual parts: one per student.
            'others' => [
                ['name' => 'Dr. Marcus Vance', 'role' => 'Panel member', 'final' => ['output' => 53.5, 'oral' => [18, 16.5, 15.5], 'skills' => [17.5, 16, 15]], 'proposal' => ['manuscript' => 51]],
                ['name' => 'Dr. Sarah Lin', 'role' => 'Panel member', 'final' => ['output' => 57, 'oral' => [19, 17.5, 16], 'skills' => [18.5, 17, 16.5]], 'proposal' => ['manuscript' => 54]],
            ],
            // The signed-in panel chair's working scores.
            'mine' => [
                'final' => ['output' => 55, 'oral' => [18.5, 17, 15], 'skills' => [18, 16.5, 15]],
                'proposal' => ['manuscript' => 52],
            ],
            // Read-only parts for the proposal stage (one value per student).
            'readonly' => ['adviser' => [27, 25, 24], 'peer' => [9, 8.5, 7]],
            'chair' => 'Dr. Angela Chen',
        ];
    }
}
