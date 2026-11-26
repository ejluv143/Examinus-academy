<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the Submissions page, built on the SIC deliverable list D1-D19.
 * Replaced in phase 2 (deliverables table, versions, uploads). Names are fictional.
 */
class SampleSubmissions
{
    public const STAGES = ['research' => 'Research Subject', 'capstone1' => 'Capstone 1', 'capstone2' => 'Capstone 2'];

    /** status => [label, classes, icon] */
    public const STATUSES = [
        'accepted' => ['Accepted', 'bg-surface-container text-primary', 'check_circle'],
        'in_review' => ['In adviser review', 'bg-secondary-container text-on-secondary-container', 'hourglass_top'],
        'received' => ['Received by Dean\'s Office', 'bg-surface-container text-primary', 'inventory_2'],
        'partial' => ['Partly submitted', 'bg-error-container text-on-error-container', 'pending'],
        'not_due' => ['Not yet due', 'bg-surface-container-high text-secondary', 'lock_clock'],
    ];

    /** [code, name, note, stage, status, version, by, when, icon, action] */
    public static function rows(): array
    {
        return [
            ['D12', '2nd Prototype (51–70%) + draft Chapters 1–4', 'Methodology and experimental design, prototype build 0.6', 'capstone1', 'in_review', 'v2.4', 'Maya Lin', 'Feb 24, 4:42 PM', 'description', 'Review'],
            ['D11', '1st Prototype (30–50%) + draft Chapters 1–4', 'Federated training loop and the first client simulator', 'capstone1', 'accepted', 'v1.2', 'Dev Patel', 'Feb 19, 11:20 AM', 'terminal', 'Open'],
            ['D19', 'Individual journals / progress reports', 'Weekly entries, written in the app by each member', 'capstone1', 'partial', '2 of 3', 'Team', 'This week', 'edit_note', 'Write'],
            ['D13', '3rd Prototype (71–99%) + draft Chapters 1–4', 'Opens after Prototype 2 is cleared', 'capstone1', 'not_due', '—', '—', 'Due Mar 14', 'lock_clock', null],
            ['D10', 'Softcopy of proposal (PDF and Word)', 'Both files kept with the approved proposal', 'research', 'accepted', 'v1.0', 'Maya Lin', 'Dec 12, 9:10 AM', 'folder_zip', 'Open'],
            ['D9', 'Final proposal manuscript (hardbound)', 'Black cover, gold text. Tracked as a physical copy.', 'research', 'received', '—', 'Dean\'s Office', 'Dec 10', 'menu_book', null],
            ['D8', 'Research Approval Sheet (proposal)', 'Signed by adviser, panel and Dean', 'research', 'accepted', 'v1.0', 'Maya Lin', 'Dec 8, 2:02 PM', 'policy', 'Open'],
            ['D7', 'Grammarian\'s Certificate', 'Appendix F, signed scan', 'research', 'accepted', 'v1.0', 'Chloe Dubois', 'Dec 5, 3:30 PM', 'spellcheck', 'Open'],
            ['D6', 'Revised proposal manuscript + revision list', 'With conformity of revisions signed by the adviser', 'research', 'accepted', 'v3.0', 'Maya Lin', 'Dec 4, 10:00 AM', 'description', 'Open'],
            ['D5', 'Proposal hearing notice form', 'Appendix E, signed by adviser, coordinator and panel', 'research', 'accepted', 'v1.0', 'Dev Patel', 'Nov 6, 1:15 PM', 'event_note', 'Open'],
            ['D4', 'Complete proposal manuscript, Chapters 1–3', 'Submitted for the proposal hearing', 'research', 'accepted', 'v2.0', 'Maya Lin', 'Nov 5, 5:00 PM', 'description', 'Open'],
            ['D3', 'Project Working Title Form', 'Appendix C, signed by manager, adviser, patent searcher, Dean', 'research', 'accepted', 'v1.0', 'Maya Lin', 'Oct 3, 11:45 AM', 'badge', 'Open'],
            ['D2', 'Pre-proposal statements (3 to 5)', 'One per shortlisted title', 'research', 'accepted', 'v1.1', 'Dev Patel', 'Sep 26, 9:30 AM', 'article', 'Open'],
            ['D1', 'Project Team Assignments Form', 'Appendix A, generated from the team page', 'research', 'accepted', 'v1.0', 'Maya Lin', 'Sep 12, 10:20 AM', 'groups', 'Open'],
        ];
    }

    public static function project(): array
    {
        return ['code' => 'CP-2026-027', 'title' => 'Federated Learning Framework for Privacy-Preserving Healthcare Diagnostics', 'group' => 'Synapse Core', 'adviser' => 'Prof. Tariq Mansoor', 'course' => 'Capstone 1'];
    }

    public static function authors(): array
    {
        return ['Maya Lin (Project Manager)', 'Dev Patel (Lead Programmer)', 'Chloe Dubois (QA / Tester)'];
    }

    /** Deliverables a team can upload to right now. */
    public static function uploadable(): array
    {
        return ['D12 · 2nd Prototype + draft Chapters 1–4 (revised version)', 'D13 · 3rd Prototype + draft Chapters 1–4', 'D6 · Revised proposal manuscript (replacement)'];
    }

    /** [label, who, when, state: done|active|todo, chip] — signatures on the hearing notice and approval sheets (Appendix E, G). */
    public static function endorsements(): array
    {
        return [
            ['Research Adviser', 'Prof. Tariq Mansoor', 'Endorsed Feb 20', 'done', 'Signed'],
            ['Research Coordinator', 'Coordinator, School of IT', 'Noted Feb 22', 'done', 'Signed'],
            ['Panel Chair', 'Dr. Robert O\'Connor', 'Reviewing v2.4', 'active', 'In progress'],
            ['Program Head, BSIT', 'Noted after the panel', 'Waiting for the panel', 'todo', 'Waiting'],
        ];
    }

    /** SIC format rules for manuscripts. [title, text] */
    public static function specs(): array
    {
        return [
            ['Manuscript outline', 'Follow Appendix D: Chapters 1 to 5, bibliography, appendices and glossary (CMO No. 25, s. 2015).'],
            ['File format', 'Submit a PDF for review. A Word copy is optional and kept with it. Source code goes in a ZIP.'],
            ['ACM format', 'The final manuscript for the panel (D15) uses the ACM format guide, Appendix J.'],
            ['Citations', 'Bibliography in ACM format. Cite all open-source libraries, open content and Creative Commons assets.'],
            ['Hardbound copy', 'Three bound copies with the softcopy for the final submission (D18).'],
        ];
    }

    /** Version history drawer for D12. [version, hash, when, note, tail, current] */
    public static function history(): array
    {
        return [
            ['v2.4', '90b41c7', 'Feb 24 • 4:42 PM', 'Addressed panel comments: revised the privacy budget section and the benchmark table.', '14 comments • 11 resolved', true],
            ['v2.2', '77b31e9', 'Feb 20 • 10:14 AM', 'Adviser endorsed. Added the ablation experiments on synthetic data.', 'Adviser signature recorded', false],
            ['v2.0', '4bc890a', 'Feb 12 • 8:30 AM', 'Full draft shared with the panel for review.', 'Panel feedback received', false],
            ['v1.0', '10af92e', 'Jan 18 • 5:00 PM', 'First submission of Prototype 2 with the draft chapters.', 'Archived', false],
        ];
    }

    public static function stageCounts(array $rows): array
    {
        $c = ['all' => count($rows)];
        foreach (array_keys(self::STAGES) as $k) {
            $c[$k] = count(array_filter($rows, fn ($r) => $r[3] === $k));
        }

        return $c;
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
    }
}
