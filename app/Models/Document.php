<?php

namespace App\Models;

use App\Enums\Deliverable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One deliverable of one project. Its files are kept as numbered versions. */
class Document extends Model
{
    protected $fillable = ['project_id', 'deliverable'];

    protected function casts(): array
    {
        return ['deliverable' => Deliverable::class];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('number');
    }
}
