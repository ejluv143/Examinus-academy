<?php

namespace App\Enums;

/**
 * The deliverable catalogue D1 to D19 (docs/DESIGN.md, section 6).
 * Only the `Upload` kind is a file the team uploads; the others arrive in later phases.
 */
enum Deliverable: string
{
    case D1 = 'D1';
    case D2 = 'D2';
    case D3 = 'D3';
    case D4 = 'D4';
    case D5 = 'D5';
    case D6 = 'D6';
    case D7 = 'D7';
    case D8 = 'D8';
    case D9 = 'D9';
    case D10 = 'D10';
    case D11 = 'D11';
    case D12 = 'D12';
    case D13 = 'D13';
    case D14 = 'D14';
    case D15 = 'D15';
    case D16 = 'D16';
    case D17 = 'D17';
    case D18 = 'D18';
    case D19 = 'D19';
    /** Added later: the signed client letter and the needs assessment result open the proposal stage. */
    case D20 = 'D20';
    case D21 = 'D21';
    /** Capstone 1 asks for chapter 4 only; the three prototype uploads (D11 to D13) are retired. */
    case D22 = 'D22';
    /** The technology to use (framework, database, IoT controllers and sensors) is uploaded and approved before chapter 4. */
    case D23 = 'D23';
    /** A system defense project hands in this one document and nothing else. */
    case D24 = 'D24';

    public function title(): string
    {
        return match ($this) {
            self::D1 => 'Project Team Assignments Form',
            self::D2 => 'Pre-Proposal Statements (3 to 5)',
            self::D3 => 'Project Working Title Form',
            self::D4 => 'Complete Proposal Manuscript, Ch. 1-3',
            self::D5 => 'Proposal Hearing Notice',
            self::D6 => 'Revised Proposal Manuscript + Revision List and Conformity',
            self::D7 => "Grammarian's Certificate",
            self::D8 => 'Research Approval Sheet (proposal)',
            self::D9 => 'Final Proposal Manuscript (hardbound)',
            self::D10 => 'Softcopy of proposal (PDF + Word)',
            self::D11 => '1st Prototype (30-50%) + draft Ch. 1-4',
            self::D12 => '2nd Prototype (51-70%) + draft Ch. 1-4',
            self::D13 => '3rd Prototype (71-99%) + draft Ch. 1-4',
            self::D14 => 'Oral Defense Hearing Notice',
            self::D15 => 'ACM-formatted Manuscript, Ch. 1-5 (for the adviser and the panel)',
            self::D16 => 'Complete Oral Defense Manuscript, Ch. 1-5 (for adviser)',
            self::D17 => 'Research Approval Sheet (final)',
            self::D18 => 'Final softcopy, system, source and guides',
            self::D19 => 'Individual journals / progress reports',
            self::D20 => 'Client Letter (signed by the client and the adviser)',
            self::D21 => 'Needs Assessment Result',
            self::D22 => 'Chapter 4',
            self::D23 => 'Technology to Use (framework, database, and IoT controllers and sensors if any)',
            self::D24 => 'System Defense Document',
        };
    }

    /** Research, Capstone 1 or Capstone 2 (D19 runs through all three). */
    public function stage(): string
    {
        return match ($this) {
            self::D1, self::D2, self::D3, self::D4, self::D5, self::D6, self::D7, self::D8, self::D9, self::D10, self::D20, self::D21 => 'Research Subject',
            self::D11, self::D12, self::D13, self::D22, self::D23 => 'Capstone 1',
            self::D14, self::D15, self::D16, self::D17, self::D18 => 'Capstone 2',
            self::D19 => 'All stages',
            self::D24 => 'System defense',
        };
    }

    /** How the team provides this deliverable. */
    public function kind(): string
    {
        return match ($this) {
            self::D1, self::D2, self::D3, self::D5, self::D14 => 'form',
            self::D9 => 'physical',
            self::D19 => 'journal',
            // No longer asked of teams. The codes stay so files already uploaded under them keep working.
            self::D6, self::D7, self::D8, self::D10, self::D11, self::D12, self::D13 => 'retired',
            default => 'upload',
        };
    }

    /** Still accepted (the coordinator's approval sheet scan, old files) but no longer listed for teams. */
    public function hiddenFromTeams(): bool
    {
        return in_array($this, [self::D16, self::D17, self::D18], true);
    }

    public function isUpload(): bool
    {
        return $this->kind() === 'upload';
    }

    /** What the guidelines ask for, in plain words. */
    public function format(): string
    {
        return match ($this) {
            self::D4, self::D15, self::D16, self::D22, self::D23, self::D24 => 'PDF',
            self::D17 => 'PDF scan',
            self::D18 => 'ZIP',
            self::D1, self::D2, self::D3, self::D5, self::D14 => 'Generated form (coming later)',
            self::D9 => 'Hardbound copy, tracked as received (coming later)',
            self::D19 => 'Weekly entries written in the app',
            self::D20 => 'PDF scan with both signatures',
            self::D21 => 'PDF',
            self::D6, self::D7, self::D8, self::D10, self::D11, self::D12, self::D13 => 'No longer asked',
        };
    }

    /** File extensions accepted for an upload. */
    public function extensions(): array
    {
        return match ($this) {
            self::D18 => ['zip'],
            default => ['pdf'],
        };
    }

    /** A team can write this deliverable in the app instead of uploading it: the app saves it as a PDF. */
    public function canWrite(): bool
    {
        return $this->isUpload() && in_array('pdf', $this->extensions(), true) && ! in_array($this, [self::D20, self::D17], true);
    }

    /** Files a team must upload before this one opens. Chapters 1 to 3 wait for the client letter and the needs assessment. */
    public function prerequisites(): array
    {
        return match ($this) {
            self::D4 => [self::D20, self::D21],
            self::D22 => [self::D23],
            default => [],
        };
    }

    /**
     * Everything shown to a team, in the order it is asked for: the client letter, the needs assessment and
     * chapters 1 to 3 first, then the rest in catalogue order. Retired codes are left out. A system defense project is
     * asked for the one System Defense Document only.
     *
     * @return list<self>
     */
    public static function catalogue(bool $system = false): array
    {
        if ($system) {
            return [self::D24];
        }

        $first = [self::D20, self::D21, self::D4, self::D23, self::D22];
        $rest = array_values(array_filter(self::cases(), fn (self $d) => $d->kind() !== 'retired' && $d !== self::D24 && ! $d->hiddenFromTeams() && ! in_array($d, $first, true)));
        $rank = ['Research Subject' => 0, 'Capstone 1' => 1, 'Capstone 2' => 2, 'All stages' => 3];
        usort($rest, fn (self $a, self $b) => $rank[$a->stage()] <=> $rank[$b->stage()]);

        return [...$first, ...$rest];
    }

    /**
     * The files a team uploads, in the order they are asked for: the client letter, the needs assessment and
     * chapters 1 to 3 first, then the rest in catalogue order.
     *
     * @return list<self>
     */
    public static function uploads(): array
    {
        return array_values(array_filter(self::catalogue(), fn (self $d) => $d->isUpload()));
    }
}
