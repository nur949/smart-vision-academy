<?php

namespace App\Models;

use App\Models\Concerns\NeedsApproval;
use Illuminate\Database\Eloquent\Model;

/** PDF lecture sheet or other file attached to a lecture. */
class LessonMaterial extends Model
{
    use NeedsApproval;

    protected $guarded = ['id'];

    protected $casts = ['allow_download' => 'boolean', 'reviewed_at' => 'datetime'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}
