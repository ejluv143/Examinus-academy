<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One Mermaid diagram of a team (workflow, system flow...). The text is the whole truth; the picture is drawn in the browser. */
class Diagram extends Model
{
    use HasUuids;

    public const MAX_PER_TEAM = 10;

    public const MAX_SOURCE = 20000;

    protected $fillable = ['team_id', 'title', 'source', 'graph', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['graph' => 'array'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
