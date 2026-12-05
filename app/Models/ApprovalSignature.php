<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalSignature extends Model
{
    use HasUuids;

    protected $fillable = ['defense_id', 'signatory', 'signer_name', 'signed_on', 'recorded_by'];

    protected function casts(): array
    {
        return ['signed_on' => 'date'];
    }

    public function defense(): BelongsTo
    {
        return $this->belongsTo(Defense::class);
    }
}
