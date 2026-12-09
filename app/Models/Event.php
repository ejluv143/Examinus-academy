<?php

namespace App\Models;

use App\Services\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Append-only audit log. Rows can be written but never changed or removed.
 */
class Event extends Model
{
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
            // Set when a super admin is viewing the app as someone else.
            'impersonated_by' => app()->bound('session') ? session('impersonator_id') : null,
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

    /** The super admin who was viewing as the actor, when there was one. */
    public function impersonator()
    {
        return $this->belongsTo(User::class, 'impersonated_by');
    }
}
