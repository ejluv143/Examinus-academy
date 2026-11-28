<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A document a student writes in the app. Only its owner can see it. */
class StudentDocument extends Model
{
    protected $fillable = ['user_id', 'title', 'kind', 'content', 'docx_path'];

    public function isWord(): bool
    {
        return $this->kind === 'word';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
