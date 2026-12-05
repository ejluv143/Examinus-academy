<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanelMember extends Model
{
    use HasUuids;

    public const ROLES = ['chair' => 'Chair', 'member' => 'Member'];

    protected $fillable = ['defense_id', 'user_id', 'role'];

    public function defense(): BelongsTo
    {
        return $this->belongsTo(Defense::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
