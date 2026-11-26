<?php

namespace App\Support;

/**
 * PLACEHOLDER data for Panel Assignments, built on the SIC guidelines:
 * a defense panel is one Chair + two Members, with an optional Content Expert,
 * and the adviser may not sit on the panel of their own team (see docs/DESIGN.md, 5.3).
 * Replaced in phase 4 (defenses, panelists). Names are fictional.
 */
class SamplePanels
{
    public const MAX_LOAD = 5; // coordinator setting, default

    public static function project(): array
    {
        return [
            'code' => 'CP-2026-063',
            'title' => 'Computer Vision-Based Assistive Mobility System for Visually Impaired',
            'group' => 'SightGuide R&D',
            'adviser' => 'Prof. Hiroshi Tanaka',
            'dept' => 'Software Engineering',
            'kind' => 'Proposal Hearing',
            'when' => 'Friday, March 14 • 2:00 PM',
            'venue' => 'Conference Hall A',
            'topics' => ['Computer Vision', 'Assistive Technology', 'Embedded Systems', 'Human-Computer Interaction'],
            'notice' => 'Hearing notice (D5) endorsed by the adviser',
        ];
    }

    /** Filled seats. [seat label, name, initials, role line, load, tone] */
    public static function seated(): array
    {
        return [
            ['Seat 1 · Panel Chair', 'Dr. Sofia Al-Hassan', 'SA', 'Chair, Computer Science', 3, 'primary'],
            ['Seat 2 · Panel Member', 'Prof. Julian Thorne', 'JT', 'AI Systems and Distributed Computing', 2, 'secondary'],
        ];
    }

    /** Candidates for the open seat. [id, name, initials, field, affil, load, match, state: ok|industry|clash|ineligible, note] */
    public static function candidates(): array
    {
        return [
            ['lin', 'Dr. Sarah Lin', 'SL', 'Biomedical AI and clinical data systems', 'Institute of Health Technology', 2, 96, 'ok', 'Free at 2:00 PM on March 14'],
            ['diaz', 'Engr. Patricia Diaz', 'PD', 'Healthcare IoT and edge systems (industry)', 'ApexMed Diagnostics', 1, 91, 'industry', 'Confirmed available'],
            ['chen', 'Dr. Angela Chen', 'AC', 'Machine learning and AI ethics', 'Computer Science', 4, 84, 'clash', 'Another defense at 2:00 PM in Health Tech Annex 3, needs rescheduling'],
            ['tanaka', 'Prof. Hiroshi Tanaka', 'HT', 'Software engineering and telemedicine', 'Software Engineering', 3, 88, 'ineligible', 'Adviser of this team'],
        ];
    }

    /** [code, title, adviser, date, venue, chair, seats filled, status] */
    public static function overview(): array
    {
        return [
            ['CP-2026-063', 'Computer Vision-Based Assistive Mobility System', 'Prof. Hiroshi Tanaka', 'Mar 14 • 2:00 PM', 'Conference Hall A', 'Dr. Sofia Al-Hassan', 2, 'Proposal'],
            ['CP-2026-051', 'Adaptive LLM Scaffolding for STEM Pedagogy', 'Dr. Evelyn Reyes', 'Mar 15 • 9:30 AM', 'Lab 402', 'Dr. Angela Chen', 3, 'Proposal'],
            ['CP-2026-014', 'Autonomous IoT Environmental Sensor Grid', 'Dr. Marcus Vance', 'Mar 15 • 1:00 PM', 'Colloquium Hall A', 'Dr. Angela Chen', 3, 'Final'],
            ['CP-2026-078', 'High-Throughput Genomic Sequence Alignment via FPGA', 'Dr. Angela Chen', 'Mar 16 • 9:30 AM', 'Health Tech Annex 3', null, 0, 'Final'],
        ];
    }

    /** Loads used for the average on the KPI card. */
    public static function loads(): array
    {
        return ['Chen' => 4, 'Vance' => 3, 'Thorne' => 2, 'Lin' => 2, 'Diaz' => 1, 'Tanaka' => 3, 'Al-Hassan' => 3];
    }
}
