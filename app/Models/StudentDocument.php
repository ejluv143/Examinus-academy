<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A document a student writes in the app. Only its owner can see it. */
class StudentDocument extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'title', 'kind', 'content', 'docx_path', 'submitted_code', 'submitted_version', 'submitted_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    /** A document that was sent in is frozen, so the adviser reviews what the student sent. To revise, the student works on a copy. */
    public function isLocked(): bool
    {
        return $this->submitted_at !== null;
    }

    public function isWord(): bool
    {
        return $this->kind === 'word';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
