<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class CareerPost extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean', 'deadline' => 'date'];

    public function typeLabel(): string
    {
        return Taxonomy::CAREER_TYPES[$this->type] ?? ucfirst($this->type);
    }
}
