<?php

namespace App\Models;

use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = ['school_year', 'semester', 'label', 'is_current'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    /** The term new teams are created in. */
    public static function current(): ?self
    {
        return static::query()->where('is_current', true)->latest('id')->first();
    }

    /** Make this the only current term. */
    public function makeCurrent(): void
    {
        static::query()->where('id', '!=', $this->id)->update(['is_current' => false]);
        $this->update(['is_current' => true]);
    }
}
