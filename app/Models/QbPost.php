<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class QbPost extends Model
{
    use HasActive;

    public const GROUPS = ['nurse' => 'Nurse', 'midwife' => 'Midwife', 'other' => 'Other'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function papers()
    {
        return $this->belongsToMany(Paper::class, 'paper_qb_post');
    }

    public function label(): string
    {
        return is_bn() ? ($this->name_bn ?: __($this->name)) : $this->name;
    }
}
