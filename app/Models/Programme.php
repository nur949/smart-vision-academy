<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Programme extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function years()
    {
        return $this->hasMany(AcademicYear::class)->ordered();
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class)->ordered();
    }
}
