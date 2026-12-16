<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The result of a Scope Check on one uploaded proposal. The file itself is not kept. */
class ScopeCheck extends Model
{
    protected $fillable = ['user_id', 'filename', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
