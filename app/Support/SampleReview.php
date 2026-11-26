<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the Document Review workspace, adapted from the approved mockup.
 * Replaced in phase 3 (PDF viewer with page and text comments). Names and text are fictional.
 */
class SampleReview
{
    public static function document(): array
    {
        return [
            'project_code' => 'CP-2026-027',
            'project_title' => 'Federated Learning Framework for Privacy-Preserving Healthcare Diagnostics',
            'file' => 'CP-2026-027_Methodology_and_Experimental_Design_v2.4.pdf',
            'version' => 'v2.4',
            'hash' => '90b41c7',
            'page' => 32,
            'pages' => 74,
            'addressed' => 14,
            'total_comments' => 18,
        ];
    }

    public static function versions(): array
    {
        return ['v2.4 (current, submitted Feb 24)', 'v2.1 (interim panel pass, Feb 12)', 'v1.0 (initial proposal, Jan 18)'];
    }

    /** [label, pages, state: done|open|todo, open count] */
    public static function chapters(): array
    {
        return [
            ['Ch 1: Introduction', 'pp. 1–8', 'done', 0],
            ['Ch 2: Literature Review', 'pp. 9–24', 'done', 0],
            ['Ch 3: Methodology', 'pp. 25–42', 'active', 4],
            ['Ch 4: Experimental Benchmarks', 'pp. 43–65', 'open', 2],
            ['References & Appendices', 'pp. 66–74', 'todo', 0],
        ];
    }

    public static function sections(): array
    {
        return [['3.1 Privacy Budget Allocation', false], ['3.2 Secure Aggregation Protocol', true], ['3.3 Node Failure & Consensus', false]];
    }

    /** [label, state: ok|bad|unknown] */
    public static function rubric(): array
    {
        return [['Research Ethics Clearance', 'ok'], ['Sample Size Justification', 'bad'], ['Baseline Comparison', 'ok'], ['Reproducibility Artifacts', 'unknown']];
    }

    public static function reviewers(): array
    {
        return ['Dr. Marcus Vance (Cybersecurity)', 'Dr. Robert O\'Connor (Panel Chair)', 'Prof. Julian Thorne (AI Systems)'];
    }

    public static function threads(): array
    {
        return [
            [
                'id' => 7, 'author' => 'Dr. Marcus Vance', 'initials' => 'MV', 'role' => 'Cybersecurity Specialist', 'when' => '2d ago', 'page' => 32,
                'mine' => false, 'resolved' => false, 'badge' => 'Requires revision', 'tone' => 'error',
                'quote' => 'We assume all client nodes maintain synchronous network connectivity without packet drop during gradient broadcast.',
                'where' => 'Page 32, Section 3.2',
                'body' => 'This assumption is unrealistic in hospital edge environments. Please document your fallback mechanism for intermittent disconnected nodes during federated round updates.',
                'reply' => ['by' => 'Maya Lin', 'initials' => 'ML', 'role' => 'Group lead', 'when' => '18h ago', 'body' => 'Understood. We added an asynchronous update protocol and a fault tolerance table in Section 3.2.4.'],
            ],
            [
                'id' => 8, 'author' => 'Dr. Robert O\'Connor', 'initials' => 'RO', 'role' => 'Panel Chair', 'when' => '1d ago', 'page' => 33,
                'mine' => true, 'resolved' => true, 'badge' => 'Resolved', 'tone' => 'resolved',
                'quote' => 'Table 3.1: Differential Privacy Parametrization…', 'where' => null,
                'body' => 'Clarify epsilon and delta values against the privacy compliance benchmarks.', 'reply' => null,
            ],
            [
                'id' => 9, 'author' => 'Prof. Julian Thorne', 'initials' => 'JT', 'role' => 'AI Systems', 'when' => '3d ago', 'page' => 34,
                'mine' => false, 'resolved' => false, 'badge' => 'Open note', 'tone' => 'open',
                'quote' => null, 'where' => null,
                'body' => 'Ensure the benchmark execution scripts are containerized so the artifacts can be archived with the final submission.', 'reply' => null,
            ],
            [
                'id' => 10, 'author' => 'Dr. Robert O\'Connor', 'initials' => 'RO', 'role' => 'Panel Chair', 'when' => '3d ago', 'page' => 32,
                'mine' => true, 'resolved' => false, 'badge' => 'Requires revision', 'tone' => 'error',
                'quote' => 'ε = 0.5 across 100 rounds without noise injection (σ = 0.0).', 'where' => 'Page 32, Section 3.2',
                'body' => 'The total privacy budget cannot stay constant across sequential rounds without added noise. Revise the claim or add the noise term.', 'reply' => null,
            ],
            [
                'id' => 11, 'author' => 'Dr. Marcus Vance', 'initials' => 'MV', 'role' => 'Cybersecurity Specialist', 'when' => '4d ago', 'page' => 30,
                'mine' => false, 'resolved' => true, 'badge' => 'Resolved', 'tone' => 'resolved',
                'quote' => null, 'where' => null, 'body' => 'Cite the secret-sharing scheme you rely on in Section 3.1.', 'reply' => null,
            ],
        ];
    }
}
