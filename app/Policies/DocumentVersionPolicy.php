<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;

class DocumentVersionPolicy
{
    /** Files are private: whoever may see the project may download its files. */
    public function view(User $user, DocumentVersion $version): bool
    {
        return $user->can('view', $version->document->project);
    }

    /** Only whoever uploaded a version may delete it, and not once the deliverable is approved. */
    public function delete(User $user, DocumentVersion $version): bool
    {
        return $version->uploaded_by === $user->id
            && $version->document->status !== Document::APPROVED
            && $user->can('view', $version->document->project);
    }
}
