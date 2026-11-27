<?php

namespace App\Policies;

use App\Models\DocumentVersion;
use App\Models\User;

class DocumentVersionPolicy
{
    /** Files are private: whoever may see the project may download its files. */
    public function view(User $user, DocumentVersion $version): bool
    {
        return $user->can('view', $version->document->project);
    }
}
