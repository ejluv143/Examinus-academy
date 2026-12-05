<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** A student's issued result for a defense. Rows are written once and never changed or removed. */
class Grade extends Model
{
    use HasUuids;

    protected $fillable = ['defense_id', 'team_member_id', 'kind', 'components', 'total', 'verdict', 'issued_by', 'issued_at'];

    protected function casts(): array
    {
        return ['components' => 'array', 'total' => 'float', 'issued_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('An issued grade cannot be changed.'));
        static::deleting(fn () => throw new LogicException('An issued grade cannot be deleted.'));
    }

    public function defense(): BelongsTo
    {
        return $this->belongsTo(Defense::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'team_member_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
