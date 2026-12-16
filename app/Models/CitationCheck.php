<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The result of a Citation Check on one reference list. */
class CitationCheck extends Model
{
    protected $fillable = ['user_id', 'label', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
