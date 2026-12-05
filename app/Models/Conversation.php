<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A team group chat (members plus the adviser) or a direct chat between two people. */
class Conversation extends Model
{
    use HasUuids;

    protected $fillable = ['type', 'team_id', 'user_low_id', 'user_high_id'];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function isDirect(): bool
    {
        return $this->type === 'direct';
    }
}
