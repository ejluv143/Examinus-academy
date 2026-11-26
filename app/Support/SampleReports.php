<?php

namespace App\Support;

/**
 * PLACEHOLDER data for the Reports screen, built on the SIC guidelines.
 * Categories are the ones listed in the guidelines. Verdict bands:
 *   Proposal: Approved 86-100, Approved with Revisions 70-85, Disapproved below 70.
 *   Final defense: Accepted 70-100, Re-defense 65-69, Not Accepted below 65.
 * Score components: final 60/20/20, proposal 60/30/10.
 * Replaced in phase 5 and 6 by real queries. Numbers and names are fictional.
 */
class SampleReports
{
    /** [name, teams, mean final score, teams with a fully signed approval sheet] */
    public static function categories(): array
    {
        return [
            ['Information systems (client pilot)', 11, 85.2, 9],
            ['Web applications', 9, 83.2, 7],
            ['Mobile computing', 6, 84.2, 4],
            ['Multimedia, games and e-learning', 4, 86.2, 3],
            ['Network design and management', 3, 80.2, 2],
            ['IT management and security', 3, 84.4, 3],
        ];
    }

    public static function totals(): array
    {
        $c = collect(self::categories());
        $teams = $c->sum(1);

        return [
            'teams' => $teams,
            'cleared' => $c->sum(3),
            'mean' => round($c->sum(fn ($r) => $r[1] * $r[2]) / $teams, 1),
            'defended' => 30,
            'accepted' => 25,
            'consulted' => 31,
        ];
    }

    /** Verdict counts. [label, count, tone] */
    public static function proposalVerdicts(): array
    {
        return [['Approved (86–100)', 14, 'bg-primary'], ['Approved with Revisions (70–85)', 18, 'bg-tertiary'], ['Disapproved (below 70)', 4, 'bg-error']];
    }

    public static function finalVerdicts(): array
    {
        return [['Accepted (70–100)', 25, 'bg-primary'], ['Re-defense (65–69)', 4, 'bg-tertiary'], ['Not Accepted (below 65)', 1, 'bg-error']];
    }

    /** Average score per component. [label, average, max] */
    public static function finalComponents(): array
    {
        return [['Project output', 51.3, 60], ['Individual oral examination', 16.8, 20], ['Skills test', 16.1, 20]];
    }

    public static function proposalComponents(): array
    {
        return [['Manuscript rating (panel form)', 47.6, 60], ['Adviser evaluation', 26.1, 30], ['Peer evaluation', 8.7, 10]];
    }

    /** Share of teams that have the item accepted. [label, codes, percent] */
    public static function progress(): array
    {
        return [
            ['Team and title', 'D1–D3', 100], ['Proposal and hearing', 'D4–D8', 92], ['Proposal archive', 'D9–D10', 86],
            ['1st prototype', 'D11', 89], ['2nd prototype', 'D12', 61], ['3rd prototype', 'D13', 33],
            ['Final defense package', 'D14–D18', 22], ['Weekly journals', 'D19', 78],
        ];
    }

    /** Teams per course. */
    public static function stages(): array
    {
        return [['Research Subject', 12], ['Capstone 1', 14], ['Capstone 2', 10]];
    }

    /** [faculty, teams advised, panels this term, consultations on track] */
    public static function faculty(): array
    {
        return [
            ['Dr. Marcus Vance', 4, 3, true], ['Dr. Sofia Al-Hassan', 5, 3, true], ['Prof. Tariq Mansoor', 4, 2, true],
            ['Dr. Evelyn Reyes', 3, 2, false], ['Dr. Angela Chen', 2, 4, true], ['Prof. Julian Thorne', 3, 2, true],
            ['Dr. Sarah Lin', 2, 2, true], ['Prof. Hiroshi Tanaka', 4, 1, false],
        ];
    }

    /** Compliance. [label, value text, percent, tone ok|warn, note] */
    public static function compliance(): array
    {
        $t = self::totals();

        return [
            ['Adviser consultations (at least two a month)', $t['consulted'].' of '.$t['teams'].' teams', round($t['consulted'] / $t['teams'] * 100, 1), 'ok', '5 teams below two meetings this month'],
            ['Weekly progress journals (D19)', '78% submitted', 78.0, 'warn', 'Capstone 1 teams are the slowest'],
            ['Hearing notice signed before the defense', '30 of 30', 100.0, 'ok', 'Required before a defense is scheduled'],
            ['Revision lists completed (major revisions)', '14 of 18', round(14 / 18 * 100, 1), 'warn', '4 teams still verifying revisions'],
        ];
    }

    /** Rule checks. [rule, result, ok] */
    public static function rules(): array
    {
        return [
            ['Adviser not on their own team\'s panel', '0 violations', true],
            ['Panel is a chair and two members', '34 of 36 formed, 2 pending', false],
            ['Hearing notice signed before the defense', '30 of 30', true],
            ['No panelist above 5 panels this term', '0 over the limit', true],
        ];
    }

    /** [month, day, title, note] */
    public static function deadlines(): array
    {
        return [
            ['Mar', '12', 'Proposal hearings begin', 'Research Subject teams with a signed notice'],
            ['Mar', '14', 'Prototype 3 due (D13)', 'Capstone 1 teams, set by the adviser'],
            ['Mar', '28', 'Bound manuscripts due', 'Three copies to the Dean\'s Office (D18)'],
        ];
    }

    /** Export packages (sizes are not shown until files exist). [icon, title, note, button] */
    public static function exports(): array
    {
        return [
            ['table_view', 'Term results', 'One row per student: components, total and verdict', 'Export CSV'],
            ['picture_as_pdf', 'Approval sheets log', 'Who signed what and when, for the term', 'Export PDF'],
            ['folder_zip', 'Grades by student', 'Final grades with weights, for the registrar', 'Export CSV'],
        ];
    }
}
