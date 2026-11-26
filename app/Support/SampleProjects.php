<?php

namespace App\Support;

/**
 * PLACEHOLDER rows for the Projects registry, adapted from the approved mockup.
 * Replaced by real queries on the `projects` table in phase 1. Names and titles are fictional.
 */
class SampleProjects
{
    /** Stage keys follow the SIC guidelines: Research Subject, Capstone 1, Capstone 2. */
    public const STAGES = [
        'research' => 'Research Subject',
        'capstone1' => 'Capstone 1',
        'capstone2' => 'Capstone 2',
    ];

    /** status key => [label, classes] */
    public const STATUSES = [
        'registered' => ['Registered', 'bg-sky-50 text-sky-800 ring-sky-200', 'bg-sky-500'],
        'adviser_review' => ['Adviser Review', 'bg-blue-50 text-blue-800 ring-blue-200', 'bg-blue-500'],
        'panel_review' => ['For Panel Review', 'bg-amber-50 text-amber-800 ring-amber-200', 'bg-amber-500'],
        'revision' => ['For Revision', 'bg-rose-50 text-rose-800 ring-rose-200', 'bg-rose-500'],
        'approved' => ['Approved', 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'bg-emerald-500'],
    ];

    public static function all(): array
    {
        return [
            ['code' => 'CP-2026-014', 'title' => 'Autonomous IoT Environmental Sensor Grid for Urban Microclimates', 'abstract' => 'Distributed mesh network telemetry analyzing street-level aerosol emissions and heat island metrics.', 'tags' => ['IoT & Embedded', 'Edge Computing'], 'group' => 'Nexus Labs', 'lead' => 'Liam Parker', 'members' => ['Liam Parker', 'Sarah Kim', 'Noah Reyes', 'Ana Cruz'], 'adviser' => 'Dr. Marcus Vance', 'adviser_dept' => 'Computer Engineering', 'chair' => 'Dr. Angela Chen', 'panel' => 3, 'stage' => 'capstone2', 'status' => 'panel_review', 'updated' => '2 hrs ago'],
            ['code' => 'CP-2026-027', 'title' => 'Federated Learning Framework for Privacy-Preserving Healthcare Diagnostics', 'abstract' => 'Differential privacy with homomorphic encryption for decentralized multi-institution image classification.', 'tags' => ['Healthcare Informatics', 'Machine Learning'], 'group' => 'Synapse Core', 'lead' => 'Maya Lin', 'members' => ['Maya Lin', 'Dev Patel', 'Chloe Dubois'], 'adviser' => 'Prof. Tariq Mansoor', 'adviser_dept' => 'Data Science & AI', 'chair' => 'Dr. Robert O\'Connor', 'panel' => 3, 'stage' => 'capstone1', 'status' => 'approved', 'updated' => '4 hrs ago'],
            ['code' => 'CP-2026-039', 'title' => 'Decentralized Credential Verification Protocol Using Zero-Knowledge Proofs', 'abstract' => 'Cryptographic verification of academic transcripts without a centralized directory dependency.', 'tags' => ['Applied Cryptography', 'Distributed Systems'], 'group' => 'TrustLedger', 'lead' => 'Ethan Gonzalez', 'members' => ['Ethan Gonzalez', 'Hannah Schmidt'], 'adviser' => 'Dr. Sofia Al-Hassan', 'adviser_dept' => 'Computer Science', 'chair' => 'Prof. James Sterling', 'panel' => 3, 'stage' => 'capstone2', 'status' => 'revision', 'updated' => '1 day ago'],
            ['code' => 'CP-2026-051', 'title' => 'Adaptive LLM Scaffolding for Secondary School STEM Pedagogy', 'abstract' => 'Socratic query engine providing step-wise problem decomposition without giving direct answers.', 'tags' => ['EdTech AI', 'Human-Computer Interaction'], 'group' => 'CognitiveCraft', 'lead' => 'Jordan Blake', 'members' => ['Jordan Blake', 'Alicia Wong', 'Mark Dela Cruz'], 'adviser' => 'Dr. Evelyn Reyes', 'adviser_dept' => 'Information Technology', 'chair' => 'Dr. Angela Chen', 'panel' => 3, 'stage' => 'research', 'status' => 'adviser_review', 'updated' => '2 days ago'],
            ['code' => 'CP-2026-063', 'title' => 'Computer Vision-Based Assistive Mobility System for Visually Impaired', 'abstract' => 'Monocular depth estimation with low-latency haptic cues for indoor obstacle avoidance.', 'tags' => ['Computer Vision', 'Assistive Technology'], 'group' => 'SightGuide R&D', 'lead' => 'Gabriel Santos', 'members' => ['Gabriel Santos', 'Kenji Takahashi', 'Fatima Zahra', 'Leo Bautista'], 'adviser' => 'Prof. Hiroshi Tanaka', 'adviser_dept' => 'Software Engineering', 'chair' => 'Dr. Sofia Al-Hassan', 'panel' => 3, 'stage' => 'research', 'status' => 'registered', 'updated' => '3 days ago'],
            ['code' => 'CP-2026-078', 'title' => 'High-Throughput Genomic Sequence Alignment via FPGA Acceleration', 'abstract' => 'Hardware-pipelined alignment yielding higher throughput for short-read sequencing datasets.', 'tags' => ['Bioinformatics', 'Reconfigurable Hardware'], 'group' => 'HelixAccel', 'lead' => 'Nolan Ross', 'members' => ['Nolan Ross', 'Priya Sundaram'], 'adviser' => 'Dr. Angela Chen', 'adviser_dept' => 'Computer Science', 'chair' => 'Prof. Tariq Mansoor', 'panel' => 3, 'stage' => 'capstone2', 'status' => 'approved', 'updated' => '5 days ago'],
        ];
    }

    public static function stageCounts(array $rows): array
    {
        $counts = ['all' => count($rows)];
        foreach (array_keys(self::STAGES) as $key) {
            $counts[$key] = count(array_filter($rows, fn ($r) => $r['stage'] === $key));
        }

        return $counts;
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', $name)));

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
    }
}
