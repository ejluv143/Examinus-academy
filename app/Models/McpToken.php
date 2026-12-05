<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A personal access token for the MCP connector. The plain token is shown once, then only its hash exists. */
class McpToken extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'name', 'token_hash', 'hint', 'last_used_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array{0: self, 1: string} the record and the plain token (show it once) */
    public static function issue(User $user, string $name): array
    {
        $plain = 'exm_'.Str::random(40);
        $record = static::create(['user_id' => $user->id, 'name' => $name, 'token_hash' => hash('sha256', $plain), 'hint' => substr($plain, -4)]);

        return [$record, $plain];
    }

    public static function userFor(?string $plain): ?User
    {
        if (! is_string($plain) || ! str_starts_with($plain, 'exm_')) {
            return null;
        }

        $token = static::where('token_hash', hash('sha256', $plain))->first();
        if (! $token) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();

        return $token->user;
    }
}
