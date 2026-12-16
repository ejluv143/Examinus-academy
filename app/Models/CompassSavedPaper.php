<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A paper a student saved from Research Compass. */
class CompassSavedPaper extends Model
{
    protected $fillable = ['user_id', 'openalex_id', 'title', 'year', 'authors', 'url'];
}
