<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the student's "My Capstone" page, adapted from the approved mockup
 * and aligned with the SIC Capstone Guidelines (deliverables D1-D19, Capstone 1 grading weights).
 * Replaced by real queries in phases 1 to 5. Names are fictional.
 */
class SampleCapstone
{
    public static function project(): array
    {
        return [
            'code' => 'CP-2026-027',
            'title' => 'Federated Learning Framework for Privacy-Preserving Healthcare Diagnostics',
            'group' => 'Synapse Core',
            'course' => 'Capstone 1',
            'stage_label' => 'Prototype 2 under adviser review',
            'comments_open' => 4,
            'comments_total' => 18,
            'domain' => 'Machine Learning & Healthcare Informatics',
            'program' => 'BSIT',
        ];
    }

    /** [code, title, detail, date, state: done|active|todo] */
    public static function milestones(): array
    {
        return [
            ['D1–D3', 'Team & Title', 'Title approved', 'Done', 'done'],
            ['D4–D8', 'Proposal Defense', 'Approved (91.5)', 'Done', 'done'],
            ['D11', 'Prototype 1', '30–50% delivered', 'Done', 'done'],
            ['D12', 'Prototype 2', '51–70%', 'In review', 'active'],
            ['D13', 'Prototype 3', '71–99%', 'Not yet due', 'todo'],
            ['D14–D18', 'Final Defense', 'Capstone 2', 'Not scheduled', 'todo'],
        ];
    }

    public static function manuscript(): array
    {
        return [
            'file' => 'CP-2026-027_Methodology_and_Experimental_Design_v2.4.pdf',
            'size' => '14.8 MB',
            'uploaded' => '2 days ago by Maya Lin',
            'hash' => '4fa9…77c1',
            'round' => 'Revision round 2.4',
            'addressed' => 14,
            'total' => 18,
        ];
    }

    /** [icon, name, version, by, date, status, tone] */
    public static function versions(): array
    {
        return [
            ['verified_user', 'Prototype 2 + draft Chapters 1–4 (D12)', 'v2.4', 'Adviser + panel reviewer', 'Feb 24', 'In review', 'active'],
            ['article', 'Chapter 3 & 4 revised architecture', 'v2.2', 'Prof. Tariq Mansoor', 'Feb 20', 'Endorsed by adviser', 'neutral'],
            ['policy', 'Revision list and conformity of revisions', 'v1.0', 'Panel chair', 'Jan 15', 'Signed', 'done'],
        ];
    }

    /** [title, status: open|addressed|checked, where, quote, who, role, note] */
    public static function actions(): array
    {
        return [
            ['Privacy budget across training rounds', 'open', 'Section 3.2 • Page 32', 'The total privacy budget cannot remain constant across sequential rounds without added noise. Revise the claim or add the noise term.', 'Dr. Robert O\'Connor', 'Panel chair', 'Draft reply by Dev Patel, waiting for adviser review'],
            ['Containerize the benchmark scripts', 'checked', 'Appendix B', 'Benchmarks must run with one command so the artifacts can be archived with the final submission.', 'Prof. Julian Thorne', 'AI systems', 'Verified in v2.4'],
            ['Document non-uniform data partitions in Section 3.2', 'addressed', 'Section 3.2 • Page 28', 'Explain the class imbalance across the partner sites and add a comparison table.', 'Dr. Marcus Vance', 'Cybersecurity', 'Table 3.4 updated, waiting for the commenter to confirm'],
        ];
    }

    /** [name, role, detail, id] ; null name = open role */
    public static function team(): array
    {
        return [
            ['Maya Lin', 'Project Manager', 'Plans the schedule and owns all deliverables', true],
            ['Dev Patel', 'Lead Programmer / Developer', 'Core modules and implementation', false],
            ['Chloe Dubois', 'QA / Tester', 'Test cases and defect reports', false],
            [null, 'Systems Analyst', 'Requirements and system design', false],
            [null, 'Documenter / Technical Writer', 'Manuscript and user manual', false],
        ];
    }

    public static function adviser(): array
    {
        return ['name' => 'Prof. Tariq Mansoor', 'title' => 'Adviser', 'dept' => 'Associate Professor, Data Science & AI', 'note' => 'Endorsed v2.2 on Feb 20'];
    }

    public static function next(): array
    {
        return [
            'label' => 'Next milestone', 'when' => '11 days away',
            'title' => 'Prototype 3 submission (D13)', 'sub' => '71–99% of the approved features, with updated Chapters 1–4',
            'date' => 'Friday, March 14', 'window' => 'Submit to the adviser',
            'checklist' => [
                ['Prototype 2 reviewed by the adviser', 'done', 'Feb 24'],
                ['Two consultations this month', 'done', '2 of 2'],
                ['Progress journals for all members (D19)', 'todo', '2 of 3 members'],
                ['Peer evaluation', 'todo', 'Opens after Prototype 3'],
            ],
        ];
    }

    /** Capstone 1 weights from the SIC guidelines. [label, weight, score|null, max, note] */
    public static function grading(): array
    {
        return [
            ['Prototype development and functionality', 40, 8.5, 10, 'Prototype 1 graded: 8.5 of 10. Prototypes 2 (15) and 3 (15) pending.'],
            ['Technical implementation and code quality', 20, null, 20, 'Graded by the adviser'],
            ['Documentation and progress reports', 15, null, 15, 'Updated Chapters 1–5, technical documentation, Gantt chart'],
            ['Adviser evaluation', 15, null, 15, 'Effort, regular meetings, attitude, initiative'],
            ['Peer evaluation', 10, null, 10, 'Contribution to the team, by group members'],
        ];
    }

    public static function consultations(): array
    {
        return [
            'last' => 'Feb 25 • 40 min', 'next' => 'Mar 7 • 2:00 PM', 'this_month' => 2, 'required' => 2,
            'journals' => '2 of 3 submitted this week',
        ];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
    }
}
