<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the Approvals screen, built on the SIC guidelines.
 *
 * The Approval Sheet (Appendix G) is signed by:
 *   Recommended: Adviser, ITSO Manager, Research Facilitator
 *   Approved by the Committee on Oral Examination: Chairman and two Members (grade of PASSED, with the date)
 *   Accepted and approved: Program Head, BSIT
 * A proposal with verdict "Approved with Revisions" must have its revisions documented and verified on the
 * REVISION LIST and CONFORMITY OF REVISIONS form. "Approved" needs only the adviser's check.
 *
 * Replaced in phase 4 and 5. Names are fictional.
 */
class SampleApprovals
{
    public static function dossier(): array
    {
        return [
            'code' => 'CP-2026-022',
            'title' => 'Photovoltaic Fault Prediction with Edge Sensors',
            'team' => 'SolarSense',
            'members' => ['Leo Bautista (Lead)', 'Mia Santos', 'Rey Flores'],
            'adviser' => 'Dr. Sofia Al-Hassan',
            'adviser_when' => 'Endorsed Feb 22',
            'kind' => 'Proposal hearing',
            'held' => 'March 13',
            'verdict' => 'Approved with Revisions',
            'score' => '78.40',
            'sheet' => 'Research Approval Sheet (D8)',
        ];
    }

    /** [title, state: done|ready, who, detail, link label] */
    public static function revisions(): array
    {
        return [
            ['Add the sensor sampling rate and the data volume to Chapter 3', 'done', 'Verified by Dr. Marcus Vance (panel member)', 'Mar 18 at 2:12 PM', 'See changes'],
            ['Justify the choice of fault classes with two cited sources in Chapter 2', 'done', 'Verified by Prof. Julian Thorne (panel member)', 'Mar 19 at 9:30 AM', 'See changes'],
            ['Revised proposal manuscript (D6) with the completed revision list', 'ready', 'Uploaded 3 hours ago by Leo Bautista', 'solarsense_proposal_v3.0.pdf • 6.2 MB', 'Open'],
        ];
    }

    /** Signature chain from Appendix G. [group, label, who, state: done|current|todo, when] */
    public static function chain(): array
    {
        return [
            ['Recommended', 'Adviser', 'Dr. Sofia Al-Hassan', 'done', 'Signed Feb 22'],
            ['Recommended', 'ITSO Manager', 'ITSO Office', 'done', 'Signed Mar 20'],
            ['Recommended', 'Research Facilitator', 'You (research coordinator)', 'current', 'Waiting for your signature'],
            ['Approved by the committee', 'Chairman', 'Dr. Robert O\'Connor', 'todo', 'After the facilitator'],
            ['Approved by the committee', 'Member', 'Dr. Marcus Vance', 'todo', 'After the facilitator'],
            ['Approved by the committee', 'Member', 'Prof. Julian Thorne', 'todo', 'After the facilitator'],
            ['Accepted and approved', 'Program Head, BSIT', 'Program Head', 'todo', 'Last signature'],
        ];
    }

    /** What must be true before signing. [label, ok, detail] */
    public static function checks(): array
    {
        return [
            ['Verdict recorded by the panel chair', true, 'Approved with Revisions (78.40)'],
            ['Revision list and conformity form completed', true, '2 of 2 revisions verified'],
            ['Revised proposal manuscript (D6) submitted', true, 'v3.0'],
            ['Grammarian\'s certificate (D7) submitted', true, 'Signed scan'],
            ['Panel scores all submitted', true, '3 of 3 panelists'],
        ];
    }

    /** Queue. [code, title, lead, kind, doc, status label, status tone, action, mine, category] */
    public static function queue(): array
    {
        return [
            ['CP-2026-031', 'Zero-Trust LLM Sandbox', 'Alicia Wong (SandBox)', 'Final defense', 'Approval Sheet (D17)', 'Ready for your signature', 'mine', 'Review', true, 'mine'],
            ['CP-2026-051', 'Adaptive LLM Scaffolding for STEM Pedagogy', 'Jordan Blake (CognitiveCraft)', 'Proposal hearing', 'Approval Sheet (D8)', 'Waiting for the panel chair', 'wait', 'Send reminder', false, 'panel'],
            ['CP-2026-018', 'Verifiable Credentials for Transcripts', 'Ethan Gonzalez (TrustLedger)', 'Final defense', 'Re-defense scheduled', 'Re-defense (65 to 69)', 'warn', 'Inspect', false, 'panel'],
            ['CP-2026-011', 'Smart Micro-Grid IoT Controller', 'Noah Reyes (GridWorks)', 'Final defense', 'Hardbound copies (D18)', 'Not yet received by the Dean\'s Office', 'neutral', 'Inspect', false, 'programhead'],
            ['CP-2026-042', 'AI-Driven Crop Disease Detection', 'Samantha Cruz (AgriVision)', 'Final defense', 'Approval Sheet (D17)', 'Signed by all', 'done', 'Open', false, 'cleared'],
            ['CP-2026-027', 'Federated Learning for Healthcare Diagnostics', 'Maya Lin (Synapse Core)', 'Proposal hearing', 'Approval Sheet (D8)', 'Waiting for the adviser', 'wait', 'Send reminder', false, 'adviser'],
        ];
    }

    public static function audit(): array
    {
        return [
            ['Adviser signed the approval sheet', 'Feb 22, 4:45 PM', 'done'],
            ['Panel chair recorded the verdict', 'Mar 13, 11:20 AM', 'done'],
            ['Revision verified by Dr. Marcus Vance', 'Mar 18, 2:12 PM', 'done'],
            ['Revision verified by Prof. Julian Thorne', 'Mar 19, 9:30 AM', 'done'],
            ['Research facilitator signature', 'Waiting', 'current'],
        ];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/\(.*\)/', '', $name)));

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
    }
}
