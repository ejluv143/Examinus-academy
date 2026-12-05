<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A defect noted during a defense review, with the corrective action required. */
class Finding extends Model
{
    use HasUuids;

    public const SEVERITIES = ['minor' => 'Minor', 'major' => 'Major', 'critical' => 'Critical'];

    protected $fillable = ['defense_id', 'raised_by', 'characteristic', 'finding', 'severity', 'corrective_action', 'status', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function defense(): BelongsTo
    {
        return $this->belongsTo(Defense::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
