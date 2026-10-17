<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function programme()
    {
        return $this->belongsTo(Programme::class);
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class)->ordered();
    }

    public function getFullNameAttribute(): string
    {
        return ($this->programme?->short_name ?: $this->programme?->name).' / '.$this->name;
    }
}
