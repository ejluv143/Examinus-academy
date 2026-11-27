<?php

/*
 * The Research Approval Sheet (Appendix G of the SIC Revised Capstone Project Guidelines 2026) is signed by:
 *   Recommended for approval: the adviser, the ITSO Manager and the Research Facilitator
 *   Approved by the Committee on Oral Examination: the panel chair and the two members
 *   Accepted and approved: the Program Head, BSIT
 * The signing happens on paper. The team uploads the signed scan (D8 for the proposal, D17 for the final defense),
 * and the coordinator records here who has signed, so the chain is complete before the project moves on.
 *
 * "source" says where the signer's name comes from: the team's adviser, the panel (chair or a member by position),
 * or "typed", a name the coordinator enters because that person has no account.
 */
return [
    'signatories' => [
        ['key' => 'adviser', 'group' => 'Recommended for approval', 'label' => 'Adviser', 'source' => 'adviser'],
        ['key' => 'itso_manager', 'group' => 'Recommended for approval', 'label' => 'ITSO Manager', 'source' => 'typed'],
        ['key' => 'research_facilitator', 'group' => 'Recommended for approval', 'label' => 'Research Facilitator', 'source' => 'typed'],
        ['key' => 'panel_chair', 'group' => 'Committee on Oral Examination', 'label' => 'Chairman', 'source' => 'chair'],
        ['key' => 'panel_member_1', 'group' => 'Committee on Oral Examination', 'label' => 'Member', 'source' => 'member:0'],
        ['key' => 'panel_member_2', 'group' => 'Committee on Oral Examination', 'label' => 'Member', 'source' => 'member:1'],
        ['key' => 'program_head', 'group' => 'Accepted and approved', 'label' => 'Program Head, BSIT', 'source' => 'typed'],
    ],

    // The deliverable that holds the signed scan of the sheet.
    'scan' => ['proposal' => 'D8', 'final' => 'D17'],

    // The verdicts that lead to an approval sheet; the others send the team back (re-defense, disapproved, not accepted).
    'passing' => ['proposal' => ['Approved', 'Approved with Revisions'], 'final' => ['Accepted']],
];
