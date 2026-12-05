<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationScore extends Model
{
    use HasUuids;

    protected $fillable = ['defense_id', 'scorer_id', 'part', 'criterion', 'team_member_id', 'score'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    public function defense(): BelongsTo
    {
        return $this->belongsTo(Defense::class);
    }

    public function scorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scorer_id');
    }
}
