<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case Proposed = 'proposed';
    case RevisionRequested = 'revision_requested';
    case ApprovedByAdviser = 'approved_by_adviser';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Proposed => 'Proposed',
            self::RevisionRequested => 'Revision requested',
            self::ApprovedByAdviser => 'Approved by adviser',
        };
    }

    /** The team may edit the proposal in these states. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequested], true);
    }
}
