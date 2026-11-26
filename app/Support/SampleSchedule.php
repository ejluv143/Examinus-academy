<?php

namespace App\Support;

/**
 * PLACEHOLDER data for Defense Schedules, built on the SIC guidelines.
 * Proposal hearing verdicts: Approved / Approved with Revisions / Disapproved.
 * Final defense verdicts: Accepted / Re-defense / Not Accepted.
 * A defense needs three confirmed panelists and a signed hearing notice (D5 / D14) before it is scheduled.
 * Replaced in phase 4 (defenses, panelists). Names are fictional.
 */
class SampleSchedule
{
    public const DAYS = ['wed' => ['Wed', 'Mar 12'], 'thu' => ['Thu', 'Mar 13'], 'fri' => ['Fri', 'Mar 14'], 'sat' => ['Sat', 'Mar 15'], 'sun' => ['Sun', 'Mar 16']];

    public const TODAY = 'fri';

    /** slot key => [time label, length] ; null key rows are breaks. */
    public const SLOTS = ['0930' => ['9:30 AM', '90 min'], 'break' => ['12:00 PM', 'Recess'], '1300' => ['1:00 PM', '90 min'], '1400' => ['2:00 PM', '90 min'], '1530' => ['3:30 PM', '90 min']];

    public static function sessions(): array
    {
        $base = ['adviser' => '', 'expert' => null, 'result' => null, 'notice' => true, 'manuscript' => true];

        return array_map(fn ($s) => $s + $base, [
            ['code' => 'CP-2026-011', 'title' => 'Smart Micro-Grid IoT Controller', 'team' => 'GridWorks', 'adviser' => 'Dr. Marcus Vance', 'kind' => 'final', 'day' => 'wed', 'slot' => '0930', 'room' => 'Lab 402', 'cap' => 30, 'chair' => 'Dr. Angela Chen', 'members' => [['Prof. Julian Thorne', true], ['Dr. Sarah Lin', true]], 'status' => 'done', 'result' => 'Accepted'],
            ['code' => 'CP-2026-022', 'title' => 'Photovoltaic Fault Prediction', 'team' => 'SolarSense', 'adviser' => 'Dr. Sofia Al-Hassan', 'kind' => 'proposal', 'day' => 'thu', 'slot' => '0930', 'room' => 'Innovation Studio', 'cap' => 25, 'chair' => 'Dr. Robert O\'Connor', 'members' => [['Dr. Marcus Vance', true], ['Prof. Julian Thorne', true]], 'status' => 'done', 'result' => 'Approved with Revisions'],
            ['code' => 'CP-2026-018', 'title' => 'Verifiable Credentials for Transcripts', 'team' => 'TrustLedger', 'adviser' => 'Dr. Sofia Al-Hassan', 'kind' => 'final', 'day' => 'thu', 'slot' => '1300', 'room' => 'Innovation Studio', 'cap' => 25, 'chair' => 'Dr. Angela Chen', 'members' => [['Dr. Robert O\'Connor', true], ['Dr. Sarah Lin', true]], 'status' => 'done', 'result' => 'Re-defense'],
            ['code' => 'CP-2026-031', 'title' => 'Zero-Trust LLM Sandbox', 'team' => 'SandBox', 'adviser' => 'Prof. Tariq Mansoor', 'kind' => 'final', 'day' => 'fri', 'slot' => '0930', 'room' => 'Conference Hall B', 'cap' => 40, 'chair' => 'Dr. Robert O\'Connor', 'members' => [['Dr. Marcus Vance', true], ['Prof. Julian Thorne', true]], 'status' => 'done', 'result' => 'Accepted'],
            ['code' => 'CP-2026-042', 'title' => 'AI-Driven Crop Disease Detection', 'team' => 'AgriVision', 'adviser' => 'Dr. Evelyn Reyes', 'kind' => 'final', 'day' => 'fri', 'slot' => '1300', 'room' => 'Conference Hall B', 'cap' => 40, 'chair' => 'Dr. Angela Chen', 'members' => [['Dr. Marcus Vance', true], ['Dr. Sarah Lin', true]], 'status' => 'done', 'result' => 'Accepted'],
            ['code' => 'CP-2026-063', 'title' => 'Computer Vision-Based Assistive Mobility System', 'team' => 'SightGuide R&D', 'adviser' => 'Prof. Hiroshi Tanaka', 'kind' => 'proposal', 'day' => 'fri', 'slot' => '1400', 'room' => 'Conference Hall A', 'cap' => 45, 'chair' => 'Dr. Sofia Al-Hassan', 'members' => [['Prof. Julian Thorne', true], [null, false]], 'status' => 'tentative'],
            ['code' => 'CP-2026-052', 'title' => 'Telehealth Triage Chatbot', 'team' => 'CareLine', 'adviser' => 'Dr. Evelyn Reyes', 'kind' => 'proposal', 'day' => 'fri', 'slot' => '1400', 'room' => 'Health Tech Annex 3', 'cap' => 30, 'chair' => 'Dr. Angela Chen', 'members' => [['Dr. Marcus Vance', true], ['Prof. Julian Thorne', true]], 'status' => 'conflict'],
            ['code' => 'CP-2026-037', 'title' => 'Deepfake Audio Attribution', 'team' => 'EchoTrace', 'adviser' => 'Prof. Tariq Mansoor', 'kind' => 'proposal', 'day' => 'fri', 'slot' => '1400', 'room' => 'Lab 402', 'cap' => 30, 'chair' => 'Dr. Robert O\'Connor', 'members' => [['Dr. Marcus Vance', true], ['Dr. Sofia Al-Hassan', true]], 'status' => 'conflict'],
            ['code' => 'CP-2026-051', 'title' => 'Adaptive LLM Scaffolding for STEM Pedagogy', 'team' => 'CognitiveCraft', 'adviser' => 'Dr. Evelyn Reyes', 'kind' => 'proposal', 'day' => 'sat', 'slot' => '0930', 'room' => 'Lab 402', 'cap' => 30, 'chair' => 'Dr. Angela Chen', 'members' => [['Dr. Robert O\'Connor', true], ['Dr. Sarah Lin', true]], 'status' => 'scheduled'],
            ['code' => 'CP-2026-014', 'title' => 'Autonomous IoT Environmental Sensor Grid', 'team' => 'Nexus Labs', 'adviser' => 'Dr. Marcus Vance', 'kind' => 'final', 'day' => 'sat', 'slot' => '1300', 'room' => 'Colloquium Hall A', 'cap' => 60, 'chair' => 'Dr. Angela Chen', 'members' => [['Prof. Julian Thorne', true], ['Dr. Sofia Al-Hassan', true]], 'status' => 'scheduled', 'expert' => 'Engr. Patricia Diaz'],
            ['code' => 'CP-2026-078', 'title' => 'High-Throughput Genomic Sequence Alignment via FPGA', 'team' => 'HelixAccel', 'adviser' => 'Dr. Angela Chen', 'kind' => 'final', 'day' => 'sun', 'slot' => '0930', 'room' => 'Health Tech Annex 3', 'cap' => 30, 'chair' => null, 'members' => [[null, false], [null, false]], 'status' => 'unassigned', 'notice' => false],
        ]);
    }

    public static function conflicts(): array
    {
        return [
            ['id' => 'room', 'tag' => 'Room overlap', 'when' => 'Sat, Mar 15 • 1:00 PM', 'title' => 'Colloquium Hall A: overlaps another booking', 'body' => 'The final defense of CP-2026-014 runs until 2:30 PM, but the Academic Council Seminar booked in the same hall starts at 2:15 PM.', 'fix' => 'Move the defense to Seminar Room C (free 12:30 to 3:00 PM)', 'action' => 'Move to Seminar Room C', 'secondary' => 'Ignore warning', 'done' => 'Moved to Seminar Room C. Panel and team will be notified.'],
            ['id' => 'faculty', 'tag' => 'Panelist double-booked', 'when' => 'Fri, Mar 14 • 2:00 PM', 'title' => 'Dr. Marcus Vance is on two panels at the same time', 'body' => 'Dr. Vance sits on the panel for CP-2026-052 (Health Tech Annex 3) and CP-2026-037 (Lab 402), both starting at 2:00 PM.', 'fix' => 'Replace him on CP-2026-037 with Dr. Sarah Lin (free at 2:00 PM, topic match 90%)', 'action' => 'Swap with Dr. Sarah Lin', 'secondary' => 'Contact faculty', 'done' => 'Dr. Sarah Lin now sits on CP-2026-037. A new appointment request was prepared.'],
        ];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/^(Dr|Prof|Engr)\.?\s+/i', '', $name)));

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
    }
}
