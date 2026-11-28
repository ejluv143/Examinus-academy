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
            self::D15 => 'ACM-formatted manuscript, Ch. 1-5 (for panel)',
            self::D16 => 'Complete Oral Defense Manuscript, Ch. 1-5 (for adviser)',
            self::D17 => 'Research Approval Sheet (final)',
            self::D18 => 'Final softcopy, system, source and guides',
            self::D19 => 'Individual journals / progress reports',
        };
    }

    /** Research, Capstone 1 or Capstone 2 (D19 runs through all three). */
    public function stage(): string
    {
        return match ($this) {
            self::D1, self::D2, self::D3, self::D4, self::D5, self::D6, self::D7, self::D8, self::D9, self::D10 => 'Research Subject',
            self::D11, self::D12, self::D13 => 'Capstone 1',
            self::D14, self::D15, self::D16, self::D17, self::D18 => 'Capstone 2',
            self::D19 => 'All stages',
        };
    }

    /** How the team provides this deliverable. */
    public function kind(): string
    {
        return match ($this) {
            self::D1, self::D2, self::D3, self::D5, self::D14 => 'form',
            self::D9 => 'physical',
            self::D19 => 'journal',
            default => 'upload',
        };
    }

    public function isUpload(): bool
    {
        return $this->kind() === 'upload';
    }

    /** What the guidelines ask for, in plain words. */
    public function format(): string
    {
        return match ($this) {
            self::D4, self::D6, self::D15, self::D16 => 'PDF',
            self::D7, self::D8, self::D17 => 'PDF scan',
            self::D10 => 'PDF or Word',
            self::D11, self::D12, self::D13 => 'ZIP or PDF',
            self::D18 => 'ZIP',
            self::D1, self::D2, self::D3, self::D5, self::D14 => 'Generated form (coming later)',
            self::D9 => 'Hardbound copy, tracked as received (coming later)',
            self::D19 => 'Weekly entries written in the app',
        };
    }

    /** File extensions accepted for an upload. */
    public function extensions(): array
    {
        return match ($this) {
            self::D10 => ['pdf', 'docx'],
            self::D11, self::D12, self::D13 => ['zip', 'pdf'],
            self::D18 => ['zip'],
            default => ['pdf'],
        };
    }

    /** A team can write this deliverable in the app instead of uploading it: the app saves it as a PDF. */
    public function canWrite(): bool
    {
        return $this->isUpload() && in_array('pdf', $this->extensions(), true) && ! in_array($this, [self::D7, self::D8, self::D17, self::D11, self::D12, self::D13], true);
    }

    /** @return list<self> */
    public static function uploads(): array
    {
        return array_values(array_filter(self::cases(), fn (self $d) => $d->isUpload()));
    }
}
