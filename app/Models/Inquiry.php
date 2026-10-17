<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function departmentLabel(): string
    {
        return Taxonomy::DEPARTMENTS[$this->department] ?? ucfirst($this->department);
    }
}
