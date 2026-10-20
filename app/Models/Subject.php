<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function programme()
    {
        return $this->belongsTo(Programme::class);
    }

    public function year()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /** Bangla name in Bangla mode when one is set. */
    public function label(): string
    {
        return is_bn() ? ($this->name_bn ?: __($this->name)) : $this->name;
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }
}
