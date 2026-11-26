<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the coordinator dashboard, taken from the approved mockup.
 * Replace each key with a real query as the matching feature lands (phases 1 to 5).
 * Names and titles are fictional.
 */
class SampleDashboard
{
    public static function kpis(): array
    {
        return [
            'total' => 142, 'total_change' => '+12%',
            'active' => 98, 'active_pct' => 69,
            'pending_reviews' => 24, 'urgent' => 8,
            'with_students' => 17, 'with_students_pct' => 44, 'turnaround' => '3.4',
            'defenses' => 12, 'proposal' => 5, 'final' => 7,
            'cleared' => 31, 'cleared_pct' => 22,
        ];
    }

    public static function attention(): array
    {
        return [
            ['code' => 'CP-2026-042', 'title' => 'AI-Driven Crop Disease Detection via Multispectral Imaging', 'lead' => 'Samantha Cruz et al.', 'dept' => 'BSIT', 'stage' => 'Final Defense Prep', 'tone' => 'primary', 'flag' => 'Panel review overdue (3d)', 'flag_icon' => 'warning', 'flag_tone' => 'error', 'action' => 'Nudge panel', 'action_style' => 'primary'],
            ['code' => 'CP-2026-019', 'title' => 'Blockchain Ledger for Municipal Water Allocation', 'lead' => 'Darren Villanueva', 'dept' => 'BSIT', 'stage' => 'For Revision', 'tone' => 'secondary', 'flag' => '14 major comments unresolved', 'flag_icon' => 'schedule', 'flag_tone' => 'secondary', 'action' => 'Inspect', 'action_style' => 'neutral'],
            ['code' => 'CP-2026-088', 'title' => 'Sub-sea Autonomous ROV Hull Integrity Acoustic Mapper', 'lead' => 'Alyssa Chen', 'dept' => 'BSIT', 'stage' => 'Pre-Oral Defense', 'tone' => 'primary', 'flag' => 'Missing panel member', 'flag_icon' => 'person_off', 'flag_tone' => 'error', 'action' => 'Assign member', 'action_style' => 'tertiary'],
            ['code' => 'CP-2026-104', 'title' => 'Automated ECG Arrhythmia Classification Using Spiking Networks', 'lead' => 'Mateo Gomez', 'dept' => 'BSIT', 'stage' => 'Adviser Sign-off', 'tone' => 'secondary', 'flag' => 'Awaiting adviser signature', 'flag_icon' => 'pending_actions', 'flag_tone' => 'tertiary', 'action' => 'View dossier', 'action_style' => 'neutral'],
        ];
    }

    public static function milestones(): array
    {
        return [
            ['label' => 'Proposal',    'count' => 22, 'pct' => 15, 'bar' => 'bg-outline-variant'],
            ['label' => 'Methodology', 'count' => 36, 'pct' => 25, 'bar' => 'bg-secondary-fixed-dim'],
            ['label' => 'Pre-Oral',    'count' => 40, 'pct' => 28, 'bar' => 'bg-tertiary-fixed-dim'],
            ['label' => 'Revisions',   'count' => 17, 'pct' => 12, 'bar' => 'bg-tertiary-container'],
            ['label' => 'Cleared',     'count' => 27, 'pct' => 20, 'bar' => 'bg-primary'],
        ];
    }

    public static function submissions(): array
    {
        return [
            ['file' => 'Chapter 4 & 5_Findings_Analysis_Rev3.pdf', 'meta' => 'PDF • 4.2 MB', 'icon' => 'picture_as_pdf', 'code' => 'CP-2026-042', 'by' => 'Samuel Tan (Lead)', 'when' => '24 mins ago', 'action' => 'Review now', 'action_icon' => 'find_in_page', 'primary' => true],
            ['file' => 'Full_Manuscript_Ready_For_Defense_VFinal.pdf', 'meta' => 'PDF • 8.7 MB', 'icon' => 'picture_as_pdf', 'code' => 'CP-2026-015', 'by' => 'Beatrice Valera', 'when' => '1 hour ago', 'action' => 'View', 'action_icon' => 'visibility', 'primary' => false],
            ['file' => 'Methodology_Appendices.zip', 'meta' => 'ZIP • 14.8 MB', 'icon' => 'description', 'code' => 'CP-2026-077', 'by' => 'Kenneth Sunga', 'when' => '3 hours ago', 'action' => 'Download', 'action_icon' => 'download', 'primary' => false],
        ];
    }

    public static function defenses(): array
    {
        return [
            ['kind' => 'Final Defense', 'final' => true, 'when' => 'Today • 2:00 PM', 'title' => 'IoT Hydroponics Autonomous Nutrient Dispenser', 'group' => 'Group 8', 'chair' => 'Dr. Ronald Cruz', 'venue' => 'Conference Hall A', 'venue_icon' => 'meeting_room'],
            ['kind' => 'Proposal Defense', 'final' => false, 'when' => 'Tomorrow • 10:30 AM', 'title' => 'Deep Learning for Mammography Pre-Screening', 'group' => 'Group 14', 'chair' => 'Dr. Angela Wu', 'venue' => 'Virtual Room 3', 'venue_icon' => 'videocam'],
            ['kind' => 'Final Defense', 'final' => true, 'when' => 'Mar 14 • 1:30 PM', 'title' => 'Decentralized Power Grid Load Balancer', 'group' => 'Group 3', 'chair' => 'Engr. Kenneth Sotto', 'venue' => 'Lab 402', 'venue_icon' => 'meeting_room'],
        ];
    }

    public static function activity(): array
    {
        return [
            ['who' => 'Dr. Marcus Vance', 'what' => 'Approved Chapter 3 Methodology for', 'code' => 'CP-2026-042', 'rest' => 'with minor notes.', 'when' => '12m ago', 'dot' => 'bg-primary'],
            ['who' => 'Prof. Clara Thorne', 'what' => 'Posted 6 comments on the draft for', 'code' => 'CP-2026-019', 'rest' => '.', 'when' => '45m ago', 'dot' => 'bg-tertiary'],
            ['who' => 'Dean Robert Alcantara', 'what' => 'Endorsed the final approval sheet for', 'code' => 'CP-2026-004', 'rest' => '.', 'when' => '2h ago', 'dot' => 'bg-secondary'],
            ['who' => 'Engr. Patricia Diaz', 'what' => 'Accepted a panel appointment for the defense on March 18.', 'code' => null, 'rest' => '', 'when' => '4h ago', 'dot' => 'bg-outline-variant'],
        ];
    }
}
