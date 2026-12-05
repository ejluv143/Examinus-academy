<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The adviser's review of a shared test or research form. */
class InstrumentReview extends Model
{
    use HasUuids;

    protected $fillable = ['instrument_id', 'reviewer_id', 'status', 'verification', 'scores', 'total', 'remarks', 'reviewed_at'];

    protected function casts(): array
    {
        return ['verification' => 'array', 'scores' => 'array', 'total' => 'float', 'reviewed_at' => 'datetime'];
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isReturned(): bool
    {
        return $this->status === 'returned';
    }

    public function label(): string
    {
        return match ($this->status) {
            'approved' => 'Approved',
            'returned' => 'Returned for revision',
            default => 'Under review',
        };
    }
}
