<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** PDF lecture sheet or other file attached to a lecture. */
class LessonMaterial extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['allow_download' => 'boolean'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}
