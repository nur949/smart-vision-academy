<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public const LAYOUTS = ['card' => 'Card (Bangla text, photo, course price)', 'image' => 'Full banner image'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
