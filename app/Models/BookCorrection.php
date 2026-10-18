<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookCorrection extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'date', 'is_active' => 'boolean'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
