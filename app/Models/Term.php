<?php

namespace App\Models;

use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    public const TRACKS = ['capstone' => 'Capstone', 'system' => 'System Defense'];

    protected $attributes = ['track' => 'capstone'];

    protected $fillable = ['school_year', 'semester', 'track', 'label', 'is_current'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    /** The capstone term new teams are created in. */
    public static function current(): ?self
    {
        return static::currentFor('capstone');
    }

    /** The current term of a track: capstone, or system for the system defense. */
    public static function currentFor(string $track): ?self
    {
        return static::query()->where('is_current', true)->where('track', $track)->latest('id')->first();
    }

    public function isSystem(): bool
    {
        return $this->track === 'system';
    }

    /** The label with the track, as the pickers show it: "AY 2026–2027 • Term 1 · System Defense". */
    public function fullLabel(): string
    {
        return $this->label.($this->isSystem() ? ' · '.self::TRACKS['system'] : '');
    }

    /**
     * The term a staff member is looking at: the one picked in the top bar, else the current term.
     * Reads use this; anything that creates or changes records for a new team keeps using current().
     */
    public static function viewing(): ?self
    {
        $id = app()->bound('session') ? session('viewing_term_id') : null;
        $picked = $id ? static::query()->find($id) : null;
        // A student can only move between the current terms of the tracks; staff can open any term.
        if ($picked && auth()->check() && auth()->user()->isStudent() && ! $picked->is_current) {
            $picked = null;
        }

        return $picked ?? static::current();
    }

    /** Make this the only current term. */
    public function makeCurrent(): void
    {
        static::query()->where('id', '!=', $this->id)->where('track', $this->track)->update(['is_current' => false]);
        $this->update(['is_current' => true]);
    }
}
