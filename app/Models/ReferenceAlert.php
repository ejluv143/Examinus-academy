<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A problem Reference Watch found with a source a student keeps. */
class ReferenceAlert extends Model
{
    protected $fillable = ['user_id', 'ref', 'kind', 'title', 'url', 'detail', 'dismissed_at'];

    protected function casts(): array
    {
        return ['dismissed_at' => 'datetime'];
    }
}
