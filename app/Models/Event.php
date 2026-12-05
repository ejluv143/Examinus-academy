<?php

namespace App\Models;

use App\Services\Notifier;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Append-only audit log. Rows can be written but never changed or removed.
 */
class Event extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit events cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit events cannot be deleted.'));
        // What happened becomes a notification for the people it concerns.
        static::created(fn (self $event) => app(Notifier::class)->fromEvent($event));
    }

    public static function record(string $type, Model $subject, ?User $actor = null, ?array $before = null, ?array $after = null): self
    {
        return static::create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_id' => $actor?->id,
            'type' => $type,
            'before' => $before,
            'after' => $after,
        ]);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
