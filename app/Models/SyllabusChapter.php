<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class SyllabusChapter extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['topics' => 'array', 'is_active' => 'boolean'];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }
}
