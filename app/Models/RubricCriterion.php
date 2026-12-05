<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** One criterion of an evaluation part: rated 1 to 5 and weighted in percent. */
class RubricCriterion extends Model
{
    use HasUuids;

    protected $fillable = ['kind', 'part', 'label', 'weight', 'description', 'checklist', 'evidence', 'position'];

    protected function casts(): array
    {
        return ['weight' => 'float', 'checklist' => 'array'];
    }
}
