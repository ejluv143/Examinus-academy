<?php

namespace App\Enums;

/** The five roles from the SIC capstone guidelines. A team has at most one student per role. */
enum TeamRole: string
{
    case ProjectManager = 'pm';
    case SystemsAnalyst = 'analyst';
    case Developer = 'developer';
    case Tester = 'qa';
    case Documenter = 'documenter';

    public function label(): string
    {
        return match ($this) {
            self::ProjectManager => 'Project Manager',
            self::SystemsAnalyst => 'Systems Analyst',
            self::Developer => 'Lead Programmer / Developer',
            self::Tester => 'QA / Tester',
            self::Documenter => 'Documenter / Technical Writer',
        };
    }

    public function summary(): string
    {
        return match ($this) {
            self::ProjectManager => 'Leads the team and owns the plan, schedule and deliverables',
            self::SystemsAnalyst => 'Defines requirements and the system design',
            self::Developer => 'Designs, writes and tests the core modules',
            self::Tester => 'Designs test cases and reports defects',
            self::Documenter => 'Writes the manuscript and the user manual',
        };
    }
}
