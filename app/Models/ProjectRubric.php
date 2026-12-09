<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The on/off switch of one rubric from config/project_rubrics.php. */
class ProjectRubric extends Model
{
    protected $fillable = ['key', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    /** The keys of the rubrics a super admin has switched on. */
    public static function enabledKeys(): array
    {
        return static::query()->where('enabled', true)->pluck('key')->all();
    }
}
